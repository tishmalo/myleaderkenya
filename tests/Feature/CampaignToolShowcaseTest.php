<?php

namespace Tests\Feature;

use App\Models\CampaignTool;
use App\Models\CampaignToolPortfolioItem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CampaignToolShowcaseTest extends TestCase
{
    use RefreshDatabase;

    private function showcase(): CampaignTool
    {
        return CampaignTool::where('slug', 'campaign-websites-web-design')->firstOrFail();
    }

    public function test_the_web_design_service_is_a_showcase_listed_first(): void
    {
        CampaignTool::create(['title' => 'Bulk SMS', 'slug' => 'bulk-sms', 'content' => 'SMS', 'status' => 'published', 'sort_order' => 0]);

        $this->assertTrue($this->showcase()->is_showcase);
        $this->assertSame('campaign-websites-web-design', CampaignTool::published()->ordered()->first()->slug);
    }

    public function test_the_showcase_page_leads_with_banners_and_lists_websites_by_section(): void
    {
        $tool = $this->showcase();
        $tool->portfolioItems()->create(['section' => 'Governor campaigns', 'title' => 'Jane for Governor', 'website_url' => 'https://jane.example', 'preview_image' => 'campaign-tools/portfolio/jane.png', 'in_banner' => true, 'is_active' => true]);
        $tool->portfolioItems()->create(['section' => 'Party websites', 'title' => 'Mbele Party', 'website_url' => 'https://www.mbele.example/home', 'is_active' => true]);
        $tool->portfolioItems()->create(['section' => 'Party websites', 'title' => 'Hidden Site', 'website_url' => 'https://hidden.example', 'is_active' => false]);

        $page = $this->get(route('campaign-tools.show', $tool->slug))->assertOk()
            ->assertSee('data-showcase', false)
            ->assertSee('Featured work &middot; Governor campaigns', false)
            ->assertSee('data-sc-section="governor-campaigns"', false)
            ->assertSee('data-sc-section="party-websites"', false)
            ->assertSee('mbele.example')
            ->assertSee('data-sc-viewer', false)
            ->assertSee('Request a website')
            ->assertDontSee('Hidden Site');

        // Only the banner pick with a picture becomes a slide, after the service's own slide.
        $this->assertSame(2, preg_match_all('/data-sc-slide[\s>]/', $page->getContent()));
    }

    public function test_other_tools_keep_the_standard_page(): void
    {
        $tool = CampaignTool::create(['title' => 'Bulk SMS', 'slug' => 'bulk-sms', 'content' => 'SMS', 'status' => 'published']);

        $this->get(route('campaign-tools.show', $tool->slug))->assertOk()
            ->assertDontSee('data-showcase', false)
            ->assertSee('Request Feature');
    }

    public function test_the_admin_adds_updates_and_removes_portfolio_websites(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin', 'role_id' => Role::idFor(Role::SUPERADMIN)]);
        $tool = $this->showcase();

        $this->actingAs($admin)->get(route('campaign-tools.edit', $tool))->assertOk()->assertSee('Portfolio websites');

        $this->actingAs($admin)->post(route('campaign-tools.portfolio.store', $tool), [
            'section' => 'Governor campaigns', 'title' => 'Jane for Governor', 'website_url' => 'not a link',
        ])->assertSessionHasErrors('website_url', null, 'portfolio');

        $this->actingAs($admin)->post(route('campaign-tools.portfolio.store', $tool), [
            'section' => 'Governor campaigns', 'title' => 'Jane for Governor', 'website_url' => 'https://jane.example',
            'preview_image' => UploadedFile::fake()->image('jane.png', 1280, 1900), 'in_banner' => '1', 'is_active' => '1',
        ])->assertRedirect(route('campaign-tools.edit', $tool).'#portfolio');

        $item = CampaignToolPortfolioItem::firstOrFail();
        $this->assertTrue($item->in_banner);
        Storage::disk('public')->assertExists($item->preview_image);
        $oldImage = $item->preview_image;

        $this->actingAs($admin)->put(route('campaign-tools.portfolio.update', [$tool, $item]), [
            'section' => 'MP & MCA campaigns', 'title' => 'Jane for MP', 'website_url' => 'https://jane.example', 'remove_image' => '1',
        ])->assertSessionHasNoErrors();
        $item->refresh();
        $this->assertSame('MP & MCA campaigns', $item->section);
        $this->assertFalse($item->is_active);
        $this->assertNull($item->preview_image);
        Storage::disk('public')->assertMissing($oldImage);

        $this->actingAs($admin)->delete(route('campaign-tools.portfolio.destroy', [$tool, $item]))->assertRedirect();
        $this->assertDatabaseCount('campaign_tool_portfolio_items', 0);
    }

    public function test_portfolio_changes_need_permission_and_the_matching_tool(): void
    {
        $tool = $this->showcase();
        $other = CampaignTool::create(['title' => 'Bulk SMS', 'slug' => 'bulk-sms', 'content' => 'SMS', 'status' => 'published']);
        $item = $tool->portfolioItems()->create(['section' => 'A', 'title' => 'Site', 'website_url' => 'https://a.example', 'is_active' => true]);

        $this->actingAs(User::factory()->create())->post(route('campaign-tools.portfolio.store', $tool), [
            'section' => 'A', 'title' => 'Sneaky', 'website_url' => 'https://b.example',
        ]);
        $this->assertDatabaseMissing('campaign_tool_portfolio_items', ['title' => 'Sneaky']);

        $admin = User::factory()->create(['role' => 'admin', 'role_id' => Role::idFor(Role::SUPERADMIN)]);
        $this->actingAs($admin)->delete(route('campaign-tools.portfolio.destroy', [$other, $item]))->assertNotFound();
    }

    public function test_the_admin_defines_the_sections_websites_are_picked_from(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'role_id' => Role::idFor(Role::SUPERADMIN)]);
        $tool = $this->showcase();

        // The showcase starts with common sections, offered as a list on the website form.
        $this->assertSame(['Presidential campaigns', 'Governor campaigns', 'MP & MCA campaigns', 'Party websites'], $tool->portfolioSections()->pluck('name')->all());
        $this->actingAs($admin)->get(route('campaign-tools.edit', $tool))->assertOk()
            ->assertSee('data-portfolio-sections', false)
            ->assertSee('<option value="Governor campaigns"', false)
            ->assertDontSee('list="portfolio-sections"', false);

        // A website can only go under a defined section.
        $this->actingAs($admin)->post(route('campaign-tools.portfolio.store', $tool), [
            'section' => 'Women aspirants', 'title' => 'Amina', 'website_url' => 'https://amina.example', 'is_active' => '1',
        ])->assertSessionHasErrors('section', null, 'portfolio');

        $this->actingAs($admin)->post(route('campaign-tools.portfolio-sections.store', $tool), ['name' => '  Women aspirants '])
            ->assertRedirect(route('campaign-tools.edit', $tool).'#portfolio-sections');
        $this->actingAs($admin)->post(route('campaign-tools.portfolio-sections.store', $tool), ['name' => 'Women aspirants'])
            ->assertSessionHasErrors('name', null, 'portfolioSections');
        $this->assertSame(1, $tool->portfolioSections()->where('name', 'Women aspirants')->count());

        $this->actingAs($admin)->post(route('campaign-tools.portfolio.store', $tool), [
            'section' => 'Women aspirants', 'title' => 'Amina', 'website_url' => 'https://amina.example', 'is_active' => '1',
        ])->assertSessionHasNoErrors();

        // Renaming moves the websites; a section with websites cannot be removed.
        $section = $tool->portfolioSections()->where('name', 'Women aspirants')->first();
        $this->actingAs($admin)->put(route('campaign-tools.portfolio-sections.update', [$tool, $section]), ['name' => 'Women leaders', 'sort_order' => 0]);
        $this->assertSame('Women leaders', CampaignToolPortfolioItem::where('title', 'Amina')->value('section'));

        $this->actingAs($admin)->delete(route('campaign-tools.portfolio-sections.destroy', [$tool, $section]))->assertSessionHas('error');
        $this->assertModelExists($section);

        $empty = $tool->portfolioSections()->where('name', 'Party websites')->first();
        $this->actingAs($admin)->delete(route('campaign-tools.portfolio-sections.destroy', [$tool, $empty]))->assertSessionHas('success');
        $this->assertModelMissing($empty);

        // Another tool's section is not reachable through this tool, and others cannot change sections.
        $other = CampaignTool::create(['title' => 'Bulk SMS', 'slug' => 'bulk-sms', 'content' => 'SMS', 'status' => 'published']);
        $this->actingAs($admin)->delete(route('campaign-tools.portfolio-sections.destroy', [$other, $section]))->assertNotFound();
        $this->actingAs(User::factory()->create())->post(route('campaign-tools.portfolio-sections.store', $tool), ['name' => 'Sneaky']);
        $this->assertDatabaseMissing('campaign_tool_portfolio_sections', ['name' => 'Sneaky']);
    }

    public function test_the_page_shows_sections_in_the_admin_order(): void
    {
        $tool = $this->showcase();
        $tool->portfolioItems()->create(['section' => 'Governor campaigns', 'title' => 'Jane', 'website_url' => 'https://jane.example', 'is_active' => true, 'sort_order' => 1]);
        $tool->portfolioItems()->create(['section' => 'Party websites', 'title' => 'Mbele', 'website_url' => 'https://mbele.example', 'is_active' => true, 'sort_order' => 2]);
        $tool->portfolioSections()->where('name', 'Party websites')->update(['sort_order' => 0]);

        $html = $this->get(route('campaign-tools.show', $tool->slug))->assertOk()->getContent();
        $this->assertLessThan(strpos($html, 'data-sc-section="governor-campaigns"'), strpos($html, 'data-sc-section="party-websites"'));
    }
}
