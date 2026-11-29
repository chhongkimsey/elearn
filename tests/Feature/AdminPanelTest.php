<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * ផ្ទាំង Admin៖ ស្វែងរក/ច្រោះ និងការការពារកុំឱ្យ Admin ប្តូរ role ខ្លួនឯង
 */
class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Root Admin']);
    }

    public function test_admin_cannot_change_own_role(): void
    {
        $this->actingAs($this->admin)
            ->patch(route('admin.users.updateRole', $this->admin), ['role' => 'student'])
            ->assertSessionHas('error');

        $this->assertSame('admin', $this->admin->fresh()->role);
    }

    public function test_admin_can_change_another_users_role(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        $this->actingAs($this->admin)
            ->patch(route('admin.users.updateRole', $user), ['role' => 'teacher'])
            ->assertSessionHas('success');

        $this->assertSame('teacher', $user->fresh()->role);
    }

    public function test_non_admin_cannot_open_admin_pages(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);

        $this->actingAs($teacher)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($teacher)->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_users_can_be_searched_and_filtered_by_role(): void
    {
        User::factory()->create(['role' => 'teacher', 'name' => 'Sokha Teacher']);
        User::factory()->create(['role' => 'student', 'name' => 'Dara Student']);

        $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['role' => 'teacher']))
            ->assertOk()
            ->assertSee('Sokha Teacher')
            ->assertDontSee('Dara Student');

        $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['q' => 'Dara']))
            ->assertOk()
            ->assertSee('Dara Student')
            ->assertDontSee('Sokha Teacher');
    }

    public function test_dashboard_and_course_list_render(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        Course::create(['teacher_id' => $teacher->id, 'title' => 'Draft One', 'slug' => 'draft-one', 'status' => 'draft']);

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Draft One');
        $this->actingAs($this->admin)->get(route('admin.courses.index', ['status' => 'draft']))->assertOk()->assertSee('Draft One');
    }
}
