<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public const SUPER_ADMIN = 'Super Admin';

    public const HR = 'HR';

    public const MANAGER = 'Manager';

    public const KARYAWAN = 'Karyawan';

    /**
     * @var array<int, string>
     */
    public const PERMISSIONS = [
        'view-own-attendance',
        'view-team-attendance',
        'view-all-attendance',
        'view-own-payroll',
        'request-leave',
        'approve-leave',
        'request-special',
        'approve-special',
        'manage-branches',
        'manage-users',
        'manage-job-tools',
        'view-reports',
        'export-reports',
        // Sengaja tidak di-assign ke role mana pun: hanya Super Admin (yang
        // lolos lewat Gate::before) yang boleh membuka jejak audit.
        'view-activity-log',
        'manage-payroll',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // Super Admin sengaja tidak diberi permission eksplisit; bypass-nya
        // ditangani Gate::before di AuthServiceProvider.
        Role::findOrCreate(self::SUPER_ADMIN, 'web');

        Role::findOrCreate(self::HR, 'web')->syncPermissions([
            'view-own-attendance',
            'view-team-attendance',
            'view-all-attendance',
            'view-own-payroll',
            'request-leave',
            'approve-leave',
            'request-special',
            'approve-special',
            'manage-branches',
            'manage-users',
            'view-reports',
            'export-reports',
            'manage-payroll',
        ]);

        Role::findOrCreate(self::MANAGER, 'web')->syncPermissions([
            'view-own-attendance',
            'view-team-attendance',
            'view-own-payroll',
            'request-leave',
            'approve-leave',
            'request-special',
            'approve-special',
            // Manager yang menentukan tools kerja timnya — bukan HR, dan tidak
            // pernah karyawan sendiri (mencegah input tool di luar pekerjaan).
            'manage-job-tools',
            'view-reports',
        ]);

        Role::findOrCreate(self::KARYAWAN, 'web')->syncPermissions([
            'view-own-attendance',
            'view-own-payroll',
            'request-leave',
            'request-special',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
