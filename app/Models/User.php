<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const ROLE_BARTENDER = 'bartender';

    public const ROLE_HEAD_BAR = 'head_bar';

    public const ROLE_MANAJER = 'manajer_operasional';

    public const ROLES = [
        self::ROLE_BARTENDER => 'Bartender',
        self::ROLE_HEAD_BAR => 'Head Bar',
        self::ROLE_MANAJER => 'Manajer Operasional',
    ];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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

    public function transaksiStoks(): HasMany
    {
        return $this->hasMany(TransaksiStok::class);
    }

    /**
     * @param  string|array<int, string>  $roles
     */
    public function hasRole(string|array $roles): bool
    {
        return in_array($this->role, (array) $roles, true);
    }

    public function isManajer(): bool
    {
        return $this->role === self::ROLE_MANAJER;
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? (string) $this->role;
    }
}
