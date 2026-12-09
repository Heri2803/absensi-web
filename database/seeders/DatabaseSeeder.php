<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Urutan penting: role & permission harus ada sebelum user di-assign role,
     * dan cabang harus ada sebelum jadwal kerja maupun user yang merujuknya.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            BranchSeeder::class,
            WorkScheduleSeeder::class,
            HolidaySeeder::class,
            UserSeeder::class,
            JobToolMappingSeeder::class,
            PayrollComponentSeeder::class,
        ]);
    }
}
