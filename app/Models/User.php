<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Mail\ResetPasswordMail;
use App\Services\EmailVerificationService;
use App\Services\SafeMailService;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'address',
        'city',
        'license_number',
        'avatar',
        'is_active',
        'two_factor_enabled',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'two_factor_enabled' => 'boolean',
        ];
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function reservationsAsClient(): HasMany
    {
        return $this->hasMany(Reservation::class, 'client_id');
    }

    public function reservationsAsOwner(): HasMany
    {
        return $this->hasMany(Reservation::class, 'owner_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function reviewsGiven(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    public function reviewsReceived(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewed_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(History::class);
    }

    public function otps(): HasMany
    {
        return $this->hasMany(Otp::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isManager(): bool
    {
        return $this->role === UserRole::Manager;
    }

    public function isClient(): bool
    {
        return $this->role === UserRole::Client;
    }

    public function hasRole(UserRole|string ...$roles): bool
    {
        $role = $this->role instanceof UserRole ? $this->role->value : $this->role;

        return in_array($role, array_map(
            fn (UserRole|string $r) => $r instanceof UserRole ? $r->value : $r,
            $roles
        ), true);
    }

    public function sendEmailVerificationNotification(): bool
    {
        return app(EmailVerificationService::class)->send($this)->sent;
    }

    public function sendPasswordResetNotification($token): void
    {
        app(SafeMailService::class)->dispatch(new ResetPasswordMail($this, $token), $this->email);
    }
}
