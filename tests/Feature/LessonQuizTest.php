<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\Quiz;
use App\Models\Section;
use App\Models\User;
use App\Support\CertificateIssuer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Quiz តាមមេរៀន៖ ត្រូវជាប់ទើបទៅមេរៀនបន្ទាប់ និងទើបទទួលវិញ្ញាបនបត្រ
 */
class LessonQuizTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;
    private User $student;
    private Course $course;
    private Lesson $lesson1;
    private Lesson $lesson2;
    private Lesson $lesson3;
    private Quiz $quiz1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create(['role' => 'teacher']);
        $this->student = User::factory()->create(['role' => 'student']);

        $this->course = Course::create(['teacher_id' => $this->teacher->id, 'title' => 'C', 'slug' => 'c', 'status' => 'published']);
        $section = Section::create(['course_id' => $this->course->id, 'title' => 'S', 'order_sort' => 1]);
        [$this->lesson1, $this->lesson2, $this->lesson3] = collect([1, 2, 3])->map(fn ($i) => Lesson::create([
            'section_id' => $section->id, 'title' => "L{$i}", 'content_type' => 'video_link',
            'content_url' => 'https://youtu.be/ImtZ5yENzgE', 'order_sort' => $i,
        ]))->all();

        // Quiz សម្រាប់មេរៀនទី ១ (សំណួរ ១ ចម្លើយត្រូវ = b)
        $this->quiz1 = Quiz::create(['course_id' => $this->course->id, 'lesson_id' => $this->lesson1->id, 'title' => 'L1 Quiz', 'passing_score' => 50, 'show_answers' => 'always']);
        $this->quiz1->questions()->create(['question' => 'Q', 'option_a' => 'A', 'option_b' => 'B', 'option_c' => 'C', 'option_d' => 'D', 'correct_option' => 'b']);

        Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id]);
    }

    private function answer(Quiz $quiz, string $option)
    {
        $this->actingAs($this->student)->get(route('student.lesson-quiz.take', [$this->course->slug, $quiz->lesson_id]))->assertOk();

        return $this->actingAs($this->student)->post(route('student.lesson-quiz.submit', [$this->course->slug, $quiz->lesson_id]), [
            'answers' => [$quiz->questions()->first()->id => $option],
        ]);
    }

    public function test_course_quiz_relation_ignores_lesson_quizzes(): void
    {
        $this->assertNull($this->course->quiz);
        $this->assertSame([$this->quiz1->id], $this->course->lessonQuizzes()->pluck('id')->all());
        $this->assertSame($this->quiz1->id, $this->lesson1->quiz->id);

        $final = Quiz::create(['course_id' => $this->course->id, 'title' => 'Final', 'passing_score' => 70, 'show_answers' => 'always']);
        $this->assertSame($final->id, $this->course->fresh()->quiz->id);
    }

    public function test_lesson_with_quiz_cannot_be_marked_complete_manually(): void
    {
        $this->actingAs($this->student)
            ->post(route('student.lessons.complete', $this->lesson1))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('lesson_completions', ['user_id' => $this->student->id, 'lesson_id' => $this->lesson1->id]);
    }

    public function test_passing_lesson_quiz_completes_the_lesson(): void
    {
        $this->answer($this->quiz1, 'b')->assertRedirect();

        $this->assertDatabaseHas('lesson_completions', ['user_id' => $this->student->id, 'lesson_id' => $this->lesson1->id]);
    }

    public function test_failing_lesson_quiz_does_not_complete_the_lesson(): void
    {
        $this->answer($this->quiz1, 'a')->assertRedirect();

        $this->assertDatabaseMissing('lesson_completions', ['user_id' => $this->student->id, 'lesson_id' => $this->lesson1->id]);
    }

    public function test_next_lessons_are_locked_until_quiz_is_passed(): void
    {
        // មេរៀនទី ២ និង ៣ ចាក់សោ → ត្រឡប់ទៅមេរៀនចុងក្រោយដែលបើក (មេរៀនទី ១)
        $this->actingAs($this->student)
            ->get(route('student.learn', ['course' => $this->course->slug, 'lesson' => $this->lesson3->id]))
            ->assertRedirect(route('student.learn', ['course' => $this->course->slug, 'lesson' => $this->lesson1->id]))
            ->assertSessionHas('error');

        $this->actingAs($this->student)
            ->post(route('student.lessons.complete', $this->lesson2))
            ->assertForbidden();

        $this->answer($this->quiz1, 'b');

        $this->actingAs($this->student)
            ->get(route('student.learn', ['course' => $this->course->slug, 'lesson' => $this->lesson3->id]))
            ->assertOk();
    }

    public function test_quiz_of_locked_lesson_cannot_be_opened(): void
    {
        $quiz2 = Quiz::create(['course_id' => $this->course->id, 'lesson_id' => $this->lesson2->id, 'title' => 'L2 Quiz', 'passing_score' => 50, 'show_answers' => 'always']);
        $quiz2->questions()->create(['question' => 'Q', 'option_a' => 'A', 'option_b' => 'B', 'option_c' => 'C', 'option_d' => 'D', 'correct_option' => 'a']);

        $this->actingAs($this->student)
            ->get(route('student.lesson-quiz.show', [$this->course->slug, $this->lesson2->id]))
            ->assertForbidden();
    }

    public function test_lesson_must_belong_to_course(): void
    {
        $other = Course::create(['teacher_id' => $this->teacher->id, 'title' => 'O', 'slug' => 'o', 'status' => 'published']);

        $this->actingAs($this->student)
            ->get(route('student.lesson-quiz.show', [$other->slug, $this->lesson1->id]))
            ->assertNotFound();
    }

    public function test_owner_preview_is_not_locked(): void
    {
        $this->actingAs($this->teacher)
            ->get(route('student.learn', ['course' => $this->course->slug, 'lesson' => $this->lesson3->id]))
            ->assertOk();
    }

    public function test_certificate_requires_passing_lesson_quizzes(): void
    {
        // មេរៀនទាំងអស់បានបញ្ចប់ (ឧ. មុនពេលគ្រូបន្ថែម Quiz) ប៉ុន្តែមិនទាន់ជាប់ Quiz មេរៀន
        foreach ([$this->lesson1, $this->lesson2, $this->lesson3] as $lesson) {
            LessonCompletion::create(['user_id' => $this->student->id, 'lesson_id' => $lesson->id]);
        }
        $this->assertFalse(CertificateIssuer::qualifies($this->student, $this->course));

        $this->answer($this->quiz1, 'b');

        $this->assertTrue(CertificateIssuer::qualifies($this->student, $this->course));
        $this->assertTrue(Certificate::where('user_id', $this->student->id)->exists());
    }

    public function test_teacher_can_manage_lesson_quiz_but_not_other_teachers(): void
    {
        $this->actingAs($this->teacher)->get(route('teacher.lesson-quiz.manage', $this->lesson2))->assertOk();

        $this->actingAs($this->teacher)->post(route('teacher.lesson-quiz.store', $this->lesson2), [
            'title' => 'L2 Quiz', 'passing_score' => 60, 'show_answers' => 'always',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('quizzes', ['lesson_id' => $this->lesson2->id, 'course_id' => $this->course->id, 'passing_score' => 60]);
        $this->assertNull($this->course->fresh()->quiz, 'saving a lesson quiz must not create the final quiz');

        $other = User::factory()->create(['role' => 'teacher']);
        $this->actingAs($other)->get(route('teacher.lesson-quiz.manage', $this->lesson2))->assertForbidden();
        $this->actingAs($other)->post(route('teacher.lesson-quiz.store', $this->lesson2), [
            'title' => 'X', 'passing_score' => 50, 'show_answers' => 'always',
        ])->assertForbidden();
    }

    public function test_new_quiz_redirects_to_add_question_step(): void
    {
        $page = route('teacher.lesson-quiz.manage', $this->lesson2);

        // Quiz ថ្មី → ទៅផ្នែក "បន្ថែមសំណួរ"
        $this->actingAs($this->teacher)->from($page)
            ->post(route('teacher.lesson-quiz.store', $this->lesson2), ['title' => 'L2', 'passing_score' => 70, 'show_answers' => 'always'])
            ->assertRedirect($page . '#add-question');

        // កែ Quiz ដែលមានស្រាប់ → នៅទំព័រដដែល
        $this->actingAs($this->teacher)->from($page)
            ->post(route('teacher.lesson-quiz.store', $this->lesson2), ['title' => 'L2', 'passing_score' => 80, 'show_answers' => 'always'])
            ->assertRedirect($page);
    }

    public function test_turning_limits_off_clears_them(): void
    {
        $this->quiz1->update(['time_limit_minutes' => 10, 'max_attempts' => 3]);

        // Toggle បិទ → hidden input ផ្ញើតម្លៃទទេ → គ្មានកំណត់
        $this->actingAs($this->teacher)->post(route('teacher.lesson-quiz.store', $this->lesson1), [
            'title' => 'L1 Quiz', 'passing_score' => 50, 'show_answers' => 'always',
            'time_limit_minutes' => '', 'max_attempts' => '',
        ])->assertSessionHasNoErrors();

        $this->quiz1->refresh();
        $this->assertNull($this->quiz1->time_limit_minutes);
        $this->assertNull($this->quiz1->max_attempts);
    }

    public function test_result_page_shows_next_lesson_attempt_number_and_explanation(): void
    {
        $this->quiz1->questions()->first()->update(['explanation' => 'ERD means Entity Relationship Diagram.']);

        $this->answer($this->quiz1, 'a'); // លើកទី ១ — ធ្លាក់
        $res = $this->answer($this->quiz1, 'b'); // លើកទី ២ — ជាប់
        $attempt = \App\Models\QuizAttempt::where('user_id', $this->student->id)->latest('id')->first();

        $res->assertRedirect(route('student.lesson-quiz.result', [$this->course->slug, $this->lesson1->id, $attempt->id]));

        $this->actingAs($this->student)
            ->get(route('student.lesson-quiz.result', [$this->course->slug, $this->lesson1->id, $attempt->id]))
            ->assertOk()
            ->assertSee(__('Next Lesson'))
            ->assertSee(route('student.learn', ['course' => $this->course->slug, 'lesson' => $this->lesson2->id]), false)
            ->assertSee(__('Attempt #:number', ['number' => 2]))
            ->assertSee('ERD means Entity Relationship Diagram.')
            ->assertDontSee(__('Retake Quiz')); // 100% → មិនបាច់ធ្វើម្តងទៀត
    }

    public function test_teacher_can_save_question_explanation(): void
    {
        $this->actingAs($this->teacher)->post(route('teacher.quiz.questions.store', $this->quiz1), [
            'question' => 'Q2', 'option_a' => 'A', 'option_b' => 'B', 'option_c' => 'C', 'option_d' => 'D',
            'correct_option' => 'c', 'explanation' => 'Because C.',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('quiz_questions', ['quiz_id' => $this->quiz1->id, 'question' => 'Q2', 'explanation' => 'Because C.']);
    }

    public function test_deleting_lesson_deletes_its_quiz(): void
    {
        $this->lesson1->delete();

        $this->assertModelMissing($this->quiz1);
    }
}
