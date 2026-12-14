<?php

namespace App\Services\Admin;

use App\Models\Candidate;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\AuthService;
use Illuminate\Support\Str;

/**
 * Lets an administrator set the password of an aspirant login account, or
 * email the aspirant a password reset link.
 */
class CandidateAccountPasswordService
{
    public function __construct(
        private AuthService $authService,
        private AuditService $auditService,
        private SettingService $settingService,
    ) {}

    /**
     * The login account behind this aspirant profile, when one exists.
     */
    public function linkedUser(Candidate $candidate): ?User
    {
        $candidate->loadMissing(['user', 'claimRequests.user']);

        if ($candidate->user) {
            return $candidate->user;
        }

        return $candidate->claimRequests
            ->first(fn ($claimRequest) => $claimRequest->status === 'approved' && $claimRequest->user)
            ?->user;
    }

    /**
     * Set the password directly, or return the warning to flash.
     */
    public function changePassword(Candidate $candidate, string $password): ?string
    {
        $user = $this->linkedUser($candidate);

        if (! $user) {
            return 'This aspirant has no login account yet. Send a claim link first.';
        }

        $user->forceFill([
            'password' => $password,
            'remember_token' => Str::random(60),
        ])->save();

        $this->audit($candidate, $user, 'account.password_changed', 'Administrator changed the aspirant password.');

        return null;
    }

    /**
     * Email a password reset link, or return the warning to flash.
     */
    public function sendResetLink(Candidate $candidate): ?string
    {
        $user = $this->linkedUser($candidate);

        if (! $user) {
            return 'This aspirant has no login account yet. Send a claim link first.';
        }

        if (blank($user->email)) {
            return 'This login account has no email address. Set a password directly instead.';
        }

        if ($this->settingService->notificationTemplate('password-reset') === null) {
            return 'The password reset email is turned off. Turn it on in the email settings.';
        }

        $this->authService->sendPasswordResetLink((string) $user->email);

        $this->audit($candidate, $user, 'account.password_reset_sent', 'Administrator sent the aspirant a password reset link.');

        return null;
    }

    private function audit(Candidate $candidate, User $user, string $event, string $summary): void
    {
        $this->auditService->record($event, $summary, [
            'auditable' => $candidate,
            'candidate_id' => $candidate->id,
            'module' => 'security',
            'metadata' => ['target_user_id' => $user->id],
        ]);
    }
}
