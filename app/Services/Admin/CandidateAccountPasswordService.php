<?php

namespace App\Services\Admin;

use App\Models\Candidate;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Lets an administrator set the password of an aspirant login account, or
 * email the aspirant a password reset link.
 */
class CandidateAccountPasswordService
{
    public function __construct(
        private AuditService $auditService,
        private SettingService $settingService,
    ) {}

    /**
     * Set the password directly, or return the warning to flash.
     */
    public function changePassword(Candidate $candidate, string $password): ?string
    {
        $user = $candidate->user;

        if (! $user) {
            return 'This aspirant has no login account yet. Send a claim link first.';
        }

        $user->forceFill([
            'password' => $password,
            'remember_token' => Str::random(60),
        ])->save();

        $this->audit($candidate, 'account.password_changed', 'Administrator changed the aspirant password.');

        return null;
    }

    /**
     * Email a password reset link, or return the warning to flash.
     */
    public function sendResetLink(Candidate $candidate): ?string
    {
        $user = $candidate->user;

        if (! $user) {
            return 'This aspirant has no login account yet. Send a claim link first.';
        }

        if (blank($user->email)) {
            return 'This login account has no email address. Set a password directly instead.';
        }

        if ($this->settingService->notificationTemplate('password-reset') === null) {
            return 'The password reset email is turned off. Turn it on in the email settings.';
        }

        $user->sendPasswordResetNotification(Password::broker()->createToken($user));

        $this->audit($candidate, 'account.password_reset_sent', 'Administrator sent the aspirant a password reset link.');

        return null;
    }

    private function audit(Candidate $candidate, string $event, string $summary): void
    {
        $this->auditService->record($event, $summary, [
            'auditable' => $candidate,
            'candidate_id' => $candidate->id,
            'module' => 'security',
            'metadata' => ['target_user_id' => $candidate->user_id],
        ]);
    }
}
