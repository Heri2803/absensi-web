<?php

namespace App\Providers;

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Ability personal karyawan yang SENGAJA tidak diborong Super Admin lewat
     * Gate::before. Super Admin adalah akun sistem: ia tidak melakukan absensi,
     * tidak mengajukan cuti, dan tidak mengajukan pengajuan khusus untuk dirinya
     * sendiri — jadi menu & widget terkait ikut tersembunyi otomatis karena
     * filternya berbasis permission ini.
     *
     * @var array<int, string>
     */
    public const PERSONAL_ABILITIES = [
        'view-own-attendance',
        'view-own-payroll',
        'request-leave',
        'request-special',
    ];

    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        \App\Models\Attendance::class => \App\Policies\AttendancePolicy::class,
        \App\Models\LeaveRequest::class => \App\Policies\LeaveRequestPolicy::class,
        \App\Models\SpecialRequest::class => \App\Policies\SpecialRequestPolicy::class,
        \App\Models\User::class => \App\Policies\UserPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Super Admin lolos semua cek otorisasi tanpa perlu di-assign satu per
        // satu. Mengembalikan null (bukan false) agar role lain tetap dievaluasi
        // secara normal oleh Spatie.
        //
        // Pengecualian: ability personal karyawan tidak diborong — untuk itu
        // Super Admin dievaluasi normal (dan karena tak punya permission-nya,
        // hasilnya false), sehingga fitur absen/cuti/pengajuan pribadi tak
        // muncul untuk akun sistem.
        Gate::before(function ($user, $ability) {
            if (in_array($ability, self::PERSONAL_ABILITIES, true)) {
                return null;
            }

            return $user->hasRole(RolePermissionSeeder::SUPER_ADMIN) ? true : null;
        });
    }
}
