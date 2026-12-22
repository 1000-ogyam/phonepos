<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = ['name', 'slug'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public static function ensureShopRoles(): void
    {
        foreach ([
            'owner' => 'Owner',
            'manager' => 'Manager',
            'supervisor' => 'Supervisor',
            'accountant' => 'Accountant',
            'cashier' => 'Cashier',
        ] as $slug => $name) {
            static::query()->firstOrCreate(['slug' => $slug], ['name' => $name]);
        }
    }
}
