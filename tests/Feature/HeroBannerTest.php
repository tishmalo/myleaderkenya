<?php

namespace Tests\Feature;

use App\Models\HeroBanner;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HeroBannerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'role_id' => Role::idFor(Role::SUPERADMIN)]);
    }

    public function test_the_home_page_keeps_its_built_in_pictures_until_a_banner_is_added(): void
    {
        $this->get(route('landing'))->assertOk()
            ->assertSee(asset('images/ml1.jpg'), false)
            ->assertSee(asset('images/ml5.jpg'), false)
            ->assertSee('<section class="hero">', false);
    }

    public function test_the_admin_uploads_orders_hides_and_removes_banner_pictures(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('hero-banners.index'))->assertOk()
            ->assertSee('data-hero-defaults', false)
            ->assertSee('data-add-hero-banner', false);

        // Too small for a full-width banner.
        $this->actingAs($admin)->post(route('hero-banners.store'), ['image' => UploadedFile::fake()->image('tiny.jpg', 400, 300)])
            ->assertSessionHasErrors('image');

        $this->actingAs($admin)->post(route('hero-banners.store'), [
            'image' => UploadedFile::fake()->image('rally.jpg', 1920, 1080), 'alt_text' => 'Supporters at a rally in Kisumu',
        ])->assertRedirect(route('hero-banners.index'));
        $this->actingAs($admin)->post(route('hero-banners.store'), ['image' => UploadedFile::fake()->image('queue.jpg', 1920, 1080)]);

        [$rally, $queue] = HeroBanner::query()->ordered()->get()->all();
        Storage::disk('public')->assertExists($rally->image_path);

        // Uploaded pictures replace the built-in ones, in order.
        $home = $this->get(route('landing'))->assertOk()
            ->assertSee($rally->imageUrl(), false)
            ->assertSee('aria-label="Supporters at a rally in Kisumu"', false)
            ->assertDontSee(asset('images/ml1.jpg'), false)
            ->getContent();
        $this->assertLessThan(strpos($home, $queue->imageUrl()), strpos($home, $rally->imageUrl()));

        // Reorder and hide one.
        $this->actingAs($admin)->put(route('hero-banners.update'), ['banners' => [
            $rally->id => ['alt_text' => 'Rally', 'is_active' => '0', 'sort_order' => 5],
            $queue->id => ['alt_text' => '', 'is_active' => '1', 'sort_order' => 1],
        ]])->assertRedirect(route('hero-banners.index'));
        $this->get(route('landing'))->assertSee($queue->imageUrl(), false)->assertDontSee($rally->imageUrl(), false);

        // Removing every shown picture brings the built-in ones back, and deletes the file.
        $this->actingAs($admin)->delete(route('hero-banners.destroy', $queue))->assertRedirect(route('hero-banners.index'));
        Storage::disk('public')->assertMissing($queue->image_path);
        $this->get(route('landing'))->assertSee(asset('images/ml1.jpg'), false);
    }

    public function test_only_admins_with_frontend_permission_manage_banners(): void
    {
        Storage::fake('public');
        $member = User::factory()->create();

        $this->actingAs($member)->get(route('hero-banners.index'))->assertRedirect();
        $this->actingAs($member)->post(route('hero-banners.store'), ['image' => UploadedFile::fake()->image('x.jpg', 1920, 1080)]);
        $this->assertDatabaseCount('hero_banners', 0);
    }
}
