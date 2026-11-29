<?php

namespace Tests\Feature;

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\Message;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Section;
use App\Models\User;
use App\Notifications\CourseActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * មុខងារតាមវិសាលភាពសៀវភៅ៖ Chat, កាលវិភាគ/ភាពស្មោះត្រង់ប្រឡង, វឌ្ឍនភាពសិស្ស, ការជូនដំណឹង
 */
class ScopeFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;
    private User $student;
    private User $stranger;
    private Course $course;
    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create(['role' => 'teacher']);
        $this->student = User::factory()->create(['role' => 'student']);
        $this->stranger = User::factory()->create(['role' => 'student']);

        $title = 'Course ' . Str::random(5);
        $this->course = Course::create(['teacher_id' => $this->teacher->id, 'title' => $title, 'slug' => Str::slug($title), 'status' => 'published']);
        $section = Section::create(['course_id' => $this->course->id, 'title' => 'S1', 'order_sort' => 1]);
        $this->lesson = Lesson::create([
            'section_id' => $section->id, 'title' => 'L1', 'content_type' => 'video_link',
            'content_url' => 'https://youtu.be/ImtZ5yENzgE', 'order_sort' => 1,
        ]);
        Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id]);
    }

    private function quiz(array $settings = []): Quiz
    {
        $quiz = Quiz::create(array_merge(['course_id' => $this->course->id, 'title' => 'Final', 'passing_score' => 50], $settings));
        foreach (range(1, 4) as $i) {
            $quiz->questions()->create([
                'question' => "Q{$i}", 'option_a' => 'right', 'option_b' => 'x', 'option_c' => 'y', 'option_d' => 'z', 'correct_option' => 'a',
            ]);
        }

        return $quiz->load('questions');
    }

    private function allCorrect(Quiz $quiz): array
    {
        return ['answers' => $quiz->questions->mapWithKeys(fn ($q) => [$q->id => 'a'])->all()];
    }

    // ---------- Chat ----------

    public function test_student_can_chat_with_their_teacher_in_real_time(): void
    {
        Event::fake([MessageSent::class]);

        $this->actingAs($this->student)->get(route('chat.with', $this->teacher))->assertRedirect();
        $conversation = Conversation::firstOrFail();

        $this->actingAs($this->student)
            ->postJson(route('chat.send', $conversation), ['body' => 'Hello teacher'])
            ->assertCreated()
            ->assertJsonPath('message.body', 'Hello teacher');

        Event::assertDispatched(MessageSent::class, fn ($e) => $e->recipientIds === [$this->teacher->id]);
        $this->assertSame(1, $this->teacher->unreadMessagesCount());

        // គ្រូបើកការសន្ទនា → អានរួច
        $this->actingAs($this->teacher)->get(route('chat.show', $conversation))->assertOk()->assertSee('Hello teacher');
        $this->assertSame(0, $this->teacher->fresh()->unreadMessagesCount());

        // ចុច "Message" ម្តងទៀត → បើកការសន្ទនាដដែល មិនបង្កើតថ្មី
        $this->actingAs($this->teacher)->get(route('chat.with', $this->student));
        $this->assertSame(1, Conversation::count());
    }

    public function test_users_without_a_shared_course_cannot_chat(): void
    {
        $this->actingAs($this->stranger)->get(route('chat.with', $this->teacher))->assertForbidden();

        $conversation = Conversation::between($this->student, $this->teacher);
        $this->actingAs($this->stranger)->get(route('chat.show', $conversation))->assertForbidden();
        $this->actingAs($this->stranger)->postJson(route('chat.send', $conversation), ['body' => 'hi'])->assertForbidden();
        $this->assertSame(0, Message::count());
    }

    public function test_chat_channel_only_authorizes_participants(): void
    {
        config(['broadcasting.default' => 'reverb']);
        require base_path('routes/channels.php');
        $conversation = Conversation::between($this->student, $this->teacher);

        $auth = fn (User $u) => $this->actingAs($u)->post('/broadcasting/auth', [
            'socket_id' => '1234.5678', 'channel_name' => 'private-conversation.' . $conversation->id,
        ]);

        $auth($this->student)->assertOk();
        $auth($this->stranger)->assertForbidden();
    }

    // ---------- Quiz schedule & integrity ----------

    public function test_quiz_respects_open_and_close_dates(): void
    {
        $this->quiz(['available_from' => now()->addDay()]);
        $this->actingAs($this->student)->get(route('student.quiz.take', $this->course->slug))->assertRedirect()->assertSessionHas('error');

        $this->course->quiz->update(['available_from' => now()->subDays(2), 'available_until' => now()->subDay()]);
        $this->actingAs($this->student)->get(route('student.quiz.take', $this->course->slug))->assertRedirect()->assertSessionHas('error');
        $this->assertSame(0, QuizAttempt::count());
    }

    public function test_max_attempts_is_enforced(): void
    {
        $quiz = $this->quiz(['max_attempts' => 1]);

        $this->actingAs($this->student)->get(route('student.quiz.take', $this->course->slug))->assertOk();
        $this->actingAs($this->student)->post(route('student.quiz.submit', $this->course->slug), $this->allCorrect($quiz));

        $this->actingAs($this->student)->get(route('student.quiz.take', $this->course->slug))->assertRedirect()->assertSessionHas('error');
        $this->assertSame(1, QuizAttempt::count());
    }

    public function test_refreshing_resumes_the_same_attempt(): void
    {
        $this->quiz(['time_limit_minutes' => 10]);

        $this->actingAs($this->student)->get(route('student.quiz.take', $this->course->slug));
        $this->travel(3)->minutes();
        $this->actingAs($this->student)->get(route('student.quiz.take', $this->course->slug))
            ->assertOk()
            ->assertViewHas('secondsLeft', fn ($s) => $s <= 7 * 60 && $s > 6 * 60);

        $this->assertSame(1, QuizAttempt::count());
    }

    public function test_answers_after_the_time_limit_are_not_counted(): void
    {
        $quiz = $this->quiz(['time_limit_minutes' => 5]);

        $this->actingAs($this->student)->get(route('student.quiz.take', $this->course->slug));
        $this->travel(10)->minutes();
        $this->actingAs($this->student)->post(route('student.quiz.submit', $this->course->slug), $this->allCorrect($quiz) + ['tab_switches' => 3]);

        $attempt = QuizAttempt::firstOrFail();
        $this->assertNotNull($attempt->submitted_at);
        $this->assertSame(0, $attempt->score);
        $this->assertSame(3, $attempt->tab_switches);
    }

    public function test_shuffled_order_is_stable_per_attempt(): void
    {
        $quiz = $this->quiz(['shuffle_questions' => true, 'shuffle_options' => true]);

        $first = $quiz->orderedQuestions(42)->pluck('id')->all();
        $this->assertSame($first, $quiz->orderedQuestions(42)->pluck('id')->all());
        $this->assertEqualsCanonicalizing($quiz->questions->pluck('id')->all(), $first);
        $this->assertEqualsCanonicalizing(['a', 'b', 'c', 'd'], $quiz->optionOrder($quiz->questions->first(), 42));
    }

    public function test_correct_answers_can_be_hidden(): void
    {
        $quiz = $this->quiz(['show_answers' => 'never']);

        $this->actingAs($this->student)->get(route('student.quiz.take', $this->course->slug));
        $wrong = ['answers' => $quiz->questions->mapWithKeys(fn ($q) => [$q->id => 'b'])->all()];
        $this->actingAs($this->student)->post(route('student.quiz.submit', $this->course->slug), $wrong);

        $this->actingAs($this->student)
            ->get(route('student.quiz.result', [$this->course->slug, QuizAttempt::firstOrFail()->id]))
            ->assertOk()
            ->assertViewHas('revealAnswers', false)
            ->assertDontSee(__('Correct answer'));
    }

    // ---------- Teacher progress dashboard ----------

    public function test_teacher_sees_student_progress_and_can_export_csv(): void
    {
        $quiz = $this->quiz();
        LessonCompletion::create(['user_id' => $this->student->id, 'lesson_id' => $this->lesson->id]);
        QuizAttempt::create(['user_id' => $this->student->id, 'quiz_id' => $quiz->id, 'score' => 75, 'passed' => true, 'started_at' => now(), 'submitted_at' => now(), 'tab_switches' => 2]);

        $this->actingAs($this->teacher)->get(route('teacher.courses.students', $this->course))
            ->assertOk()
            ->assertSee($this->student->name)
            ->assertSee('100%')
            ->assertSee('75%');

        $csv = $this->actingAs($this->teacher)->get(route('teacher.courses.students.export', $this->course));
        $csv->assertOk();
        $this->assertStringContainsString($this->student->email, $csv->streamedContent());

        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $this->actingAs($otherTeacher)->get(route('teacher.courses.students', $this->course))->assertForbidden();
    }

    // ---------- Notifications ----------

    public function test_activity_notifications_are_sent(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);

        // មេរៀនថ្មី → សិស្ស
        $this->actingAs($this->teacher)->post(route('teacher.lessons.store', $this->lesson->section), [
            'title' => 'L2', 'content_type' => 'video_link', 'video_link' => 'https://youtu.be/ImtZ5yENzgE',
        ]);
        Notification::assertSentTo($this->student, CourseActivityNotification::class, fn ($n) => $n->type === 'lesson');

        // ចុះឈ្មោះ → គ្រូ
        $this->actingAs($this->stranger)->post(route('courses.enroll', $this->course));
        Notification::assertSentTo($this->teacher, CourseActivityNotification::class, fn ($n) => $n->type === 'enroll');

        // ស្នើសុំពិនិត្យ → Admin, ផ្សព្វផ្សាយ → គ្រូ
        $draft = Course::create(['teacher_id' => $this->teacher->id, 'title' => 'Draft X', 'slug' => 'draft-x', 'status' => 'draft']);
        $s = Section::create(['course_id' => $draft->id, 'title' => 'S', 'order_sort' => 1]);
        Lesson::create(['section_id' => $s->id, 'title' => 'L', 'content_type' => 'video_link', 'content_url' => 'https://youtu.be/ImtZ5yENzgE', 'order_sort' => 1]);

        $this->actingAs($this->teacher)->post(route('teacher.courses.submitReview', $draft));
        Notification::assertSentTo($admin, CourseActivityNotification::class, fn ($n) => $n->type === 'review');

        $this->actingAs($admin)->patch(route('admin.courses.toggleStatus', $draft));
        Notification::assertSentTo($this->teacher, CourseActivityNotification::class, fn ($n) => $n->type === 'course');

        // តេស្តថ្មី (សំណួរទីមួយ) → សិស្ស
        $quiz = Quiz::create(['course_id' => $this->course->id, 'title' => 'Final', 'passing_score' => 50]);
        $this->actingAs($this->teacher)->post(route('teacher.quiz.questions.store', $quiz), [
            'question' => 'Q', 'option_a' => 'a', 'option_b' => 'b', 'option_c' => 'c', 'option_d' => 'd', 'correct_option' => 'a',
        ]);
        Notification::assertSentTo($this->student, CourseActivityNotification::class, fn ($n) => $n->type === 'quiz');
    }
}
