<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\LeaveBalance;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $jkt = Branch::where('kode', 'JKT')->firstOrFail();
        $bdg = Branch::where('kode', 'BDG')->firstOrFail();

        $admin = $this->createUser([
            'nip' => 'URB-SA-001',
            'name' => 'Super Admin',
            'email' => 'admin@absensi.test',
            'jabatan' => 'System Administrator',
            'branch_id' => $jkt->id,
            'gaji_pokok' => 15_000_000,
        ], RolePermissionSeeder::SUPER_ADMIN);

        $hr = $this->createUser([
            'nip' => 'URB-HR-001',
            'name' => 'Rina Kartika',
            'email' => 'hr@absensi.test',
            'jabatan' => 'HR Manager',
            'branch_id' => $jkt->id,
            'supervisor_id' => $admin->id,
            'gaji_pokok' => 9_000_000,
        ], RolePermissionSeeder::HR);

        $manager = $this->createUser([
            'nip' => 'URB-MGR-001',
            'name' => 'Budi Santoso',
            'email' => 'manager@absensi.test',
            'jabatan' => 'Marketing Manager',
            'branch_id' => $jkt->id,
            'supervisor_id' => $admin->id,
            'gaji_pokok' => 10_000_000,
        ], RolePermissionSeeder::MANAGER);

        $staff = [
            ['nip' => 'URB-KRY-001', 'name' => 'Dewi Lestari', 'email' => 'dewi@absensi.test', 'jabatan' => 'Social Media Specialist', 'branch_id' => $jkt->id, 'gaji_pokok' => 5_000_000],
            ['nip' => 'URB-KRY-002', 'name' => 'Agus Prakoso', 'email' => 'agus@absensi.test', 'jabatan' => 'Performance Marketing', 'branch_id' => $jkt->id, 'gaji_pokok' => 5_500_000],
            ['nip' => 'URB-KRY-003', 'name' => 'Siti Nurhaliza', 'email' => 'siti@absensi.test', 'jabatan' => 'Content Writer', 'branch_id' => $bdg->id, 'gaji_pokok' => 4_500_000],
        ];

        foreach ($staff as $data) {
            $this->createUser(
                $data + ['supervisor_id' => $manager->id],
                RolePermissionSeeder::KARYAWAN
            );
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createUser(array $attributes, string $role): User
    {
        $user = User::updateOrCreate(
            ['email' => $attributes['email']],
            $attributes + [
                // Dicast 'hashed' oleh model, jadi tidak perlu Hash::make manual.
                'password' => 'password',
                'email_verified_at' => now(),
                // Sudah > 1 tahun kerja → berhak jatah cuti penuh (demo M12).
                'joined_at' => now()->subYears(2),
                'is_active' => true,
            ]
        );

        $user->syncRoles([$role]);

        LeaveBalance::updateOrCreate(
            ['user_id' => $user->id, 'tahun' => now()->year],
            ['total_cuti' => 12, 'carried_over' => 0, 'terpakai' => 0]
        );

        return $user;
    }
}
