<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'username'])]
#[Hidden(['password'])]
class User extends Authenticatable
{
    protected $attributes = ['active' => true];

    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'is_operator' => 'boolean',
            'row_version' => 'integer',
            'imported_version' => 'integer',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $user): void {
            $user->public_id ??= (string) Str::uuid();
            $user->username = mb_strtolower(trim($user->username));
        });
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    public function applicationProfile(): array
    {
        return ['utilizador' => $this->username ?: $this->email ?: (string) $this->id, 'nome' => $this->name, 'email' => $this->email, 'isAdministrator' => $this->isAdministrator(), 'canManageEmail' => $this->canManageEmail(), 'canSendNotifications' => $this->active];
    }

    public function canManageEmail(): bool
    {
        return $this->active && in_array($this->username, config('notifications.email_administrators'), true) && $this->isAdministrator();
    }

    public function canMaintain(): bool
    {
        return $this->active && $this->roles()->where('name', 'maintenance')->exists();
    }

    public function isAdministrator(): bool
    {
        return $this->roles()->where('name', 'administrator')->exists();
    }
}
