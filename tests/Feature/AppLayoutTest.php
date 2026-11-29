<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * ទម្រង់ក្រោយ login (Sidebar + Top bar) និងទំព័រ My Learning ("Continue watching")
 */
class AppLayoutTest extends TestCase
{
    use RefreshDatabase;

    private function courseWithLessons(User $teacher, string $title, int $lessons): Course
    {
        $course = Course::create(['teacher_id' => $teacher->id, 'title' => $title, 'slug' => str($title)->slug(), 'status' => 'published']);
        $section = Section::create(['course_id' => $course->id, 'title' => 'S', 'order_sort' => 1]);
        foreach (range(1, $lessons) as $i) {
            Lesson::create([
                'section_id' => $section->id, 'title' => "L{$i}", 'content_type' => 'video_link',
                'content_url' => 'https://youtu.be/ImtZ5yENzgE', 'order_sort' => $i, 'duration' => 1800,
            ]);
        }

        return $course;
    }

    public function test_sidebar_shows_menu_for_each_role(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee(__('Browse Courses'))
            ->assertDontSee(__('Teacher Studio'));

        $this->actingAs(User::factory()->create(['role' => 'teacher']))
            ->get(route('teacher.dashboard'))
            ->assertOk()
            ->assertSee(__('Teacher Studio'))
            ->assertSee(__('Create Course'));

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(__('Categories'))
            ->assertSee(__('Enrollments'));
    }

    public function test_my_learning_shows_continue_watching_and_time_left(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);

        $inProgress = $this->courseWithLessons($teacher, 'Half Done Course', 2);
        $notStarted = $this->courseWithLessons($teacher, 'Fresh Course', 2);
        Enrollment::create(['user_id' => $student->id, 'course_id' => $inProgress->id]);
        Enrollment::create(['user_id' => $student->id, 'course_id' => $notStarted->id]);
        LessonCompletion::create(['user_id' => $student->id, 'lesson_id' => $inProgress->lessons()->first()->id]);

        $this->actingAs($student)->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee(__('Continue watching'))
            ->assertViewHas('continueWatching', fn ($c) => $c->pluck('title')->all() === ['Half Done Course'])
            ->assertViewHas('enrolledCourses', fn ($c) => $c->firstWhere('title', 'Fresh Course')->seconds_left === 3600)
            ->assertSee('50%');
    }

    public function test_browse_courses_keeps_sidebar_for_logged_in_users(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $this->courseWithLessons($teacher, 'Laravel Basics', 1);
        $this->courseWithLessons($teacher, 'MySQL Basics', 1);
        Course::create(['teacher_id' => $teacher->id, 'title' => 'Secret Draft', 'slug' => 'secret-draft', 'status' => 'draft']);

        // ភ្ញៀវ → ទំព័រដើមសាធារណៈ (រក្សាពាក្យស្វែងរក)
        $this->get(route('courses.index', ['search' => 'sql']))
            ->assertRedirect(route('home', ['search' => 'sql']) . '#courses');

        // login → ទម្រង់ Sidebar + បញ្ជីវគ្គ (មិនរាប់ draft)
        $student = User::factory()->create(['role' => 'student']);
        $this->actingAs($student)->get(route('courses.index'))
            ->assertOk()
            ->assertSee(__('My Learning'))      // ម៉ឺនុយ Sidebar
            ->assertSee('Laravel Basics')
            ->assertSee('MySQL Basics')
            ->assertDontSee('Secret Draft');

        $this->actingAs($student)->get(route('courses.index', ['search' => 'mysql']))
            ->assertOk()
            ->assertSee('MySQL Basics')
            ->assertDontSee('Laravel Basics');
    }

    public function test_course_details_keeps_sidebar_for_logged_in_users(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $course = $this->courseWithLessons($teacher, 'Docker Deep Dive', 2);

        // ភ្ញៀវ → ទំព័រសាធារណៈ (គ្មាន Sidebar)
        $this->get(route('courses.show', $course->slug))
            ->assertOk()
            ->assertSee('Docker Deep Dive')
            ->assertSee(__('Log in to Enroll'))
            ->assertDontSee(__('My Learning'));

        // login → Sidebar layout + មាតិកាវគ្គដដែល
        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->get(route('courses.show', $course->slug))
            ->assertOk()
            ->assertSee(__('My Learning'))
            ->assertSee('Docker Deep Dive')
            ->assertSee(__('View Curriculum'));
    }

    public function test_certificates_pages_keep_sidebar_for_logged_in_users(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $done = $this->courseWithLessons($teacher, 'Finished Course', 1);
        $half = $this->courseWithLessons($teacher, 'Halfway Course', 2);
        Enrollment::create(['user_id' => $student->id, 'course_id' => $done->id]);
        Enrollment::create(['user_id' => $student->id, 'course_id' => $half->id]);
        LessonCompletion::create(['user_id' => $student->id, 'lesson_id' => $done->lessons()->first()->id]);
        LessonCompletion::create(['user_id' => $student->id, 'lesson_id' => $half->lessons()->first()->id]);

        $code = \App\Models\Certificate::codeFor($student->id, $done->id);

        // ទំព័រ My Certificates៖ ចេញវិញ្ញាបនបត្រវគ្គដែលបានបញ្ចប់ + បង្ហាញវគ្គកំពុងរៀន
        $this->actingAs($student)->get(route('certificates.index'))
            ->assertOk()
            ->assertSee(__('My Learning'))
            ->assertSee('Finished Course')
            ->assertSee($code)
            ->assertSee('Halfway Course')
            ->assertSee('50%');
        $this->assertDatabaseHas('certificates', ['user_id' => $student->id, 'course_id' => $done->id]);

        // ផ្ទៀងផ្ទាត់ពេល login → នៅតែមាន Sidebar
        $this->actingAs($student)->get(route('certificate.verify', ['code' => $code]))
            ->assertOk()
            ->assertSee(__('My Learning'))
            ->assertSee('Finished Course');

        // ភ្ញៀវ → ទំព័រផ្ទៀងផ្ទាត់សាធារណៈ; /certificates តម្រូវឱ្យ login
        auth()->logout();
        $this->get(route('certificate.verify'))->assertOk()->assertDontSee(__('My Learning'));
        $this->get(route('certificates.index'))->assertRedirect(route('login'));
    }
}
