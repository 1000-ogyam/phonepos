<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsWallet extends Model
{
    protected $fillable = ['credits', 'unit_cost'];

    protected function casts(): array
    {
        return [
            'credits' => 'integer',
            'unit_cost' => 'decimal:4',
        ];
    }
}
