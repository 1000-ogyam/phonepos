<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('roles')->where('slug', 'supervisor')->exists();
        if ($exists) {
            return;
        }

        DB::table('roles')->insert([
            'name' => 'Supervisor',
            'slug' => 'supervisor',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        $roleId = DB::table('roles')->where('slug', 'supervisor')->value('id');
        if (! $roleId) {
            return;
        }

        if (DB::table('users')->where('role_id', $roleId)->exists()) {
            return;
        }

        DB::table('roles')->where('id', $roleId)->delete();
    }
};
