<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsPurchase extends Model
{
    protected $fillable = [
        'user_id', 'sms_count', 'unit_cost', 'amount', 'reference', 'status', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'sms_count' => 'integer',
            'unit_cost' => 'decimal:4',
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
