<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SystemSocial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The site's own social accounts: managed under Public Content > System
 * Socials and shown on the home page.
 */
class SystemSocialTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'role_id' => Role::idFor(Role::SUPERADMIN)]);
    }

    public function test_the_usual_platforms_are_ready_but_nothing_shows_until_a_link_is_added(): void
    {
        $this->assertSame(
            ['facebook', 'x', 'linkedin', 'instagram', 'tiktok', 'youtube', 'whatsapp_channel', 'palscity'],
            SystemSocial::query()->ordered()->pluck('platform')->all()
        );

        $this->get(route('landing'))->assertOk()->assertDontSee('id="site-socials"', false);
    }

    public function test_palscity_is_ready_with_its_site_and_shows_once_switched_on(): void
    {
        $palscity = SystemSocial::where('platform', 'palscity')->firstOrFail();
        $this->assertSame('Palscity', $palscity->label);
        $this->assertSame('https://palscity.com', $palscity->url);
        $this->assertFalse($palscity->is_active);
        $this->assertSame(1, SystemSocial::where('platform', 'palscity')->count(), 'added once, not twice');

        $this->actingAs($this->admin())->put(route('system-socials.update'), ['socials' => [
            $palscity->id => ['label' => 'Palscity', 'url' => 'https://palscity.com', 'is_active' => '1', 'sort_order' => 8],
        ]])->assertRedirect();

        auth()->logout();
        $this->get(route('landing'))->assertOk()
            ->assertSee('data-site-social="palscity"', false)
            ->assertSee('href="https://palscity.com"', false)
            ->assertSee('fas fa-globe', false);
    }

    public function test_an_admin_sets_links_and_the_home_page_shows_the_switched_on_ones_in_order(): void
    {
        $admin = $this->admin();
        $facebook = SystemSocial::where('platform', 'facebook')->firstOrFail();
        $youtube = SystemSocial::where('platform', 'youtube')->firstOrFail();
        $tiktok = SystemSocial::where('platform', 'tiktok')->firstOrFail();

        $this->actingAs($admin)->get(route('system-socials.index'))
            ->assertOk()
            ->assertSee('System Socials')
            ->assertSee('WhatsApp Channel');

        // Fill the home page once so the cached list must be refreshed by the save.
        $this->get(route('landing'))->assertOk();

        $rows = SystemSocial::all()->mapWithKeys(fn ($s) => [$s->id => [
            'label' => $s->label, 'url' => '', 'is_active' => '0', 'sort_order' => $s->sort_order,
        ]])->all();
        $rows[$facebook->id] = ['label' => 'Facebook', 'url' => 'https://facebook.com/myleaderkenya', 'is_active' => '1', 'sort_order' => 5];
        $rows[$youtube->id] = ['label' => 'YouTube', 'url' => 'https://youtube.com/@myleaderkenya', 'is_active' => '1', 'sort_order' => 1];
        // Ticked but no link: stays hidden.
        $rows[$tiktok->id] = ['label' => 'TikTok', 'url' => '', 'is_active' => '1', 'sort_order' => 2];

        $this->actingAs($admin)->put(route('system-socials.update'), ['socials' => $rows])
            ->assertRedirect(route('system-socials.index'))
            ->assertSessionHas('success');

        $this->assertFalse($tiktok->fresh()->is_active);

        auth()->logout();
        $home = $this->get(route('landing'))->assertOk();
        $home->assertSee('id="site-socials"', false)
            ->assertSee('https://facebook.com/myleaderkenya', false)
            ->assertSee('fab fa-youtube', false)
            ->assertDontSee('data-site-social="tiktok"', false)
            ->assertSeeInOrder(['data-site-social="youtube"', 'data-site-social="facebook"'], false);
    }

    public function test_an_admin_adds_another_page_and_removes_one(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('system-socials.store'), ['platform' => 'custom', 'label' => '', 'url' => 'https://example.com'])
            ->assertSessionHasErrors('label');

        $this->actingAs($admin)->post(route('system-socials.store'), ['platform' => 'custom', 'label' => 'Our blog', 'url' => 'https://blog.example.com'])
            ->assertRedirect(route('system-socials.index'));
        $blog = SystemSocial::where('label', 'Our blog')->firstOrFail();
        $this->assertTrue($blog->is_active);

        auth()->logout();
        $this->get(route('landing'))->assertOk()->assertSee('Our blog')->assertSee('fas fa-link', false);

        $this->actingAs($admin)->delete(route('system-socials.destroy', $blog))->assertRedirect();
        $this->assertModelMissing($blog);
        auth()->logout();
        $this->get(route('landing'))->assertOk()->assertDontSee('data-site-social="custom"', false);
    }

    public function test_links_must_be_web_addresses(): void
    {
        $admin = $this->admin();
        $facebook = SystemSocial::where('platform', 'facebook')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('system-socials.update'), ['socials' => [$facebook->id => ['label' => 'Facebook', 'url' => 'javascript:alert(1)', 'is_active' => '1']]])
            ->assertSessionHasErrors('socials.'.$facebook->id.'.url');

        $this->actingAs($admin)->post(route('system-socials.store'), ['platform' => 'x', 'url' => 'not a link'])
            ->assertSessionHasErrors('url');
    }

    public function test_only_staff_with_frontend_rights_manage_socials(): void
    {
        $user = User::factory()->create(['role' => 'user', 'role_id' => Role::idFor(Role::USER)]);

        $this->actingAs($user)->get(route('system-socials.index'))->assertStatus(302);
        $this->actingAs($user)->post(route('system-socials.store'), ['platform' => 'x', 'url' => 'https://x.com/a'])->assertStatus(302);
        $this->assertSame(0, SystemSocial::where('platform', 'x')->whereNotNull('url')->count());
    }
}
