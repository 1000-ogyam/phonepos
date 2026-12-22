<?php

namespace App\Services;

use App\Models\SmsPurchase;
use App\Models\SmsUsage;
use App\Models\SmsWallet;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SmsWalletService
{
    public const DEFAULT_UNIT_COST = 0.05;

    public const LOW_CREDITS = 20;

    public function ensureTables(): void
    {
        if (! Schema::hasTable('sms_wallets')) {
            Schema::create('sms_wallets', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('credits')->default(0);
                $table->decimal('unit_cost', 8, 4)->default(0.05);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sms_usages')) {
            Schema::create('sms_usages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
                $table->string('receipt_no', 40)->nullable();
                $table->string('recipient', 20);
                $table->string('sender', 20)->nullable();
                $table->string('message', 320);
                $table->string('status', 30);
                $table->decimal('cost', 8, 4)->default(0);
                $table->string('provider_id', 80)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sms_purchases')) {
            Schema::create('sms_purchases', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->unsignedInteger('sms_count');
                $table->decimal('unit_cost', 8, 4);
                $table->decimal('amount', 12, 2);
                $table->string('reference', 80)->unique();
                $table->string('status', 20)->default('pending');
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });
        }

        $this->wallet();
    }

    public function wallet(): SmsWallet
    {
        return SmsWallet::query()->firstOrCreate(
            ['id' => 1],
            ['credits' => 0, 'unit_cost' => self::DEFAULT_UNIT_COST],
        );
    }

    public function credits(): int
    {
        $this->ensureTables();

        return (int) $this->wallet()->credits;
    }

    public function unitCost(): float
    {
        $this->ensureTables();
        $cost = (float) $this->wallet()->unit_cost;

        return $cost > 0 ? $cost : self::DEFAULT_UNIT_COST;
    }

    public function value(): float
    {
        return round($this->credits() * $this->unitCost(), 2);
    }

    public function setUnitCost(float $cost): void
    {
        $this->ensureTables();
        $this->wallet()->update(['unit_cost' => round($cost, 4)]);
    }

    public function reserve(int $count = 1): bool
    {
        $this->ensureTables();
        $count = max(1, $count);

        return DB::transaction(function () use ($count) {
            $wallet = SmsWallet::query()->lockForUpdate()->find(1);

            if (! $wallet || $wallet->credits < $count) {
                return false;
            }

            $wallet->decrement('credits', $count);

            return true;
        });
    }

    public function refund(int $count = 1): void
    {
        $this->ensureTables();
        $count = max(1, $count);

        DB::transaction(function () use ($count) {
            $wallet = SmsWallet::query()->lockForUpdate()->find(1);
            $wallet?->increment('credits', $count);
        });
    }

    public function isLow(): bool
    {
        return $this->credits() <= self::LOW_CREDITS;
    }

    public function alertState(): string
    {
        $credits = $this->credits();

        if ($credits < 1) {
            return 'empty';
        }

        if ($credits <= self::LOW_CREDITS) {
            return 'low';
        }

        return 'none';
    }

    public function addCredits(int $count): void
    {
        $this->ensureTables();

        DB::transaction(function () use ($count) {
            $wallet = SmsWallet::query()->lockForUpdate()->find(1);
            $wallet?->increment('credits', $count);
        });
    }

    public function recordUsage(array $row): SmsUsage
    {
        $this->ensureTables();

        return SmsUsage::query()->create($row);
    }

    public function markPaid(SmsPurchase $purchase): bool
    {
        $this->ensureTables();

        return DB::transaction(function () use ($purchase) {
            $locked = SmsPurchase::query()->lockForUpdate()->find($purchase->id);

            if (! $locked || $locked->status === 'paid') {
                return false;
            }

            $locked->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            $wallet = SmsWallet::query()->lockForUpdate()->find(1);
            $wallet?->increment('credits', $locked->sms_count);

            if ($wallet && ($wallet->credits + $locked->sms_count) > self::LOW_CREDITS) {
                app(SettingsRepository::class)->set('sms_alert_state', 'none');
            }

            return true;
        });
    }
}
