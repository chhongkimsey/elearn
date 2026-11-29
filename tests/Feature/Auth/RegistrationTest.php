<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * ទំព័រចុះឈ្មោះ៖ ឈ្មោះ, username, អ៊ីមែល, (ទូរស័ព្ទ, ថ្ងៃកំណើត, ភេទ — ស្រេចចិត្ត), ពាក្យសម្ងាត់
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test User',
            'username' => 'test.user',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ], $overrides);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee(__('Username'))
            ->assertSee(__('Phone Number'))
            ->assertSee(__('Date of Birth'))
            ->assertSee(__('Gender'));
    }

    public function test_new_users_can_register_with_required_fields_only(): void
    {
        $response = $this->post('/register', $this->payload());

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertSame('test.user', $user->username);
        $this->assertNull($user->phone);
        $this->assertNull($user->birth_date);
        $this->assertNull($user->gender);
    }

    public function test_optional_details_are_saved(): void
    {
        $this->post('/register', $this->payload([
            'phone_code' => '+855',
            'phone_number' => '12 345 678',
            'birth_date' => '2001-04-15',
            'gender' => 'female',
        ]))->assertRedirect();

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertSame('+855 12 345 678', $user->phone);
        $this->assertSame('2001-04-15', $user->birth_date->toDateString());
        $this->assertSame('female', $user->gender);
    }

    public function test_username_is_lowercased_and_must_be_unique(): void
    {
        User::factory()->create(['username' => 'kim']);

        $this->post('/register', $this->payload(['username' => 'KIM']))
            ->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->post('/register', $this->payload(['username' => 'Sokha_01']))->assertRedirect();
        $this->assertSame('sokha_01', User::where('email', 'test@example.com')->value('username'));
    }

    public function test_username_rejects_invalid_characters(): void
    {
        foreach (['ab', 'has space', 'bad-dash', 'emoji🙂'] as $bad) {
            $this->post('/register', $this->payload(['username' => $bad]))->assertSessionHasErrors('username');
        }
        $this->assertGuest();
    }

    public function test_registration_defaults_to_student_role(): void
    {
        $this->post('/register', $this->payload())->assertRedirect();

        $this->assertSame('student', User::where('email', 'test@example.com')->value('role'));
    }

    public function test_user_can_register_as_teacher(): void
    {
        $this->post('/register', $this->payload(['role' => 'teacher']))->assertRedirect();

        $this->assertSame('teacher', User::where('email', 'test@example.com')->value('role'));
        // /dashboard → Teacher Studio
        $this->get(route('dashboard'))->assertRedirect(route('teacher.dashboard'));
    }

    public function test_cannot_register_as_admin(): void
    {
        // សុវត្ថិភាព៖ មិនអាចផ្ញើ role=admin ពី form បានទេ
        $this->post('/register', $this->payload(['role' => 'admin']))->assertSessionHasErrors('role');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }

    public function test_registration_screen_shows_role_choice(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('name="role" value="student"', false)
            ->assertSee('name="role" value="teacher"', false);
    }

    public function test_invalid_optional_details_are_rejected(): void
    {
        $this->post('/register', $this->payload([
            'phone_code' => '+999',
            'phone_number' => 'abc',
            'birth_date' => now()->addDay()->toDateString(),
            'gender' => 'robot',
        ]))->assertSessionHasErrors(['phone_code', 'phone_number', 'birth_date', 'gender']);

        $this->assertGuest();
    }
}
