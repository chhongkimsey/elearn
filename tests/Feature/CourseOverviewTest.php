<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * ទំព័រណែនាំវគ្គ (Course Overview)៖ "What you'll learn" និងតារាងមាតិកាដែលចុចបាន
 */
class CourseOverviewTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;
    private Course $course;
    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create(['role' => 'teacher']);
        $category = Category::create(['name' => 'Web', 'slug' => 'web-development']);

        $this->course = Course::create([
            'teacher_id' => $this->teacher->id,
            'category_id' => $category->id,
            'title' => 'Overview Course',
            'slug' => 'overview-course',
            'status' => 'published',
            'outcomes' => ['Build a REST API', 'Write feature tests'],
        ]);
        $section = Section::create(['course_id' => $this->course->id, 'title' => 'Intro', 'order_sort' => 1]);
        $this->lesson = Lesson::create([
            'section_id' => $section->id,
            'title' => 'Welcome Video',
            'content_type' => 'video_link',
            'content_url' => 'https://www.youtube.com/watch?v=ImtZ5yENzgE',
            'order_sort' => 1,
        ]);
    }

    private function lessonUrl(): string
    {
        return route('student.learn', ['course' => $this->course->slug, 'lesson' => $this->lesson->id]);
    }

    public function test_guest_sees_outcomes_and_locked_curriculum(): void
    {
        $this->get(route('courses.show', $this->course->slug))
            ->assertOk()
            ->assertSee('Build a REST API')
            ->assertSee('Welcome Video')
            ->assertDontSee($this->lessonUrl(), false);
    }

    public function test_enrolled_student_can_click_lessons_from_overview(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        Enrollment::create(['user_id' => $student->id, 'course_id' => $this->course->id]);

        $this->actingAs($student)
            ->get(route('courses.show', $this->course->slug))
            ->assertOk()
            ->assertSee($this->lessonUrl(), false);
    }

    public function test_outcomes_fall_back_to_description_bullets(): void
    {
        $this->course->update(['outcomes' => null, 'description' => "Intro text\n- First point\n• Second point"]);

        $this->assertSame(['First point', 'Second point'], $this->course->fresh()->learningOutcomes());
    }

    public function test_teacher_can_save_outcomes_one_per_line(): void
    {
        $this->actingAs($this->teacher)
            ->put(route('teacher.courses.update', $this->course), [
                'title' => $this->course->title,
                'category_id' => $this->course->category_id,
                'outcomes' => "- Design tables\r\n\r\nOptimize queries",
            ])
            ->assertRedirect();

        $this->assertSame(['Design tables', 'Optimize queries'], $this->course->fresh()->outcomes);
    }
}
