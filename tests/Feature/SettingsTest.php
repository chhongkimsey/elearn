<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Notifications\CourseActivityNotification;
use App\Support\CourseNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * ទំព័រ Settings (យកលំនាំពី Sarona LMS)៖ Profile, រូបភាព, ចំណូលចិត្តការជូនដំណឹង
 */
class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_page_renders_for_every_role(): void
    {
        // ភ្ញៀវ → ទៅ login (ពិនិត្យមុន actingAs)
        $this->get(route('settings'))->assertRedirect(route('login'));

        foreach (['student', 'teacher', 'admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route('settings'))
                ->assertOk()
                ->assertSee(__('Appearance'));
        }
    }

    public function test_profile_photo_and_phone_can_be_updated_and_removed(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('settings.profile'), [
            'name' => 'New Name', 'email' => $user->email, 'phone' => '012 345 678',
            // រូប PNG 1x1 ពិត (PHP នេះគ្មាន GD ដើម្បីបង្កើតរូប fake)
            'photo' => UploadedFile::fake()->createWithContent('me.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')),
        ])->assertRedirect(route('settings', ['tab' => 'profile']));

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('012 345 678', $user->phone);
        Storage::disk('public')->assertExists($user->avatar);

        $old = $user->avatar;
        $this->actingAs($user)->patch(route('settings.profile'), [
            'name' => 'New Name', 'email' => $user->email, 'remove_photo' => 1,
        ]);
        $this->assertNull($user->fresh()->avatar);
        Storage::disk('public')->assertMissing($old);
    }

    public function test_changing_email_requires_reverification_and_must_be_unique(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->patch(route('settings.profile'), ['name' => $user->name, 'email' => $other->email])
            ->assertSessionHasErrors('email');

        $this->actingAs($user)->patch(route('settings.profile'), ['name' => $user->name, 'email' => 'fresh@example.com']);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_disabled_preference_stops_that_notification(): void
    {
        Notification::fake();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $course = Course::create(['teacher_id' => $teacher->id, 'title' => 'C', 'slug' => 'c', 'status' => 'published']);
        Enrollment::create(['user_id' => $student->id, 'course_id' => $course->id]);

        // សិស្សបិទ "Course updates"
        $this->actingAs($student)->patch(route('settings.preferences'), ['prefs' => ['notify_comments' => 1]]);
        $this->assertFalse($student->fresh()->preference('notify_course_updates'));
        $this->assertTrue($student->fresh()->preference('notify_comments'));

        CourseNotifier::enrolledStudents($course, 'lesson', 'New lesson', '/');
        Notification::assertNotSentTo($student, CourseActivityNotification::class);

        // បើកវិញ → ទទួលបាន
        $this->actingAs($student)->patch(route('settings.preferences'), ['prefs' => ['notify_course_updates' => 1]]);
        CourseNotifier::enrolledStudents($course->fresh(), 'lesson', 'New lesson', '/');
        Notification::assertSentTo($student->fresh(), CourseActivityNotification::class);
    }
}
