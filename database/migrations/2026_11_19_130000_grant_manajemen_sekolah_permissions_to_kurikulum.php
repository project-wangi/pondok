<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Resource yang tampil pada grup navigasi "Manajemen Sekolah".
     *
     * @var list<string>
     */
    private const RESOURCES = [
        'Guru',
        'Jabatan',
        'JenisPeminatan',
        'Kelas',
        'MataPelajaran',
        'Murid',
    ];

    /**
     * Kewenangan penuh pada resource manajemen sekolah.
     *
     * @var list<string>
     */
    private const ACTIONS = [
        'ViewAny',
        'View',
        'Create',
        'Update',
        'Delete',
        'DeleteAny',
        'Restore',
        'RestoreAny',
        'ForceDelete',
        'ForceDeleteAny',
        'Replicate',
        'Reorder',
    ];

    /**
     * Manajemen pengguna tetap hanya bisa dilihat, bukan diubah, agar role
     * kurikulum tidak dapat menaikkan hak aksesnya sendiri.
     *
     * @var list<string>
     */
    private const USER_ACTIONS = [
        'ViewAny',
        'View',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        $role = Role::query()->where('name', 'kurikulum')->where('guard_name', 'web')->first();

        if ($role === null) {
            return;
        }

        $permissions = array_map(
            fn (string $name): Permission => Permission::findOrCreate($name, 'web'),
            $this->names(),
        );

        $role->givePermissionTo($permissions);
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('roles')) {
            return;
        }

        $role = Role::query()->where('name', 'kurikulum')->where('guard_name', 'web')->first();

        if ($role === null) {
            return;
        }

        $role->revokePermissionTo(
            Permission::query()->where('guard_name', 'web')->whereIn('name', $this->names())->get(),
        );
    }

    /** @return list<string> */
    private function names(): array
    {
        $names = [];

        foreach (self::RESOURCES as $resource) {
            foreach (self::ACTIONS as $action) {
                $names[] = $action.':'.$resource;
            }
        }

        foreach (self::USER_ACTIONS as $action) {
            $names[] = $action.':User';
        }

        return $names;
    }
};
