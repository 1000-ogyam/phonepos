<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsUsage extends Model
{
    protected $fillable = [
        'sale_id', 'receipt_no', 'recipient', 'sender', 'message', 'status', 'cost', 'provider_id',
    ];

    protected function casts(): array
    {
        return ['cost' => 'decimal:4'];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }
}
