<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Logo៖ login ហើយ → My Learning, ភ្ញៀវ → ទំព័រដើម
 * ទំព័រ Help / Privacy / Terms៖ login ហើយ → ទម្រង់ Sidebar, ភ្ញៀវ → ទម្រង់សាធារណៈ
 */
class LogoAndPagesLayoutTest extends TestCase
{
    use RefreshDatabase;

    private function logoHref(string $html): ?string
    {
        // យក href របស់ link ដែលមាន logo (aria-label="eLearn")
        preg_match('/<a href="([^"]+)"[^>]*>\s*<span[^>]*aria-label="eLearn"/', $html, $m);

        return $m[1] ?? null;
    }

    public function test_logo_links_to_my_learning_when_signed_in(): void
    {
        foreach (['student', 'teacher', 'admin'] as $role) {
            $html = $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route('student.dashboard'))->assertOk()->getContent();

            $this->assertSame(route('student.dashboard'), $this->logoHref($html), "role: {$role}");
        }
    }

    public function test_logo_links_to_home_for_guests(): void
    {
        $html = $this->get(route('pages.help'))->assertOk()->getContent();

        $this->assertSame(route('home'), $this->logoHref($html));
    }

    public function test_help_page_uses_sidebar_layout_when_signed_in(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->get(route('pages.help'))
            ->assertOk()
            ->assertSee('<aside', false)               // Sidebar
            ->assertSee(__('My Learning'))
            ->assertSee(__('Help Center'));
    }

    public function test_help_page_uses_public_layout_for_guests(): void
    {
        $this->get(route('pages.help'))
            ->assertOk()
            ->assertSee(__('Help Center'))
            ->assertDontSee('<aside', false);              // គ្មាន Sidebar
    }

    public function test_views_use_custom_confirm_dialog_not_native_confirm(): void
    {
        // គ្មាន view ណាប្រើ confirm() របស់ browser ទៀតទេ (ប្រើ data-confirm + partials/confirm-dialog)
        $offenders = collect(\Illuminate\Support\Facades\File::allFiles(resource_path('views')))
            ->filter(fn ($f) => preg_match('/return confirm\(|!confirm\(/', $f->getContents()))
            ->map(fn ($f) => $f->getRelativePathname())
            ->values()->all();

        $this->assertSame([], $offenders);

        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->get(route('settings'))
            ->assertOk()
            ->assertSee('role="alertdialog"', false)
            ->assertSee('data-confirm=', false);
    }

    public function test_privacy_and_terms_render_for_signed_in_users(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        $this->actingAs($user)->get(route('pages.privacy'))->assertOk()->assertSee(__('Privacy Policy'));
        $this->actingAs($user)->get(route('pages.terms'))->assertOk()->assertSee('<aside', false);
    }
}
