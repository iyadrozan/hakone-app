<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'phone', 'avatar'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const string ROLE_OWNER = 'owner';

    public const string ROLE_RENTER = 'renter';

    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    public function isRenter(): bool
    {
        return $this->role === self::ROLE_RENTER;
    }

    public function scopeOwners(Builder $query): void
    {
        $query->where('role', self::ROLE_OWNER);
    }

    public function scopeRenters(Builder $query): void
    {
        $query->where('role', self::ROLE_RENTER);
    }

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
        ];
    }
}
