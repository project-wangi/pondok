<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    private const PERMISSION = 'View:PengaturanGaji';

    /** @var list<string> */
    private const ROLES = ['admin', 'super_admin'];

    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        $permission = Permission::findOrCreate(self::PERMISSION, 'web');

        foreach (self::ROLES as $name) {
            Role::query()
                ->where('name', $name)
                ->where('guard_name', 'web')
                ->first()
                ?->givePermissionTo($permission);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        $permission = Permission::query()
            ->where('name', self::PERMISSION)
            ->where('guard_name', 'web')
            ->first();

        if ($permission === null) {
            return;
        }

        foreach (self::ROLES as $name) {
            Role::query()
                ->where('name', $name)
                ->where('guard_name', 'web')
                ->first()
                ?->revokePermissionTo($permission);
        }
    }
};
