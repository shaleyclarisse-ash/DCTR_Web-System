<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const GRANTS = [
        'students.create', 'students.store',
        'enrollments.create', 'enrollments.store',
        'course-enrollments.create', 'course-enrollments.store',
    ];

    public function up(): void
    {
        $role = DB::table('roles')->where('name', 'registrar')->sole();
        $ids = DB::table('permissions')->whereIn('name', self::GRANTS)->pluck('id');
        if ($ids->count() !== count(self::GRANTS)) {
            throw new RuntimeException('Missing enrollment permissions.');
        }

        foreach ($ids as $id) {
            DB::table('permission_role')->insertOrIgnore([
                'role_id' => $role->id, 'permission_id' => $id, 'enabled' => true,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('permission_role')
            ->where('role_id', DB::table('roles')->where('name', 'registrar')->value('id'))
            ->whereIn('permission_id', DB::table('permissions')->whereIn('name', self::GRANTS)->select('id'))
            ->delete();
    }
};
