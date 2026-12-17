<?php

namespace App\Services\Admin;

use App\Contracts\Repositories\Web\CandidateRelationshipRepositoryInterface;
use App\Models\Candidate;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Lets an administrator create an aspirant's login account, set its
 * password, or email the aspirant a password reset link. Any password an
 * administrator chooses must be changed by the aspirant at next login.
 */
class CandidateAccountPasswordService
{
    public function __construct(
        private AuditService $auditService,
        private SettingService $settingService,
        private CandidateRelationshipRepositoryInterface $relationships,
    ) {}

    /**
     * Create a login account for an aspirant who has none and link it to the
     * profile with dashboard access. A blank password generates one.
     *
     * @return array{user: User, password: string, generated: bool}
     */
    public function createAccount(Candidate $candidate, string $email, ?string $password = null, string $field = 'account_email'): array
    {
        $email = Str::lower(trim($email));
        $generated = blank($password);
        $password = $generated ? $this->generatePassword() : (string) $password;

        $user = DB::transaction(function () use ($candidate, $email, $password, $field): User {
            $candidate = Candidate::query()->lockForUpdate()->findOrFail($candidate->id);

            if ($candidate->user_id) {
                throw ValidationException::withMessages([
                    $field => 'This aspirant already has a login account.',
                ]);
            }

            if (User::query()->where('email_hash', hash('sha256', $email))->exists()) {
                throw ValidationException::withMessages([
                    $field => 'An account already uses this email address. Use a different email, or ask that user to claim the profile.',
                ]);
            }

            $user = new User;
            $user->forceFill([
                'name' => $candidate->name,
                'username' => $this->uniqueUsername($candidate->name),
                'email' => $email,
                'phone' => $candidate->phone,
                'password' => $password,
                'must_change_password' => true,
                'role' => Role::USER,
                'relationship' => 'aspirant',
                'is_aspirant' => true,
                'is_voter' => false,
                'is_registered' => false,
                'county' => $candidate->county,
                'constituency' => $candidate->constituency,
                'ward' => $candidate->ward,
                'country_of_residence' => 'Kenya',
                'email_verified_at' => now(),
            ])->save();

            $this->relationships->attach($user, $candidate, 'aspirant');

            $candidate->forceFill([
                'user_id' => $user->id,
                'claimed_at' => $candidate->claimed_at ?: now(),
                'claim_token_hash' => null,
                'claim_token_expires_at' => null,
                'claim_sent_at' => null,
            ])->save();

            return $user;
        });

        $candidate->setRelation('user', $user);
        $candidate->user_id = $user->id;

        $this->audit($candidate, 'account.created', 'Administrator created the aspirant login account.');

        return ['user' => $user, 'password' => $password, 'generated' => $generated];
    }

    /**
     * Set the password directly, or return the warning to flash.
     */
    public function changePassword(Candidate $candidate, string $password): ?string
    {
        $user = $candidate->user;

        if (! $user) {
            return 'This aspirant has no login account yet. Create one first.';
        }

        $user->forceFill([
            'password' => $password,
            'must_change_password' => true,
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
            return 'This aspirant has no login account yet. Create one first.';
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

    private function generatePassword(): string
    {
        // Unambiguous characters, so the password can be read out or typed.
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $password = '';

        for ($i = 0; $i < 12; $i++) {
            $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $password;
    }

    private function uniqueUsername(string $name): string
    {
        $base = Str::limit(Str::slug($name, '_'), 40, '') ?: 'aspirant';
        $username = $base;
        $suffix = 1;

        while (User::query()->where('username', $username)->exists()) {
            $username = $base.'_'.$suffix++;
        }

        return $username;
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
