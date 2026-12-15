<?php

namespace Tests\Feature;

use App\Jobs\ImportCandidates;
use App\Models\AspirantContribution;
use App\Models\Candidate;
use App\Models\CandidateMerge;
use App\Models\CandidateTransferRun;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use App\Services\Admin\CandidateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Same-name aspirants: flagged on import, listed on the Duplicates page and
 * the Candidates filter, then merged, deleted or marked as different people.
 */
class CandidateDuplicateTest extends TestCase
{
    use RefreshDatabase;

    private ?User $admin = null;

    private function admin(): User
    {
        return $this->admin ??= User::factory()->create([
            'role' => 'admin',
            'role_id' => Role::idFor(Role::SUPERADMIN),
        ]);
    }

    private function candidate(string $name, array $attributes = []): Candidate
    {
        return Candidate::create(array_merge([
            'name' => $name,
            'position_id' => Position::firstOrCreate(['name' => 'Governor'], ['description' => 'Governor'])->id,
            'country' => 'Kenya',
            'county' => 'Nairobi',
            'approval_status' => 'approved',
        ], $attributes));
    }

    private function paidContribution(Candidate $candidate, float $amount): AspirantContribution
    {
        return AspirantContribution::forceCreate([
            'candidate_id' => $candidate->id, 'reference' => 'REF'.uniqid(), 'tracking_token' => uniqid('t', true),
            'contributor_name' => 'Supporter', 'amount' => $amount, 'net_amount' => $amount, 'fees_total' => 0,
            'status' => 'paid', 'paid_at' => now(), 'channel' => 'mpesa', 'contributor_phone' => '254712345678',
        ]);
    }

    public function test_names_match_ignoring_case_spacing_and_punctuation(): void
    {
        $this->assertSame('john kamau', Candidate::nameKey('  John   KAMAU. '));
        $this->assertSame('mary jane wanjiru', Candidate::nameKey('Mary-Jane Wanjiru'));
        $this->assertSame(Candidate::nameKey('Zoë Achieng'), Candidate::nameKey('zoe achieng'));

        $candidate = $this->candidate('Peter  Otieno');
        $this->assertSame('peter otieno', $candidate->name_key);
        $candidate->update(['name' => 'Peter Otieno Junior']);
        $this->assertSame('peter otieno junior', $candidate->fresh()->name_key);
    }

    public function test_an_import_counts_names_already_on_file_and_repeated_in_the_file(): void
    {
        Storage::fake('local');
        $this->candidate('John Kamau');
        Position::firstOrCreate(['name' => 'Governor'], ['description' => 'Governor']);

        $path = 'imports/aspirants.csv';
        Storage::disk('local')->put($path, "name,position,county\njohn kamau,Governor,Nairobi\nGrace Achieng,Governor,Kisumu\ngrace  achieng,Governor,Kisumu\nNew Person,Governor,Nakuru\n");
        $run = CandidateTransferRun::create(['type' => 'import', 'status' => 'pending', 'source_path' => $path]);

        (new ImportCandidates($run->id))->handle(app(CandidateService::class));

        $run->refresh();
        $this->assertSame(4, $run->imported_count);
        $this->assertSame(2, $run->duplicate_count, 'john kamau matches an existing aspirant; the second Grace Achieng matches the first');

        $this->actingAs($this->admin())->get(route('candidates.index'))->assertOk()
            ->assertSee('2 duplicate names', false)
            ->assertSee(route('candidate-duplicates.index', ['source' => 'imported']), false);

        $this->actingAs($this->admin())->getJson(route('candidates.transfer.status', $run))
            ->assertJson(['duplicate_count' => 2]);
    }

    public function test_the_duplicates_page_groups_same_names_and_filters_them(): void
    {
        $this->candidate('John Kamau', ['county' => 'Nairobi']);
        $this->candidate('JOHN KAMAU', ['county' => 'Kiambu']);
        $this->candidate('Grace Achieng', ['county' => 'Kisumu']);
        $this->candidate('grace achieng.', ['county' => 'Kisumu', 'is_imported' => true, 'import_status' => 'pending', 'approval_status' => 'pending']);
        $this->candidate('Only Once');
        // A discarded import is not a live aspirant and never makes a duplicate.
        $this->candidate('Only Once', ['is_imported' => true, 'import_status' => 'discarded']);

        $admin = $this->admin();
        $page = $this->actingAs($admin)->get(route('candidate-duplicates.index'))->assertOk()
            ->assertSee('2 names to review')
            ->assertSee('data-duplicate-group="john kamau"', false)
            ->assertSee('data-duplicate-group="grace achieng"', false)
            ->assertDontSee('data-duplicate-group="only once"', false);
        $this->assertSame(4, substr_count($page->getContent(), 'data-duplicate-row='));

        $this->actingAs($admin)->get(route('candidate-duplicates.index', ['search' => 'grace']))->assertOk()
            ->assertSee('data-duplicate-group="grace achieng"', false)
            ->assertDontSee('data-duplicate-group="john kamau"', false);
        $this->actingAs($admin)->get(route('candidate-duplicates.index', ['county' => 'kiambu']))->assertOk()
            ->assertSee('data-duplicate-group="john kamau"', false)
            ->assertDontSee('data-duplicate-group="grace achieng"', false);
        $this->actingAs($admin)->get(route('candidate-duplicates.index', ['source' => 'imported']))->assertOk()
            ->assertSee('data-duplicate-group="grace achieng"', false)
            ->assertDontSee('data-duplicate-group="john kamau"', false);

        // The Candidates list: a filter for duplicates and a badge on each copy.
        $list = $this->actingAs($admin)->get(route('candidates.index', ['duplicates' => 'only']))->assertOk()
            ->assertSee('Duplicate names only (2 names)')
            ->assertDontSee('Only Once');
        $this->assertSame(4, substr_count($list->getContent(), 'data-duplicate-badge'));

        $this->actingAs($admin)->get('/dashboard')->assertSee(route('candidate-duplicates.index'), false);
    }

