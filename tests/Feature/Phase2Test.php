<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Section;
use App\Models\User;
use App\Notifications\NewLessonCommentNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Phase 2 — គ្រូជាអ្នករៀន, គ្រប់គ្រងមាតិកា, Admin, វិញ្ញាបនបត្រ, ឯកសារឯកជន
 */
class Phase2Test extends TestCase
{
    use RefreshDatabase;

    private User $teacher;
    private User $otherTeacher;
    private User $student;
    private User $admin;
    private Course $course;
    private Section $section;
    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create(['role' => 'teacher']);
        $this->otherTeacher = User::factory()->create(['role' => 'teacher']);
        $this->student = User::factory()->create(['role' => 'student']);
        $this->admin = User::factory()->create(['role' => 'admin']);

        $this->course = $this->makeCourse($this->teacher);
        $this->section = $this->course->sections()->first();
        $this->lesson = $this->section->lessons()->first();
    }

    private function makeCourse(User $teacher, string $status = 'published'): Course
    {
        $title = 'Course ' . Str::random(6);
        $course = Course::create([
            'teacher_id' => $teacher->id,
            'title' => $title,
            'slug' => Str::slug($title),
            'status' => $status,
        ]);
        $section = Section::create(['course_id' => $course->id, 'title' => 'S1', 'order_sort' => 1]);
        Lesson::create([
            'section_id' => $section->id, 'title' => 'L1', 'content_type' => 'video_link',
            'content_url' => 'https://www.youtube.com/watch?v=ImtZ5yENzgE', 'order_sort' => 1,
        ]);

        return $course;
    }

    private function addQuiz(Course $course): Quiz
    {
        $quiz = Quiz::create(['course_id' => $course->id, 'title' => 'Final', 'passing_score' => 50]);
        $quiz->questions()->create([
            'question' => '2+2?', 'option_a' => '4', 'option_b' => '3', 'option_c' => '5', 'option_d' => '1', 'correct_option' => 'a',
        ]);

        return $quiz;
    }

    // ---------- 2.1 Teacher as learner / preview ----------

    public function test_my_learning_hides_teachers_own_courses(): void
    {
        $other = $this->makeCourse($this->otherTeacher);
        Enrollment::create(['user_id' => $this->teacher->id, 'course_id' => $this->course->id]); // ការចុះឈ្មោះចាស់
        Enrollment::create(['user_id' => $this->teacher->id, 'course_id' => $other->id]);

        $this->actingAs($this->teacher)->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee($other->title)
            ->assertDontSee($this->course->title);
    }

    public function test_owner_preview_does_not_save_progress_or_quiz_attempts(): void
    {
        $quiz = $this->addQuiz($this->course);

        $this->actingAs($this->teacher)->get(route('student.learn', $this->course->slug))
            ->assertOk()->assertSee('Preview mode');

        $this->actingAs($this->teacher)->post(route('student.lessons.complete', $this->lesson));
        $this->assertDatabaseCount('lesson_completions', 0);

        $this->actingAs($this->teacher)
            ->post(route('student.quiz.submit', $this->course->slug), ['answers' => [$quiz->questions->first()->id => 'a']])
            ->assertOk()
            ->assertSee('100%');
        $this->assertDatabaseCount('quiz_attempts', 0);
    }

    public function test_owner_cannot_review_own_course(): void
    {
        Enrollment::create(['user_id' => $this->teacher->id, 'course_id' => $this->course->id]);

        $this->actingAs($this->teacher)
            ->post(route('courses.reviews.store', $this->course), ['rating' => 5])
            ->assertSessionHas('error');

        $this->assertSame(0, CourseReview::count());
    }

    public function test_comment_notification_is_queued(): void
    {
        $this->assertInstanceOf(ShouldQueue::class, (new \ReflectionClass(NewLessonCommentNotification::class))->newInstanceWithoutConstructor());
    }

    // ---------- 2.2 Content management ----------

    public function test_other_teacher_cannot_edit_or_delete_sections_and_lessons(): void
    {
        $this->actingAs($this->otherTeacher)->put(route('teacher.sections.update', $this->section), ['title' => 'X'])->assertForbidden();
        $this->actingAs($this->otherTeacher)->delete(route('teacher.sections.destroy', $this->section))->assertForbidden();
        $this->actingAs($this->otherTeacher)->delete(route('teacher.lessons.destroy', $this->lesson))->assertForbidden();
        $this->actingAs($this->otherTeacher)->post(route('teacher.lessons.move', $this->lesson), ['direction' => 'down'])->assertForbidden();

        $this->assertDatabaseHas('lessons', ['id' => $this->lesson->id]);
    }

    public function test_owner_can_rename_reorder_and_delete(): void
    {
        $second = Lesson::create([
            'section_id' => $this->section->id, 'title' => 'L2', 'content_type' => 'video_link',
            'content_url' => 'https://youtu.be/ImtZ5yENzgE', 'order_sort' => 2,
        ]);

        $this->actingAs($this->teacher)->put(route('teacher.sections.update', $this->section), ['title' => 'Renamed']);
        $this->assertSame('Renamed', $this->section->fresh()->title);

        $this->actingAs($this->teacher)->post(route('teacher.lessons.move', $second), ['direction' => 'up']);
        $this->assertSame(['L2', 'L1'], $this->section->lessons()->pluck('title')->all());

        $this->actingAs($this->teacher)->delete(route('teacher.sections.destroy', $this->section));
        $this->assertDatabaseMissing('lessons', ['id' => $second->id]);
    }

    public function test_lesson_file_goes_to_private_disk_and_is_deleted_with_lesson(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $this->actingAs($this->teacher)->post(route('teacher.lessons.store', $this->section), [
            'title' => 'Slides', 'content_type' => 'pdf',
            'file_upload' => UploadedFile::fake()->create('slides.pdf', 50, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $lesson = Lesson::where('title', 'Slides')->firstOrFail();
        Storage::disk('local')->assertExists($lesson->content_url);
        Storage::disk('public')->assertMissing($lesson->content_url);

        $this->actingAs($this->teacher)->delete(route('teacher.lessons.destroy', $lesson));
        Storage::disk('local')->assertMissing($lesson->content_url);
    }

    public function test_submit_for_review_and_admin_publish_flow(): void
    {
        $draft = $this->makeCourse($this->teacher, 'draft');

        $this->actingAs($this->teacher)->post(route('teacher.courses.submitReview', $draft));
        $this->assertSame('pending', $draft->fresh()->status);

        // pending មិនទាន់បង្ហាញជាសាធារណៈ (សិស្សមើលមិនឃើញ)
        $this->actingAs($this->student)->get(route('courses.show', $draft->slug))->assertNotFound();

        $this->actingAs($this->admin)->patch(route('admin.courses.toggleStatus', $draft));
        $this->assertSame('published', $draft->fresh()->status);

        $this->actingAs($this->teacher)->post(route('teacher.courses.unpublish', $draft));
        $this->assertSame('draft', $draft->fresh()->status);
    }

    // ---------- 2.3 Admin ----------

    public function test_inactive_user_cannot_log_in_and_is_logged_out(): void
    {
        $this->student->update(['is_active' => false]);

        $this->post(route('login'), ['email' => $this->student->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // បើកំពុង login ពេលត្រូវបានបិទ → ចាកចេញ
        $this->actingAs($this->student)->get(route('student.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_can_toggle_active_but_not_for_self(): void
    {
        $this->actingAs($this->admin)->patch(route('admin.users.toggleActive', $this->student));
        $this->assertFalse($this->student->fresh()->is_active);

        $this->actingAs($this->admin)->patch(route('admin.users.toggleActive', $this->admin))->assertSessionHas('error');
        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_admin_manages_categories_and_enrollments(): void
    {
        $this->actingAs($this->admin)->post(route('admin.categories.store'), ['name' => 'Graphic Design']);
        $category = Category::where('name', 'Graphic Design')->firstOrFail();
        $this->assertSame('graphic-design', $category->slug);

        $this->course->update(['category_id' => $category->id]);
        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $category));
        $this->assertNull($this->course->fresh()->category_id);

        $enrollment = Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id]);
        $this->actingAs($this->admin)->get(route('admin.enrollments.index'))->assertOk()->assertSee($this->student->name);
        $this->actingAs($this->admin)->delete(route('admin.enrollments.destroy', $enrollment));
        $this->assertDatabaseMissing('enrollments', ['id' => $enrollment->id]);

        $this->actingAs($this->teacher)->get(route('admin.categories.index'))->assertForbidden();
    }

    // ---------- 2.4 Certificates ----------

    public function test_certificate_is_issued_once_with_fixed_date_and_verifies_by_code(): void
    {
        Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id]);

        $this->travelTo(now()->subDays(10));
        $this->actingAs($this->student)->post(route('student.lessons.complete', $this->lesson));
        $this->travelBack();

        $certificate = Certificate::firstOrFail();
        $this->assertSame(Certificate::codeFor($this->student->id, $this->course->id), $certificate->code);
        $issued = $certificate->issued_at->toDateString();

        // ទាញយកម្តងទៀតមិនបង្កើត row ថ្មី ហើយថ្ងៃចេញមិនប្តូរ
        $this->actingAs($this->student)->get(route('student.certificate.download', $this->course->slug))->assertOk();
        $this->assertSame(1, Certificate::count());
        $this->assertSame($issued, $certificate->fresh()->issued_at->toDateString());

        $this->get(route('certificate.verify', ['code' => strtolower($certificate->code)]))
            ->assertOk()->assertSee($this->student->name);
    }

    public function test_legacy_certificate_code_still_verifies(): void
    {
        Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id]);
        LessonCompletion::create(['user_id' => $this->student->id, 'lesson_id' => $this->lesson->id]);
        $this->assertSame(0, Certificate::count());

        $legacyCode = Certificate::codeFor($this->student->id, $this->course->id);

        $this->get(route('certificate.verify', ['code' => $legacyCode]))->assertOk()->assertSee($this->student->name);
        $this->assertSame(1, Certificate::count());
    }

    public function test_quiz_must_be_passed_for_certificate(): void
    {
        $quiz = $this->addQuiz($this->course);
        Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id]);
        LessonCompletion::create(['user_id' => $this->student->id, 'lesson_id' => $this->lesson->id]);

        $this->actingAs($this->student)->get(route('student.certificate.download', $this->course->slug))->assertRedirect();
        $this->assertSame(0, Certificate::count());

        // ត្រូវចាប់ផ្តើម (take) មុន ទើប submit បាន
        $this->actingAs($this->student)->get(route('student.quiz.take', $this->course->slug))->assertOk();
        $this->actingAs($this->student)->post(route('student.quiz.submit', $this->course->slug), ['answers' => [$quiz->questions->first()->id => 'a']]);
        $this->assertSame(1, QuizAttempt::count());
        $this->assertSame(1, Certificate::count());
    }

    // ---------- 2.5 Private files ----------

    public function test_lesson_file_route_checks_access_and_supports_legacy_public_files(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Storage::disk('public')->put('lessons/old.pdf', '%PDF-1.4 legacy');
        $this->lesson->update(['content_type' => 'pdf', 'content_url' => 'lessons/old.pdf']);

        $this->actingAs($this->student)->get(route('lessons.file', $this->lesson))->assertForbidden();

        Enrollment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id]);
        $this->actingAs($this->student)->get(route('lessons.file', $this->lesson))->assertOk();

        $this->artisan('elearn:privatize-files')->assertSuccessful();
        Storage::disk('local')->assertExists('lessons/old.pdf');
        Storage::disk('public')->assertMissing('lessons/old.pdf');
        $this->actingAs($this->student)->get(route('lessons.file', $this->lesson))->assertOk();
    }
}
