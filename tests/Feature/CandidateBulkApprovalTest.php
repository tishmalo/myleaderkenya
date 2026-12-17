<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CandidateBulkApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function candidate(string $name, string $status): Candidate
    {
        return Candidate::create([
            'name' => $name,
            'position_id' => Position::firstOrCreate(['name' => 'Governor'], ['description' => 'Governor'])->id,
            'country' => 'Kenya',
            'county' => 'Nairobi',
            'approval_status' => $status,
        ]);
    }

    public function test_the_admin_ticks_several_aspirants_and_approves_them_at_once(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'role_id' => Role::idFor(Role::SUPERADMIN)]);
        $first = $this->candidate('Pending One', 'pending');
        $second = $this->candidate('Rejected Two', 'rejected');
        $left = $this->candidate('Pending Three', 'pending');
        $approved = $this->candidate('Already Approved', 'approved');

        $page = $this->actingAs($admin)->get(route('candidates.index'))->assertOk()
            ->assertSee('data-bulk-approve', false)
            ->assertSee('Approve selected');
        // Only aspirants that still need approval get a box.
        $this->assertStringContainsString('value="'.$first->id.'" form="bulkApproveForm"', $page->getContent());
        $this->assertStringNotContainsString('value="'.$approved->id.'" form="bulkApproveForm"', $page->getContent());

        $this->actingAs($admin)->from(route('candidates.index'))
            ->patch(route('candidates.approval.bulk'), ['candidates' => [$first->id, $second->id, $approved->id]])
            ->assertRedirect(route('candidates.index'))
            ->assertSessionHas('success', '2 aspirants approved.');

        $this->assertSame('approved', $first->refresh()->approval_status);
        $this->assertSame('approved', $second->refresh()->approval_status);
        $this->assertSame('pending', $left->refresh()->approval_status);
    }

    public function test_bulk_approval_needs_a_selection_and_the_approve_permission(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'role_id' => Role::idFor(Role::SUPERADMIN)]);
        $this->actingAs($admin)->patch(route('candidates.approval.bulk'), ['candidates' => []])
            ->assertSessionHasErrors('candidates');

        $pending = $this->candidate('Pending One', 'pending');
        $member = User::factory()->create();
        $this->actingAs($member)->patch(route('candidates.approval.bulk'), ['candidates' => [$pending->id]]);
        $this->assertSame('pending', $pending->refresh()->approval_status);
    }
}
