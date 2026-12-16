<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\PoliticalParty;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use App\Models\Video;
use App\Support\VideoSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Admins add uploaded or linked videos tagged with aspirants and parties;
 * the public library lists published ones as a timeline with readable
 * aspirant, party and period pages.
 */
class VideoLibraryTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'role_id' => Role::idFor(Role::SUPERADMIN),
        ]);
    }

    private function aspirant(string $name = 'Amina Wekesa'): Candidate
    {
        return Candidate::create([
            'name' => $name,
            'position_id' => Position::firstOrCreate(['name' => 'Governor'], ['description' => 'Governor'])->id,
            'country' => 'Kenya',
            'approval_status' => 'approved',
        ]);
    }

    private function party(string $name = 'Umoja Party'): PoliticalParty
    {
        return PoliticalParty::create(['name' => $name, 'abbreviation' => 'UP', 'content' => 'A party.', 'status' => 'published']);
    }

    private function video(string $title, string $date, array $attributes = []): Video
    {
        return Video::create(array_merge([
            'title' => $title,
            'slug' => \Illuminate\Support\Str::slug($title),
            'source_type' => Video::SOURCE_LINK,
            'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'provider' => VideoSource::YOUTUBE,
            'embed_id' => 'dQw4w9WgXcQ',
            'recorded_on' => $date,
            'status' => Video::STATUS_PUBLISHED,
            'published_at' => now(),
        ], $attributes));
    }

    public function test_links_are_read_into_a_provider_and_embed(): void
    {
        $this->assertSame(['provider' => 'youtube', 'embed_id' => 'dQw4w9WgXcQ'], VideoSource::parse('https://youtu.be/dQw4w9WgXcQ'));
        $this->assertSame(['provider' => 'youtube', 'embed_id' => 'abcDEF12345'], VideoSource::parse('https://www.youtube.com/shorts/abcDEF12345'));
        $this->assertSame(['provider' => 'vimeo', 'embed_id' => '76979871'], VideoSource::parse('https://vimeo.com/76979871'));
        $this->assertSame(['provider' => 'tiktok', 'embed_id' => '7234567890123456789'], VideoSource::parse('https://www.tiktok.com/@kenya/video/7234567890123456789'));
        $this->assertSame('facebook', VideoSource::parse('https://www.facebook.com/page/videos/123456/')['provider']);
        $this->assertSame('file', VideoSource::parse('https://cdn.example.com/rally.mp4')['provider']);
        $this->assertSame('other', VideoSource::parse('https://example.com/watch')['provider']);
    }

    public function test_an_admin_adds_a_linked_video_tagged_with_aspirants_and_parties(): void
    {
        $aspirant = $this->aspirant();
        $party = $this->party();

        $this->actingAs($this->admin())
            ->post(route('videos.store'), [
                'title' => 'Nakuru Rally',
                'source_type' => 'link',
                'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'recorded_on' => '2026-11-03',
                'status' => 'published',
                'candidates' => [$aspirant->id],
                'political_parties' => [$party->id],
            ])
            ->assertRedirect(route('videos.index'));

        $video = Video::query()->sole();
        $this->assertSame('nakuru-rally', $video->slug);
        $this->assertSame('youtube', $video->provider);
        $this->assertNotNull($video->published_at);
        $this->assertTrue($video->candidates->contains($aspirant));
        $this->assertTrue($video->politicalParties->contains($party));
    }

    public function test_an_admin_uploads_a_video_file_and_replacing_it_removes_the_old_file(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('videos.store'), [
            'title' => '2027',
            'source_type' => 'upload',
            'video_file' => UploadedFile::fake()->create('clip.mp4', 300, 'video/mp4'),
            'recorded_on' => '2026-10-10',
            'status' => 'draft',
        ])->assertRedirect(route('videos.index'));

        $video = Video::query()->sole();
        // A numeric title never takes the /videos/{year} path.
        $this->assertSame('2027-video', $video->slug);
        Storage::disk('public')->assertExists($video->file_path);
        $oldPath = $video->file_path;

        $this->actingAs($admin)->put(route('videos.update', $video), [
            'title' => 'Updated clip',
            'source_type' => 'link',
            'url' => 'https://vimeo.com/76979871',
            'recorded_on' => '2026-10-10',
            'status' => 'published',
        ])->assertRedirect(route('videos.index'));

        Storage::disk('public')->assertMissing($oldPath);
        $this->assertSame('vimeo', $video->fresh()->provider);
    }

    public function test_an_upload_needs_a_file_and_a_link_needs_a_url(): void
    {
        $this->actingAs($this->admin())
            ->post(route('videos.store'), ['title' => 'No file', 'source_type' => 'upload', 'recorded_on' => '2026-10-10', 'status' => 'draft'])
            ->assertSessionHasErrors('video_file');

        $this->actingAs($this->admin())
            ->post(route('videos.store'), ['title' => 'No link', 'source_type' => 'link', 'recorded_on' => '2026-10-10', 'status' => 'draft'])
            ->assertSessionHasErrors('url');
    }

    public function test_the_admin_pages_render(): void
    {
        $admin = $this->admin();
        $video = $this->video('Kisumu Forum', '2026-08-08');
        $video->candidates()->attach($this->aspirant());

        $this->actingAs($admin)->get(route('videos.index'))->assertOk()->assertSee('Kisumu Forum')->assertSee('Amina Wekesa');
        $this->actingAs($admin)->get(route('videos.create'))->assertOk()->assertSee('Video source');
        $this->actingAs($admin)->get(route('videos.edit', $video))->assertOk()->assertSee('Kisumu Forum');
    }

    public function test_members_cannot_manage_videos(): void
    {
        $member = User::factory()->create(['role' => 'user']);

        // The admin area turns non-staff away before the permission check.
        $this->actingAs($member)->get(route('videos.index'))->assertRedirect();
        $this->actingAs($member)->post(route('videos.store'), [])->assertRedirect();
        $this->assertDatabaseCount('videos', 0);
    }

    public function test_the_timeline_lists_published_videos_by_month(): void
    {
        $this->video('November Town Hall', '2026-11-20');
        $this->video('October Launch', '2026-10-02');
        $this->video('Unreleased Cut', '2026-11-25', ['status' => Video::STATUS_DRAFT]);

        $this->get(route('videos.public'))
            ->assertOk()
            ->assertSeeInOrder(['November 2026', 'November Town Hall', 'October 2026', 'October Launch'])
            ->assertDontSee('Unreleased Cut')
            ->assertSee('<title>Campaign Videos | My Leader Kenya</title>', false);
    }

    public function test_aspirant_party_and_period_pages_filter_the_timeline(): void
    {
        $aspirant = $this->aspirant();
        $party = $this->party();
        $this->video('Aspirant Interview', '2026-11-20')->candidates()->attach($aspirant);
        $this->video('Party Briefing', '2025-06-02')->politicalParties()->attach($party);

        $this->get(route('videos.public.aspirant', $aspirant->slug))
            ->assertOk()->assertSee('Aspirant Interview')->assertDontSee('Party Briefing')
            ->assertSee('Amina Wekesa Videos');

        $this->get(route('videos.public.party', $party->slug))
            ->assertOk()->assertSee('Party Briefing')->assertDontSee('Aspirant Interview');

        $this->get('/videos/2025')->assertOk()->assertSee('Party Briefing')->assertDontSee('Aspirant Interview');
        $this->get('/videos/2026/11')->assertOk()->assertSee('Videos from November 2026')->assertSee('Aspirant Interview');
    }

    public function test_the_filter_form_redirects_to_the_readable_path(): void
    {
        $aspirant = $this->aspirant();

        $this->get('/videos?aspirant='.$aspirant->slug)->assertStatus(301)->assertRedirect(route('videos.public.aspirant', $aspirant->slug));
        $this->get('/videos?year=2026&month=3')->assertStatus(301)->assertRedirect(url('/videos/2026/03'));
        $this->get('/videos?search=rally')->assertOk();
    }

    public function test_a_video_page_plays_the_video_and_counts_the_view(): void
    {
        $video = $this->video('Mombasa Debate', '2026-09-01');

        $this->get(route('videos.public.show', $video))
            ->assertOk()
            ->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
            ->assertSee('"@type": "VideoObject"', false)
            ->assertSee('<title>Mombasa Debate | My Leader Kenya</title>', false);

        $this->assertSame(1, $video->fresh()->views);
    }

    public function test_a_draft_is_hidden_from_the_public_but_previewable_by_staff(): void
    {
        $video = $this->video('Secret Draft', '2026-09-01', ['status' => Video::STATUS_DRAFT]);

        $this->get(route('videos.public.show', $video))->assertNotFound();
        $this->actingAs($this->admin())->get(route('videos.public.show', $video))->assertOk()->assertSee('Draft preview');
    }

    public function test_related_videos_in_a_month_share_one_thread(): void
    {
        $amina = $this->aspirant();
        $other = $this->aspirant('Brian Otieno');
        $party = $this->party();

        // Same day.
        $this->video('Rally morning', '2026-12-15');
        $this->video('Rally evening', '2026-12-15');
        // Different days, same aspirant.
        $this->video('Amina in Kisumu', '2026-12-03')->candidates()->attach($amina->id);
        $this->video('Amina in Nakuru', '2026-12-09')->candidates()->attach($amina->id);
        // Different days and aspirants, same party.
        $this->video('Party launch', '2026-12-01')->politicalParties()->attach($party->id);
        $this->video('Party caucus', '2026-12-05')->politicalParties()->attach($party->id);
        // Nothing in common with anything.
        $this->video('Brian alone', '2026-12-11')->candidates()->attach($other->id);

        $response = $this->get(route('videos.public'))->assertOk();
        $threads = $response->viewData('threads')['2026-12'];

        $titles = $threads->map(fn ($thread) => $thread['videos']->pluck('title')->sort()->values()->all())->sortBy(fn ($titles) => $titles[0])->values()->all();
        $this->assertSame([
            ['Amina in Kisumu', 'Amina in Nakuru'],
            ['Brian alone'],
            ['Party caucus', 'Party launch'],
            ['Rally evening', 'Rally morning'],
        ], $titles);

        $aminaThread = $threads->first(fn ($thread) => $thread['videos']->contains('title', 'Amina in Kisumu'));
        $this->assertNull($aminaThread['day']);
        $this->assertSame(['Amina Wekesa'], $aminaThread['aspirants']->pluck('name')->all());

        $sameDay = $threads->first(fn ($thread) => $thread['videos']->contains('title', 'Rally morning'));
        $this->assertSame('2026-12-15', $sameDay['day']->toDateString());

        $response->assertSee('data-video-thread', false);
        $this->assertSame(4, substr_count($response->getContent(), 'data-video-thread'));
    }
}
