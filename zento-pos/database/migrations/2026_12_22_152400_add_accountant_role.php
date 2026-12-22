<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('roles')->where('slug', 'accountant')->exists();
        if ($exists) {
            return;
        }

        DB::table('roles')->insert([
            'name' => 'Accountant',
            'slug' => 'accountant',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        $roleId = DB::table('roles')->where('slug', 'accountant')->value('id');
        if (! $roleId) {
            return;
        }

        if (DB::table('users')->where('role_id', $roleId)->exists()) {
            return;
        }

        DB::table('roles')->where('id', $roleId)->delete();
    }
};
