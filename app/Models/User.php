<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property UserRole $role
 * @property int|null $department_id
 * @property bool $is_active
 * @property Carbon|null $invited_at
 * @property Carbon|null $password_set_at
 * @property string|null $invitation_token
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'role', 'department_id', 'is_active'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'invitation_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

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
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'invited_at' => 'datetime',
            'password_set_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return HasMany<Ticket, $this>
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'created_by');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isActive(): bool
    {
        return $this->is_active;
    }

    /**
     * Determine the account status shown to the Admin.
     */
    public function accountStatus(): AccountStatus
    {
        if (! $this->is_active) {
            return AccountStatus::Inactive;
        }

        return $this->hasActivatedAccount()
            ? AccountStatus::Active
            : AccountStatus::Pending;
    }

    /**
     * Determine whether the user has already chosen a password.
     */
    public function hasActivatedAccount(): bool
    {
        return $this->password_set_at !== null;
    }

    /**
     * Determine whether the user is still waiting to activate the account.
     */
    public function isPendingActivation(): bool
    {
        return $this->accountStatus() === AccountStatus::Pending;
    }

    /**
     * Determine whether the account may start a new session.
     */
    public function canLogin(): bool
    {
        return $this->is_active && $this->hasActivatedAccount();
    }

    /**
     * Determine whether the given plain invitation token is still valid.
     */
    public function hasValidInvitation(string $token): bool
    {
        if ($token === '' || $this->invitation_token === null || $this->invited_at === null) {
            return false;
        }

        if ($this->hasActivatedAccount()) {
            return false;
        }

        if ($this->invited_at->addDays(7)->isPast()) {
            return false;
        }

        return hash_equals($this->invitation_token, hash('sha256', $token));
    }
}
