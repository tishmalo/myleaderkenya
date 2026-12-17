<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\CandidateDistinctPair;
use App\Models\CandidateDuplicateScanGroup;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use App\Services\Admin\CandidateDuplicateScanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "Scan database" on the Duplicates page: finds the same aspirant entered
 * more than once under a different spelling or with the same contacts.
 */
class CandidateDuplicateScanTest extends TestCase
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

    /** @return array<int, array<int, string>> each group's sorted member names */
    private function groupNames(): array
    {
        return CandidateDuplicateScanGroup::query()->with('candidates')->orderBy('id')->get()
            ->map(fn ($g) => $g->candidates->pluck('name')->sort()->values()->all())
            ->sortBy(fn ($names) => $names[0])->values()->all();
    }

    public function test_names_and_phones_are_compared_in_one_form(): void
    {
        $this->assertSame(['john', 'kamau'], CandidateDuplicateScanService::nameTokens('Hon. Dr. JOHN Kamau'));
        $this->assertSame(['john', 'kamau'], CandidateDuplicateScanService::nameTokens('John K. Kamau'));
        $this->assertSame('254712345678', CandidateDuplicateScanService::normalisePhone('0712 345 678'));
        $this->assertSame('254712345678', CandidateDuplicateScanService::normalisePhone('+254-712-345678'));
        $this->assertSame('254712345678', CandidateDuplicateScanService::normalisePhone('712345678'));
        $this->assertNull(CandidateDuplicateScanService::normalisePhone('0700000000'));
        $this->assertNull(CandidateDuplicateScanService::normalisePhone('12345'));
    }

    public function test_the_scan_finds_reordered_similar_shorter_and_shared_contact_duplicates(): void
    {
        $mca = Position::firstOrCreate(['name' => 'MCA'], ['description' => 'MCA']);

        $this->candidate('John Kamau');
        $this->candidate('Hon. Kamau John');                        // other order + title
        $this->candidate('Wanjiru Mwangi');
        $this->candidate('Wanjiro Mwangi');                         // one letter off, same seat
        $this->candidate('Wanjiro Mwangi', ['county' => 'Kisumu']); // same spelling slip, other county: exact name, Same name tab's job
        $this->candidate('Peter Otieno', ['position_id' => $mca->id, 'county' => 'Kisumu']);
        $this->candidate('Peter Ochieng Otieno', ['position_id' => $mca->id, 'county' => 'Kisumu']);
        $this->candidate('Amina Hassan', ['phone' => '0722111222']);
        $this->candidate('A. Hassan Ali', ['phone_1' => '+254 722 111222']);  // different name, same phone
        $this->candidate('Grace Akinyi', ['email' => 'grace@example.com']);
        $this->candidate('Gracie Atieno', ['email_2' => 'GRACE@example.com']);
        // Not duplicates: same first name only, an unrelated aspirant, and numbered entries.
        $this->candidate('John Mbugua');
        $this->candidate('Faith Chebet');
        $this->candidate('Ward Rep 1');
        $this->candidate('Ward Rep 2');

        $scan = app(CandidateDuplicateScanService::class)->scan($this->admin());

        $this->assertSame(15, $scan->checked_count);
        $this->assertSame([
            ['A. Hassan Ali', 'Amina Hassan'],
            ['Grace Akinyi', 'Gracie Atieno'],
            ['Hon. Kamau John', 'John Kamau'],
            ['Peter Ochieng Otieno', 'Peter Otieno'],
            ['Wanjiro Mwangi', 'Wanjiru Mwangi'],
        ], $this->groupNames());

        $reasons = CandidateDuplicateScanGroup::query()->with('candidates')->get()
            ->mapWithKeys(fn ($g) => [$g->candidates->pluck('name')->sort()->first() => $g->reasons]);
        $this->assertSame(['phone'], $reasons['A. Hassan Ali']);
        $this->assertSame(['email'], $reasons['Grace Akinyi']);
        $this->assertSame(['reordered'], $reasons['Hon. Kamau John']);
        $this->assertSame(['subset'], $reasons['Peter Ochieng Otieno']);
        $this->assertSame(['similar'], $reasons['Wanjiro Mwangi']);
    }

    public function test_the_scan_catches_order_spacing_shorter_and_spelling_differences(): void
    {
        $mp = Position::firstOrCreate(['name' => 'Member Of Parliament'], ['description' => 'MP']);

        // 1. Other order (matched whatever the details say).
        $this->candidate('Geoffrey Makokha Odanga', ['county' => 'Busia']);
        $this->candidate('Geoffrey Odanga Makokha', ['county' => 'Kakamega']);
        // 2. Different spacing.
        $this->candidate('Abdirahman Hussein Weytan Mohamed', ['county' => 'Wajir']);
        $this->candidate('Abdirahman Husseinweytan Mohamed', ['county' => '']);
        // 3. Shorter version, one record with no county.
        $this->candidate('Evanson Nthiga', ['county' => 'Embu']);
        $this->candidate('Evanson Nthiga Muthuri', ['county' => '']);
        // 4. Spelling, one record with no county.
        $this->candidate('Sospeter Ojaamong', ['county' => 'Busia']);
        $this->candidate('Sospeter Ojamong', ['county' => '']);

        // Not the same people: their details disagree.
        $this->candidate('Mercy Atieno', ['county' => 'Siaya']);
        $this->candidate('Mercy Atieno Okoth', ['county' => 'Kisumu']);           // shorter, other county
        $this->candidate('Daniel Kiprotich', ['county' => 'Nandi']);
        $this->candidate('Daniel Kiprotic', ['county' => 'Nandi', 'position_id' => $mp->id]); // spelling, other seat

        $scan = app(CandidateDuplicateScanService::class)->scan();

        $this->assertSame([
            ['Abdirahman Hussein Weytan Mohamed', 'Abdirahman Husseinweytan Mohamed'],
            ['Evanson Nthiga', 'Evanson Nthiga Muthuri'],
            ['Geoffrey Makokha Odanga', 'Geoffrey Odanga Makokha'],
            ['Sospeter Ojaamong', 'Sospeter Ojamong'],
        ], $this->groupNames());

        $reasons = CandidateDuplicateScanGroup::query()->with('candidates')->get()
            ->mapWithKeys(fn ($g) => [$g->candidates->pluck('name')->sort()->first() => $g->reasons]);
        $this->assertSame(['reordered'], $reasons['Geoffrey Makokha Odanga']);
        $this->assertSame(['spacing'], $reasons['Abdirahman Hussein Weytan Mohamed']);
        $this->assertSame(['subset'], $reasons['Evanson Nthiga']);
        $this->assertSame(['similar'], $reasons['Sospeter Ojaamong']);
        $this->assertSame(4, $scan->group_count);
    }

    public function test_a_phone_on_many_aspirants_is_treated_as_a_placeholder(): void
    {
        foreach (['Alpha One', 'Bravo Two', 'Charlie Three', 'Delta Four', 'Echo Five', 'Foxtrot Six', 'Golf Seven'] as $name) {
            $this->candidate($name, ['phone' => '0711223344']);
        }

        $scan = app(CandidateDuplicateScanService::class)->scan();

        $this->assertSame(0, $scan->group_count);
        $this->assertStringContainsString('(ending 344) is on 7 aspirants', $scan->notes[0]);
    }

    public function test_an_admin_scans_reviews_and_acts_on_the_results(): void
    {
        $kept = $this->candidate('John Kamau', ['phone' => '0712345678']);
        $copy = $this->candidate('Kamau John');
        $this->candidate('Mary Wambui', ['email' => 'mw@example.com']);
        $other = $this->candidate('Mercy Wairimu', ['email_1' => 'mw@example.com']);

        $this->actingAs($this->admin())->get(route('candidate-duplicates.index', ['view' => 'scan']))
            ->assertOk()
            ->assertSee('Scan database now')
            ->assertSee('data-tab="scan"', false);

        $this->actingAs($this->admin())->post(route('candidate-duplicates.scan'))
            ->assertRedirect(route('candidate-duplicates.index', ['view' => 'scan']))
            ->assertSessionHas('success', 'Checked 4 aspirants: 2 possible duplicate groups to review.');

        $page = $this->actingAs($this->admin())->get(route('candidate-duplicates.index', ['view' => 'scan']))->assertOk();
        $this->assertSame(2, substr_count((string) $page->getContent(), 'data-scan-group='));
        $page->assertSee('Same email address')->assertSee('0712345678')->assertSee('Scan again');
        // Scan groups leave the merge boxes for the admin to tick.
        $page->assertSee('data-preselect="0"', false);
        $this->assertStringNotContainsString('checked data-merge', (string) $page->getContent());

        // Filter by reason.
        $byEmail = $this->actingAs($this->admin())->get(route('candidate-duplicates.index', ['view' => 'scan', 'reason' => 'email']));
        $this->assertSame(1, substr_count((string) $byEmail->getContent(), 'data-scan-group='));
        $byEmail->assertSee('Mercy Wairimu')->assertDontSee('Kamau John');

        // Merge the reordered copy: its group is done.
        $this->actingAs($this->admin())
            ->from(route('candidate-duplicates.index', ['view' => 'scan']))
            ->post(route('candidate-duplicates.merge'), ['keep_id' => $kept->id, 'merge_ids' => [$copy->id]])
            ->assertRedirect(route('candidate-duplicates.index', ['view' => 'scan']));
        $this->assertModelMissing($copy);

        // Different people: the group goes and the next scan leaves them apart.
        $emailGroup = CandidateDuplicateScanGroup::query()->whereHas('candidates', fn ($q) => $q->whereKey($other->id))->firstOrFail();
        $this->actingAs($this->admin())->post(route('candidate-duplicates.scan.dismiss', $emailGroup))->assertRedirect();
        $this->assertSame(1, CandidateDistinctPair::count());

        $page = $this->actingAs($this->admin())->get(route('candidate-duplicates.index', ['view' => 'scan']))->assertOk();
        $this->assertSame(0, substr_count((string) $page->getContent(), 'data-scan-group='));
        $page->assertSee('Nothing left to review');

        $rescan = app(CandidateDuplicateScanService::class)->scan();
        $this->assertSame(0, $rescan->group_count);
        $this->assertSame(1, \App\Models\CandidateDuplicateScan::count(), 'only the latest scan is kept');

        // The Same name tab still works as before.
        $this->actingAs($this->admin())->get(route('candidate-duplicates.index'))->assertOk()->assertSee('data-tab="same-name"', false);
    }

    public function test_only_admins_with_aspirant_rights_can_scan(): void
    {
        $user = User::factory()->create(['role' => 'user', 'role_id' => Role::idFor(Role::USER)]);

        $this->actingAs($user)->post(route('candidate-duplicates.scan'))->assertStatus(302);
        $this->assertSame(0, \App\Models\CandidateDuplicateScan::count());
    }
}
