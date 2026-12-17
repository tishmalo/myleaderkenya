<?php

namespace Tests\Feature;

use App\Models\AspirantContribution;
use App\Models\AspirantWithdrawal;
use App\Models\Candidate;
use App\Models\Position;
use App\Services\Web\CampaignFundsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class CampaignFundsPageTest extends TestCase
{
    use RefreshDatabase;

    private function aspirant(string $name, string $position, string $county, string $status = 'approved'): Candidate
    {
        return Candidate::create([
            'name' => $name,
            'position_id' => Position::firstOrCreate(['name' => $position], ['description' => $position])->id,
            'country' => 'Kenya',
            'county' => $county,
            'approval_status' => $status,
        ]);
    }

    private function contribution(Candidate $candidate, float $amount, array $overrides = []): AspirantContribution
    {
        return AspirantContribution::create(array_merge([
            'candidate_id' => $candidate->id,
            'reference' => 'MLK'.Str::upper(Str::random(10)),
            'tracking_token' => Str::random(40),
            'contributor_name' => 'Wanjiru K.',
            'contributor_phone' => '0712345678',
            'channel' => 'mpesa',
            'amount' => $amount,
            'fees_total' => round($amount * 0.12, 2),
            'net_amount' => round($amount * 0.88, 2),
            'status' => 'paid',
            'paid_at' => now()->subDays(3),
        ], $overrides));
    }

    private function spending(Candidate $candidate, float $amount, array $overrides = []): AspirantWithdrawal
    {
        return AspirantWithdrawal::create(array_merge([
            'candidate_id' => $candidate->id,
            'amount' => $amount,
            'net_amount' => $amount,
            'usage_category' => 'advertising',
            'usage_description' => 'Radio adverts on Ramogi FM',
            'payout_method' => 'mpesa',
            'payout_account' => '0799111222',
            'status' => 'paid',
            'paid_at' => now()->subDay(),
        ], $overrides));
    }

    public function test_the_tracker_is_on_the_main_menu_and_explains_an_empty_platform(): void
    {
        $this->get(route('campaign-funds.public'))->assertOk()
            ->assertSee('2027 General Elections Campaign Contributions Tracker')
            ->assertSee('data-cf-empty', false)
            ->assertDontSee('cfLineChart', false);

        $this->get(route('counties.public'))->assertOk()
            ->assertSee('href="'.route('campaign-funds.public').'"', false);
    }

    public function test_it_adds_up_paid_money_across_aspirants_and_keeps_private_details_out(): void
    {
        $amina = $this->aspirant('Amina Wanjiku', 'Governor', 'Nairobi');
        $peter = $this->aspirant('Peter Otieno', 'Senator', 'Kisumu');
        $hidden = $this->aspirant('Not Approved', 'Governor', 'Nairobi', 'pending');

        $this->contribution($amina, 10000);
        $this->contribution($amina, 5000, ['contributor_name' => 'Secret Donor', 'is_anonymous' => true]);
        $this->contribution($peter, 2500);
        $this->contribution($peter, 99999, ['status' => 'pending', 'paid_at' => null]);
        $this->contribution($hidden, 70000);
        $this->spending($amina, 4000);
        $this->spending($peter, 1000, ['status' => 'pending', 'paid_at' => null]);

        $page = $this->get(route('campaign-funds.public'))->assertOk()
            ->assertSee('data-cf-raised', false)
            ->assertSee('17,500')                 // 10,000 + 5,000 + 2,500
            ->assertSee('KES 4,000')              // paid spending only
            ->assertSee('Amina Wanjiku')
            ->assertSee('Peter Otieno')
            ->assertSee(route('aspirants.support', $amina), false)
            ->assertSee('Anonymous supporter')
            ->assertSee('Advertising')
            ->assertSee('Radio adverts on Ramogi FM')
            ->assertSee('cfLineChart', false)
            ->assertDontSee('Secret Donor')
            ->assertDontSee('Not Approved')
            ->assertDontSee('0712345678')
            ->assertDontSee('0799111222');

        $this->assertSame(['Amina Wanjiku', 'Peter Otieno'], array_column($page->viewData('topAspirants'), 'name'));
        $this->assertSame(['raised' => 17500.0, 'contributions' => 3, 'aspirants' => 2, 'spent' => 4000.0, 'payments' => 1], $page->viewData('totals'));
    }

    public function test_one_filter_row_scopes_every_figure(): void
    {
        $amina = $this->aspirant('Amina Wanjiku', 'Governor', 'Nairobi');
        $peter = $this->aspirant('Peter Otieno', 'Senator', 'Kisumu');
        $this->contribution($amina, 10000);
        $this->contribution($amina, 3000, ['paid_at' => now()->subMonths(6)]);
        $this->contribution($peter, 2500);
        $this->spending($peter, 800);

        $byCounty = $this->get(route('campaign-funds.public', ['county' => 'Kisumu']))->assertOk();
        $this->assertSame(2500.0, $byCounty->viewData('totals')['raised']);
        $this->assertSame(800.0, $byCounty->viewData('totals')['spent']);
        $byCounty->assertDontSee('>Amina Wanjiku<', false);

        $bySeat = $this->get(route('campaign-funds.public', ['position' => $amina->position_id]));
        $this->assertSame(13000.0, $bySeat->viewData('totals')['raised']);
        $this->assertSame(0.0, $bySeat->viewData('totals')['spent']);

        $recent = $this->get(route('campaign-funds.public', ['period' => '30d']));
        $this->assertSame(12500.0, $recent->viewData('totals')['raised']);
        $this->assertSame('day', $recent->viewData('series')['unit']);

        // Nonsense filters fall back to everything rather than failing.
        $this->get(route('campaign-funds.public', ['period' => 'forever', 'position' => 'x']))->assertOk()
            ->assertViewHas('totals', fn ($totals) => $totals['raised'] === 15500.0);
    }

    public function test_the_series_runs_totals_in_nairobi_time(): void
    {
        Carbon::setTestNow('2026-03-10 12:00:00');
        $service = app(CampaignFundsService::class);

        // 22:30 UTC on 1 March is already 2 March in Nairobi.
        $series = $service->series(
            collect([(object) ['paid_at' => '2026-03-01 22:30:00', 'amount' => 100], (object) ['paid_at' => '2026-03-05 08:00:00', 'amount' => 50]]),
            collect([(object) ['paid_at' => '2026-03-06 08:00:00', 'amount' => 30]])
        );

        $this->assertSame('day', $series['unit']);
        $this->assertSame('02 Mar', $series['labels'][0]);
        $this->assertSame(100.0, $series['raised'][0]);
        $this->assertSame(150.0, end($series['raisedTotal']));
        $this->assertSame(30.0, end($series['spentTotal']));
        Carbon::setTestNow();
    }
}
