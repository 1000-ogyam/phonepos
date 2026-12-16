<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ShopResetService
{
    public function empty(User $owner): void
    {
        abort_unless($owner->isOwner(), 403);

        Schema::disableForeignKeyConstraints();

        foreach ([
            'dealer_supply_items',
            'dealer_payments',
            'dealer_supplies',
            'dealers',
            'transfer_items',
            'transfers',
            'momo_transactions',
            'cash_ledgers',
            'expenses',
            'expense_categories',
            'payments',
            'sale_items',
            'sales',
            'purchase_return_items',
            'purchase_returns',
            'supplier_payments',
            'purchase_items',
            'purchases',
            'stock_movements',
            'product_units',
            'products',
            'customers',
            'suppliers',
            'categories',
            'brands',
            'activity_logs',
        ] as $table) {
            DB::table($table)->delete();
        }

        DB::table('users')->where('id', '!=', $owner->id)->delete();
        DB::table('sessions')->whereNotNull('user_id')->where('user_id', '!=', $owner->id)->delete();
        DB::table('password_reset_tokens')->delete();
        DB::table('branches')->delete();
        DB::table('users')->where('id', $owner->id)->update(['branch_id' => null]);

        Schema::enableForeignKeyConstraints();

        Storage::disk('public')->deleteDirectory('products');

        session()->forget('branch_id');

        app(ActivityLogger::class)->log(
            'shop.emptied',
            $owner->name.' emptied the shop records',
            $owner,
            [],
            $owner,
            null,
        );
    }
}
