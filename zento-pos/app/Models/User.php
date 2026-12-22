<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role_id', 'branch_id', 'phone', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function isOwner(): bool
    {
        return $this->roleSlug() === 'owner';
    }

    public function isManager(): bool
    {
        return $this->roleSlug() === 'manager';
    }

    public function isSupervisor(): bool
    {
        return $this->roleSlug() === 'supervisor';
    }

    public function isAccountant(): bool
    {
        return $this->roleSlug() === 'accountant';
    }

    public function isCashier(): bool
    {
        return $this->roleSlug() === 'cashier';
    }

    public function hasPermission(string $permission): bool
    {
        $slug = $this->roleSlug();

        if (! $slug) {
            return false;
        }

        $granted = config('zento.permissions', [])[$permission] ?? [];

        return in_array($slug, $granted, true);
    }

    public function hasAnyPermission(string ...$permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    private function roleSlug(): ?string
    {
        $this->loadMissing('role');

        return $this->role?->slug;
    }
}
