<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use App\Models\Concerns\AuditsChanges;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

use App\Models\Concerns\EncryptsPiiAttributes;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements AuditableContract
{
    use AuditsChanges;
    use EncryptsPiiAttributes, HasApiTokens, HasFactory, Notifiable;

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public const USER_TYPES = ['PA', 'campaign_manager', 'aspirant', 'voter', 'agent', 'adopter'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'email_hash',
        'password',
        'role',
        'role_id',
        'username',
        'phone',
        'id_number',
        'gender',
        'year_of_birth',
        'county',
        'constituency',
        'ward',
        'polling_station',
        'country_of_residence',
        'is_voter',
        'is_registered',
        'is_aspirant',
        'relationship',
        'email_verified_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'email_hash',
        'phone_hash',
        'id_number_hash',
    ];

    protected ?Role $resolvedRole = null;

    protected ?Role $resolvedPermissionRole = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'year_of_birth' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // A password the user sets themselves (reset link, profile, forced
        // change) clears the admin-set flag. Admin code sets the flag in the
        // same save as the password, so it stays on there.
        static::saving(function (User $user): void {
            if ($user->isDirty('password') && ! $user->isDirty('must_change_password')) {
                $user->must_change_password = false;
            }
        });
    }

    public function getEmailAttribute($value): ?string
    {
        return $this->decryptNullableString($value);
    }

    public function setEmailAttribute($value): void
    {
        if ($value === null || $value === '') {
            $this->attributes['email'] = null;
            $this->attributes['email_hash'] = null;

            return;
        }

        $email = Str::lower(trim((string) $value));

        $this->attributes['email'] = Crypt::encryptString($email);
        $this->attributes['email_hash'] = hash('sha256', $email);
    }

    public function getIdNumberAttribute($value): ?string
    {
        return $this->decryptNullableString($value);
    }

    public function setIdNumberAttribute($value): void
    {
        if ($value === null || $value === '') {
            $this->attributes['id_number'] = null;
            $this->attributes['id_number_hash'] = null;

            return;
        }

        $idNumber = trim((string) $value);
        $this->attributes['id_number'] = Crypt::encryptString($idNumber);
        $this->attributes['id_number_hash'] = self::piiHash($idNumber);
    }

    public static function idNumberExists(string $idNumber, ?int $ignoreUserId = null): bool
    {
        $normalized = trim($idNumber);

        if ($normalized === '') {
            return false;
        }

        $hashes = array_values(array_unique([
            hash('sha256', Str::lower($normalized)),
            self::piiHash($normalized),
        ]));

        return self::query()
            ->whereIn('id_number_hash', $hashes)
            ->when($ignoreUserId !== null, fn ($query) => $query->where('id', '!=', $ignoreUserId))
            ->exists();
    }

    public function getPhoneAttribute($value): ?string
    {
        return $this->decryptNullableString($value);
    }

    public function setPhoneAttribute($value): void
    {
        if ($value === null || $value === '') {
            $this->attributes['phone'] = null;

            return;
        }

        $phone = trim((string) $value);
        $this->attributes['phone'] = Crypt::encryptString($phone);
    }

    private function decryptNullableString($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return (string) $value;
        }
    }

    /**
     * Relationship: One user has one location (linked by username)
     */
    public function location()
    {
        return $this->hasOne(Location::class, 'name', 'username');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    private function resolvedRole(): ?Role
    {
        if ($this->relationLoaded('role')) {
            return $this->getRelation('role');
        }

        if (! $this->role_id) {
            return null;
        }

        return $this->resolvedRole ??= $this->role()->first();
    }

    private function resolvedPermissionRole(): ?Role
    {
        $role = $this->resolvedRole();

        if (! $role) {
            return null;
        }

        if ($role->relationLoaded('permissions')) {
            return $role;
        }

        if ($this->resolvedPermissionRole?->is($role)) {
            return $this->resolvedPermissionRole;
        }

        return $this->resolvedPermissionRole = $this->role()
            ->with('permissions:id,name')
            ->first();
    }

    public function roleName(): ?string
    {
        return $this->resolvedRole()?->name ?? ($this->attributes['role'] ?? null);
    }

    public function hasRole(string $name): bool
    {
        return $this->roleName() === $name;
    }

    /**
     * A Niko Kadi verified member: someone whose account records them as a
     * registered voter.
     */
    public function isVerifiedVoter(): bool
    {
        return (bool) ($this->is_voter || $this->is_registered);
    }

    /**
     * Community pages and links are reserved for verified members; staff keep
     * access so they can review what was submitted.
     */
    public function canViewMemberLinks(): bool
    {
        return $this->isAdmin() || $this->isVerifiedVoter();
    }

    /**
     * Whether this account may sign in to the admin area.
     *
     * The role row's flag is authoritative. When the flag is not available (a
     * deploy that has not run the roles migration yet) the role name is used
     * instead, so staff are never locked out of the admin area, and accounts
     * older than the roles table fall back to the legacy users.role column.
     */
    public function isAdmin(): bool
    {
        $role = $this->resolvedRole();

        if ($role && $role->grants_admin_access !== null) {
            return (bool) $role->grants_admin_access;
        }

        return in_array($this->roleName(), [Role::ADMIN, Role::SUPERADMIN], true)
            || in_array($this->attributes['role'] ?? null, [Role::ADMIN, Role::SUPERADMIN], true);
    }

    /**
     * Whether this account bypasses every permission check.
     */
    public function isSuperAdmin(): bool
    {
        $role = $this->resolvedRole();

        // Same deploy safety as isAdmin(): without the flag a role called
        // superadmin keeps its full access instead of losing everything.
        if ($role && $role->has_full_access !== null) {
            return (bool) $role->has_full_access;
        }

        return $this->roleName() === Role::SUPERADMIN
            || ($this->attributes['role'] ?? null) === Role::SUPERADMIN;
    }

    public function canAccess(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->resolvedPermissionRole()?->hasPermission($permission) ?? false;
    }

    public function roleLabel(): string
    {
        return $this->resolvedRole()?->label ?? Str::headline($this->roleName() ?? Role::USER);
    }

    public function getUserTypeAttribute(): string
    {
        if ($this->isAdmin()) {
            return 'admin';
        }

        if ((bool) ($this->is_aspirant ?? false)) {
            return 'aspirant';
        }

        if (! empty($this->relationship)) {
            return $this->relationship;
        }

        return 'voter';
    }

    // Voter status relationship (optional)
    public function messages()
    {
        return $this->hasMany(Message::class, 'username', 'username');
    }

    public function groups()
    {
        return $this->belongsToMany(Group::class, 'group_members')
            ->withTimestamps();
    }

    public function politicalParties(): BelongsToMany
    {
        return $this->belongsToMany(PoliticalParty::class, 'political_party_user')->withPivot('role', 'status')->withTimestamps();
    }

    public function relatedCandidates(): BelongsToMany
    {
        return $this->belongsToMany(Candidate::class, 'candidate_user_relationships')
            ->withPivot('relationship', 'dashboard_access_enabled')
            ->withTimestamps();
    }
}
