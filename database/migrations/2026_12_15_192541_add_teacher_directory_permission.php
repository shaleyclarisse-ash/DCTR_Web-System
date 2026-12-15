<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permission = DB::table('permissions')->insertGetId(['name' => 'teachers.index']);
        foreach (['admin', 'shs_staff'] as $role) {
            DB::table('permission_role')->insert([
                'role_id' => DB::table('roles')->where('name', $role)->sole()->id,
                'permission_id' => $permission,
                'enabled' => true,
            ]);
        }
    }

    public function down(): void
    {
        $permission = DB::table('permissions')->where('name', 'teachers.index')->sole();
        DB::table('permission_role')->where('permission_id', $permission->id)->delete();
        DB::table('permissions')->where('id', $permission->id)->delete();
    }
};
