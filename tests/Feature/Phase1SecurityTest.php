<?php

namespace Tests\Feature;

use App\Events\CommentDeleted;
use App\Events\NewCommentEvent;
use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\LessonComment;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Phase 1 — តេស្តសុវត្ថិភាព និងការជួសជុលកំហុស
 */
class Phase1SecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;
    private User $otherTeacher;
    private User $student;
    private Course $course;
    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create(['role' => 'teacher']);
        $this->otherTeacher = User::factory()->create(['role' => 'teacher']);
        $this->student = User::factory()->create(['role' => 'student']);

        $this->course = $this->makeCourse($this->teacher, 'published');
        $this->lesson = $this->course->sections()->first()->lessons()->first();
    }

    private function makeCourse(User $teacher, string $status): Course
    {
        $category = Category::firstOrCreate(['slug' => 'web'], ['name' => 'Web']);
        $title = 'Course ' . Str::random(6);

        $course = Course::create([
            'teacher_id' => $teacher->id,
            'category_id' => $category->id,
            'title' => $title,
            'slug' => Str::slug($title),
            'status' => $status,
        ]);

        $section = Section::create(['course_id' => $course->id, 'title' => 'S1', 'order_sort' => 1]);
        Lesson::create([
            'section_id' => $section->id,
            'title' => 'L1',
            'content_type' => 'video_link',
            'content_url' => 'https://www.youtube.com/watch?v=ImtZ5yENzgE',
            'order_sort' => 1,
        ]);

        return $course;
    }

    private function enroll(User $user, Course $course): void
    {
        Enrollment::create(['user_id' => $user->id, 'course_id' => $course->id]);
    }

    private function makeAttachment(): LessonAttachment
    {
        Storage::fake('public');
        Storage::fake('local'); // ឯកសារចាស់នៅលើ public — controller ត្រូវរកឃើញវា (fallback)
        Storage::disk('public')->put('attachments/' . $this->lesson->id . '/notes.pdf', 'pdf');

        return $this->lesson->attachments()->create([
            'name' => 'notes.pdf',
            'file_path' => 'attachments/' . $this->lesson->id . '/notes.pdf',
            'file_type' => 'pdf',
            'file_size' => 3,
        ]);
    }

    // ---------- 1.2 Routes ----------

    public function test_guest_is_redirected_from_formerly_public_routes(): void
    {
        $this->get(route('student.quiz.take', $this->course->slug))->assertRedirect(route('login'));
        $this->get(route('student.quiz.result', [$this->course->slug, 1]))->assertRedirect(route('login'));
        $this->post(route('notifications.readAll'))->assertRedirect(route('login'));
    }

    public function test_student_cannot_reach_teacher_quiz_management(): void
    {
        $this->actingAs($this->student)
            ->get(route('teacher.quiz.manage', $this->course->id))
            ->assertForbidden();
    }

    // ---------- 1.3 Attachments ----------

    public function test_unenrolled_student_cannot_download_attachment(): void
    {
        $attachment = $this->makeAttachment();

        $this->actingAs($this->student)
            ->get(route('lessons.attachments.download', $attachment))
            ->assertForbidden();
    }

    public function test_enrolled_student_can_download_attachment(): void
    {
        $attachment = $this->makeAttachment();
        $this->enroll($this->student, $this->course);

        $this->actingAs($this->student)
            ->get(route('lessons.attachments.download', $attachment))
            ->assertOk();
    }

    public function test_other_teacher_cannot_upload_or_delete_attachment(): void
    {
        $attachment = $this->makeAttachment();

        $this->actingAs($this->otherTeacher)
            ->post(route('lessons.attachments.store', $this->lesson), [
                'attachment' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->actingAs($this->otherTeacher)
            ->delete(route('lessons.attachments.destroy', $attachment))
            ->assertForbidden();

        $this->assertDatabaseHas('lesson_attachments', ['id' => $attachment->id]);
    }

    public function test_owner_can_upload_and_delete_attachment(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $this->actingAs($this->teacher)
            ->post(route('lessons.attachments.store', $this->lesson), [
                'attachment' => UploadedFile::fake()->create('slides.pdf', 10, 'application/pdf'),
            ])
            ->assertRedirect();

        // ឯកសារថ្មីទៅ disk ឯកជន (local) មិនមែន public ទេ
        $attachment = LessonAttachment::firstOrFail();
        Storage::disk('local')->assertExists($attachment->file_path);
        Storage::disk('public')->assertMissing($attachment->file_path);

        $this->actingAs($this->teacher)
            ->delete(route('lessons.attachments.destroy', $attachment))
            ->assertRedirect();

        Storage::disk('local')->assertMissing($attachment->file_path);
        $this->assertDatabaseMissing('lesson_attachments', ['id' => $attachment->id]);
    }

    public function test_attachment_upload_rejects_php_files(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $this->actingAs($this->teacher)
            ->post(route('lessons.attachments.store', $this->lesson), [
                'attachment' => UploadedFile::fake()->create('shell.php', 1, 'application/x-php'),
            ])
            ->assertSessionHasErrors('attachment');

        $this->assertDatabaseCount('lesson_attachments', 0);
    }

    // ---------- 1.4 Draft courses ----------

    public function test_draft_course_is_hidden_from_public(): void
    {
        $draft = $this->makeCourse($this->teacher, 'draft');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($this->course->title)
            ->assertDontSee($draft->title);

        $this->get(route('courses.show', $draft->slug))->assertNotFound();
        $this->actingAs($this->student)->get(route('courses.show', $draft->slug))->assertNotFound();
    }

    public function test_owner_can_view_own_draft_course(): void
    {
        $draft = $this->makeCourse($this->teacher, 'draft');

        $this->actingAs($this->teacher)->get(route('courses.show', $draft->slug))->assertOk();
    }

    public function test_student_cannot_enroll_in_draft_course(): void
    {
        $draft = $this->makeCourse($this->teacher, 'draft');

        $this->actingAs($this->student)->post(route('courses.enroll', $draft))->assertNotFound();
        $this->assertDatabaseMissing('enrollments', ['user_id' => $this->student->id, 'course_id' => $draft->id]);
    }

    // ---------- 1.5 Enrollment checks ----------

    public function test_unenrolled_student_cannot_mark_lesson_complete(): void
    {
        $this->actingAs($this->student)
            ->post(route('student.lessons.complete', $this->lesson))
            ->assertForbidden();

        $this->assertDatabaseCount('lesson_completions', 0);
    }

    public function test_unenrolled_student_cannot_comment(): void
    {
        $this->actingAs($this->student)
            ->post(route('lessons.comments.store', $this->lesson), ['body' => 'hello'])
            ->assertForbidden();

        $this->assertDatabaseCount('lesson_comments', 0);
    }

    public function test_learn_falls_back_to_first_lesson_for_foreign_lesson_id(): void
    {
        $other = $this->makeCourse($this->otherTeacher, 'published');
        $foreignLesson = $other->sections()->first()->lessons()->first();
        $this->enroll($this->student, $this->course);

        $this->actingAs($this->student)
            ->get(route('student.learn', ['course' => $this->course->slug, 'lesson' => $foreignLesson->id]))
            ->assertOk()
            ->assertViewHas('currentLesson', fn ($l) => $l->id === $this->lesson->id);
    }

    public function test_learn_handles_course_without_lessons(): void
    {
        $empty = Course::create([
            'teacher_id' => $this->teacher->id,
            'title' => 'Empty',
            'slug' => 'empty-course',
            'status' => 'published',
        ]);
        $this->enroll($this->student, $empty);

        $this->actingAs($this->student)
            ->get(route('student.learn', $empty->slug))
            ->assertOk();
    }

    // ---------- 1.6 Teacher course CRUD ----------

    public function test_owner_can_update_course(): void
    {
        $oldSlug = $this->course->slug;

        $this->actingAs($this->teacher)
            ->put(route('teacher.courses.update', $this->course), [
                'title' => 'Renamed Course',
                'category_id' => $this->course->category_id,
                'description' => 'New description',
            ])
            ->assertRedirect(route('teacher.courses.edit', $this->course));

        $this->course->refresh();
        $this->assertSame('Renamed Course', $this->course->title);
        $this->assertNotSame($oldSlug, $this->course->slug);
    }

    public function test_other_teacher_cannot_update_or_delete_course(): void
    {
        $this->actingAs($this->otherTeacher)
            ->put(route('teacher.courses.update', $this->course), [
                'title' => 'Hacked',
                'category_id' => $this->course->category_id,
            ])
            ->assertForbidden();

        $this->actingAs($this->otherTeacher)
            ->delete(route('teacher.courses.destroy', $this->course))
            ->assertForbidden();

        $this->assertDatabaseHas('courses', ['id' => $this->course->id, 'title' => $this->course->title]);
    }

    public function test_owner_can_delete_course_and_its_files(): void
    {
        $attachment = $this->makeAttachment();

        $this->actingAs($this->teacher)
            ->delete(route('teacher.courses.destroy', $this->course))
            ->assertRedirect(route('teacher.courses.index'));

        $this->assertDatabaseMissing('courses', ['id' => $this->course->id]);
        Storage::disk('public')->assertMissing($attachment->file_path);
    }

    // ---------- 1.7 Real-time comments ----------

    public function test_posting_and_deleting_comment_broadcasts_events(): void
    {
        Event::fake([NewCommentEvent::class, CommentDeleted::class]);
        $this->enroll($this->student, $this->course);

        $this->actingAs($this->student)
            ->post(route('lessons.comments.store', $this->lesson), ['body' => 'Great lesson'])
            ->assertRedirect();

        $comment = LessonComment::firstOrFail();
        $this->assertSame('Great lesson', $comment->comment);
        Event::assertDispatched(NewCommentEvent::class);

        $this->actingAs($this->student)
            ->delete(route('lessons.comments.destroy', $comment))
            ->assertRedirect();

        Event::assertDispatched(CommentDeleted::class, fn ($e) => $e->commentId === $comment->id);
    }

    public function test_lesson_channel_authorizes_only_course_members(): void
    {
        // phpunit ប្រើ broadcaster 'null' — ប្តូរទៅ reverb ហើយចុះឈ្មោះ channel ម្តងទៀត
        config(['broadcasting.default' => 'reverb']);
        require base_path('routes/channels.php');

        $authorize = fn (User $user) => $this->actingAs($user)->post('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-lesson.' . $this->lesson->id,
        ]);

        $authorize($this->student)->assertForbidden();

        $this->enroll($this->student, $this->course);
        $authorize($this->student)->assertOk();
        $authorize($this->teacher)->assertOk();
    }
}