    public function test_merging_moves_everything_to_the_kept_profile_and_redirects_old_links(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $keep = $this->candidate('John Kamau', ['phone' => null, 'about' => null]);
        $copy = $this->candidate('john kamau', [
            'phone' => '0712345678', 'about' => 'Former teacher.', 'user_id' => $owner->id, 'claimed_at' => now(),
            'is_imported' => true, 'import_status' => 'pending',
        ]);
        $keep->forceFill(['views' => 10])->save();
        $copy->forceFill(['views' => 5])->save();
        $copySlug = $copy->slug;
        $this->paidContribution($keep, 100);
        $this->paidContribution($copy, 250);
        // The same user related to both: a unique pair, so the kept row stays.
        $owner->relatedCandidates()->attach($keep->id, ['relationship' => 'aspirant']);
        $owner->relatedCandidates()->attach($copy->id, ['relationship' => 'aspirant']);
        $other = $this->candidate('Someone Else');
        $other->update(['linked_candidate_id' => $copy->id]);

        $this->actingAs($this->admin())
            ->from(route('candidate-duplicates.index'))
            ->post(route('candidate-duplicates.merge'), ['keep_id' => $keep->id, 'merge_ids' => [$copy->id]])
            ->assertRedirect(route('candidate-duplicates.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($copy);
        $keep->refresh();
        $this->assertSame('0712345678', $keep->phone);
        $this->assertSame('Former teacher.', $keep->about);
        $this->assertSame($owner->id, $keep->user_id, 'the claimed account comes with the merge');
        $this->assertSame(15, (int) $keep->views);
        $this->assertSame(2, AspirantContribution::where('candidate_id', $keep->id)->count());
        $this->assertSame(1, DB::table('candidate_user_relationships')->where('candidate_id', $keep->id)->count());
        $this->assertSame($keep->id, $other->fresh()->linked_candidate_id);

        $merge = CandidateMerge::sole();
        $this->assertSame($copySlug, $merge->merged_slug);
        $this->assertSame(1, $merge->moved['aspirant_contributions']);

        // The copy's old public link opens the kept profile.
        $this->get('/aspirants/'.$copySlug)->assertRedirect(route('aspirants.show', $keep));

        $this->actingAs($this->admin())->get(route('candidate-duplicates.index'))->assertSee('0 names to review');
    }

    public function test_a_merge_is_refused_across_different_names_or_two_claimed_accounts(): void
    {
        $keep = $this->candidate('John Kamau', ['user_id' => User::factory()->create()->id]);
        $claimedCopy = $this->candidate('John Kamau', ['user_id' => User::factory()->create()->id]);
        $stranger = $this->candidate('Peter Otieno');

        $this->actingAs($this->admin())->post(route('candidate-duplicates.merge'), ['keep_id' => $keep->id, 'merge_ids' => [$stranger->id]])
            ->assertSessionHasErrors('merge_ids');
        $this->actingAs($this->admin())->post(route('candidate-duplicates.merge'), ['keep_id' => $keep->id, 'merge_ids' => [$claimedCopy->id]])
            ->assertSessionHasErrors('merge_ids');

        $this->assertModelExists($stranger);
        $this->assertModelExists($claimedCopy);
        $this->assertSame(0, CandidateMerge::count());
    }

    public function test_one_copy_can_be_deleted_and_a_group_marked_as_different_people(): void
    {
        $a = $this->candidate('Mary Wanjiru', ['county' => 'Nyeri']);
        $b = $this->candidate('Mary Wanjiru', ['county' => 'Nyeri']);
        $c = $this->candidate('Mary Wanjiru', ['county' => 'Mombasa']);
        $admin = $this->admin();

        $this->actingAs($admin)->delete(route('candidate-duplicates.destroy', $b))->assertRedirect()->assertSessionHas('success');
        $this->assertModelMissing($b);
        $this->assertModelExists($a);

        $this->actingAs($admin)->post(route('candidate-duplicates.dismiss', $a))->assertRedirect();
        $this->actingAs($admin)->get(route('candidate-duplicates.index'))->assertSee('data-no-duplicates', false);
        $this->actingAs($admin)->get(route('candidate-duplicates.index', ['show_reviewed' => 1]))
            ->assertSee('data-duplicate-group="mary wanjiru"', false)
            ->assertSee('Marked different');

        // Another Mary Wanjiru arriving brings the group back for review.
        $this->candidate('Mary Wanjiru', ['county' => 'Kisumu']);
        $this->actingAs($admin)->get(route('candidate-duplicates.index'))
            ->assertSee('data-duplicate-group="mary wanjiru"', false);
        $this->assertModelExists($c);
    }

    public function test_only_admins_with_the_permissions_reach_the_duplicates_page(): void
    {
        $a = $this->candidate('John Kamau');
        $b = $this->candidate('John Kamau');

        $this->get(route('candidate-duplicates.index'))->assertRedirect();
        $plain = User::factory()->create();
        $this->actingAs($plain)->get(route('candidate-duplicates.index'))->assertRedirect();
        $this->actingAs($plain)->post(route('candidate-duplicates.merge'), ['keep_id' => $a->id, 'merge_ids' => [$b->id]])->assertRedirect();
        $this->actingAs($plain)->delete(route('candidate-duplicates.destroy', $b))->assertRedirect();

        $this->assertModelExists($a);
        $this->assertModelExists($b);
        $this->assertSame(0, CandidateMerge::count());
    }
}
