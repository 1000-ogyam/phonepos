<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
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
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_purchases');
        Schema::dropIfExists('sms_usages');
        Schema::dropIfExists('sms_wallets');
    }
};
