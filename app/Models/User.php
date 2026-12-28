<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $nik
 * @property string $name
 * @property string|null $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string $role
 * @property int|null $factory_id
 * @property bool $is_active
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'nik',
        'name',
        'email',
        'password',
        'role',
        'division',
        'factory_id',
        'is_active',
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
            'is_active' => 'boolean',
        ];
    }

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class);
    }

    public function isOperator(): bool
    {
        return $this->role === 'operator';
    }

    public function isSpv(): bool
    {
        return $this->role === 'spv';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function canAccessCutting(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return in_array($this->division ?? 'cutting', ['cutting', 'all'], true);
    }

    public function canAccessEndline(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return in_array($this->division ?? 'cutting', ['endline', 'all'], true);
    }

    public function isEndlineOnly(): bool
    {
        return ! $this->isAdmin() && ($this->division ?? 'cutting') === 'endline';
    }

    public function canAccessDuckDown(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return in_array($this->division ?? 'cutting', ['duck_down', 'all'], true);
    }

    public function isDuckDownOnly(): bool
    {
        return ! $this->isAdmin() && ($this->division ?? 'cutting') === 'duck_down';
    }

    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            'operator' => 'Operator',
            'spv' => 'Supervisor QC',
            'admin' => 'Admin',
            default => ucfirst($this->role),
        };
    }

    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : ($initials ?: 'U');
    }
}
