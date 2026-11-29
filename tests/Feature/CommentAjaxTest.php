<?php

namespace Tests\Feature;

use App\Events\CommentDeleted;
use App\Events\NewCommentEvent;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonComment;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * Post / Delete comment តាម AJAX (មិន reload ទំព័រ) — ឆ្លើយជា JSON
 */
class CommentAjaxTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;
    private User $student;
    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();
        Event::fake([NewCommentEvent::class, CommentDeleted::class]);

        $this->teacher = User::factory()->create(['role' => 'teacher']);
        $this->student = User::factory()->create(['role' => 'student']);

        $course = Course::create(['teacher_id' => $this->teacher->id, 'title' => 'C', 'slug' => 'c', 'status' => 'published']);
        $section = Section::create(['course_id' => $course->id, 'title' => 'S', 'order_sort' => 1]);
        $this->lesson = Lesson::create([
            'section_id' => $section->id, 'title' => 'L', 'content_type' => 'video_link',
            'content_url' => 'https://youtu.be/ImtZ5yENzgE', 'order_sort' => 1,
        ]);
        Enrollment::create(['user_id' => $this->student->id, 'course_id' => $course->id]);
    }

    public function test_json_post_returns_rendered_comment_card(): void
    {
        $res = $this->actingAs($this->student)
            ->postJson(route('lessons.comments.store', $this->lesson), ['body' => 'Nice lesson'])
            ->assertCreated()
            ->assertJsonPath('message', __('Comment posted!'));

        $comment = LessonComment::firstOrFail();
        $this->assertStringContainsString('id="comment-' . $comment->id . '"', $res->json('html'));
        $this->assertStringContainsString('Nice lesson', $res->json('html'));
        // ម្ចាស់ comment ឃើញប៊ូតុងលុប
        $this->assertStringContainsString('js-comment-delete', $res->json('html'));
    }

    public function test_json_post_escapes_html_in_comment(): void
    {
        $html = $this->actingAs($this->student)
            ->postJson(route('lessons.comments.store', $this->lesson), ['body' => '<script>alert(1)</script>'])
            ->assertCreated()
            ->json('html');

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_json_post_validation_error_returns_422(): void
    {
        $this->actingAs($this->student)
            ->postJson(route('lessons.comments.store', $this->lesson), ['body' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');
    }

    public function test_json_delete_returns_id(): void
    {
        $comment = LessonComment::create(['lesson_id' => $this->lesson->id, 'user_id' => $this->student->id, 'comment' => 'x']);

        $this->actingAs($this->student)
            ->deleteJson(route('lessons.comments.destroy', $comment))
            ->assertOk()
            ->assertJson(['id' => $comment->id, 'message' => __('Comment deleted.')]);

        $this->assertModelMissing($comment);
    }

    public function test_cannot_delete_someone_elses_comment_via_json(): void
    {
        $comment = LessonComment::create(['lesson_id' => $this->lesson->id, 'user_id' => $this->teacher->id, 'comment' => 'x']);

        $this->actingAs($this->student)
            ->deleteJson(route('lessons.comments.destroy', $comment))
            ->assertForbidden();

        $this->assertModelExists($comment);
    }
}
