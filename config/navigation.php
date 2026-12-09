<?php

/*
|--------------------------------------------------------------------------
| Menu Navigasi
|--------------------------------------------------------------------------
|
| Item disaring oleh App\Support\Navigation:
|   - Item biasa tampil bila route-nya terdaftar DAN user punya permission-nya.
|     `permission` null = terbuka untuk semua user login.
|   - Grup (punya `children`) tampil sebagai dropdown, hanya bila minimal satu
|     anaknya lolos filter. Ini mencegah bar navigasi kepenuhan saat role admin
|     punya banyak menu — kalau semua didatarkan, tombol logout terdorong keluar
|     layar.
|
*/

return [

    'items' => [
        [
            'label' => 'Dashboard',
            'route' => 'dashboard',
            'permission' => null,
        ],
        [
            'label' => 'Absensi',
            'route' => 'attendance.index',
            'permission' => 'view-own-attendance',
        ],
        [
            'label' => 'Riwayat',
            'route' => 'attendance.history',
            // Dwifungsi: riwayat pribadi + tinjauan absensi manajerial. Tampil
            // bila punya salah satu ability lihat-absensi (termasuk Super Admin
            // lewat view-all), meski tak punya view-own-attendance.
            'permission' => ['view-own-attendance', 'view-team-attendance', 'view-all-attendance'],
        ],
        [
            'label' => 'Cuti & Izin',
            'route' => 'leave.index',
            'permission' => 'request-leave',
        ],
        [
            'label' => 'Pengajuan Khusus',
            'route' => 'special-request.index',
            'permission' => 'request-special',
        ],
        [
            'label' => 'Slip Gaji',
            'route' => 'payslip.index',
            'permission' => 'view-own-payroll',
        ],
        [
            'label' => 'Estimasi Gaji',
            'route' => 'payroll.running',
            'permission' => 'view-own-payroll',
            // Hanya muncul bila HR/SA mengaktifkan estimasi untuk karyawan ini.
            'flag' => 'estimasi_gaji_visible',
        ],

        // Notifikasi diakses lewat ikon lonceng, tidak dimasukkan ke menu.

        [
            'label' => 'Persetujuan',
            'children' => [
                [
                    'label' => 'Cuti & Izin',
                    'route' => 'approval.index',
                    'permission' => 'approve-leave',
                ],
                [
                    'label' => 'Pengajuan Khusus',
                    'route' => 'special-approval.index',
                    'permission' => 'approve-special',
                ],
            ],
        ],

        [
            'label' => 'Laporan',
            'children' => [
                [
                    'label' => 'Laporan & Export',
                    'route' => 'report.index',
                    'permission' => 'view-reports',
                ],
                [
                    'label' => 'Aktivitas Tools',
                    'route' => 'tool-activity.index',
                    'permission' => 'view-reports',
                ],
            ],
        ],

        [
            'label' => 'Kelola',
            'children' => [
                [
                    'label' => 'Karyawan',
                    'route' => 'admin.users',
                    'permission' => 'manage-users',
                ],
                [
                    'label' => 'Cabang',
                    'route' => 'admin.branches',
                    'permission' => 'manage-branches',
                ],
                [
                    'label' => 'Jadwal Kerja',
                    'route' => 'admin.work-schedules',
                    'permission' => 'manage-branches',
                ],
                [
                    'label' => 'Hari Libur',
                    'route' => 'admin.holidays',
                    'permission' => 'manage-branches',
                ],
                [
                    'label' => 'Izin Masuk Libur',
                    'route' => 'admin.holiday-grants',
                    'permission' => 'manage-branches',
                ],
                [
                    'label' => 'Mapping Tool',
                    'route' => 'admin.job-tools',
                    'permission' => 'manage-job-tools',
                ],
                [
                    'label' => 'Penggajian',
                    'route' => 'admin.payroll',
                    'permission' => 'manage-payroll',
                ],
                [
                    'label' => 'Estimasi Gaji Berjalan',
                    'route' => 'admin.payroll.running',
                    'permission' => 'manage-payroll',
                ],
                [
                    'label' => 'Komponen Gaji',
                    'route' => 'admin.payroll.components',
                    'permission' => 'manage-payroll',
                ],
                [
                    'label' => 'Tarif Komponen',
                    'route' => 'admin.payroll.rates',
                    'permission' => 'manage-payroll',
                ],
                [
                    'label' => 'Log Aktivitas',
                    'route' => 'admin.activity-log',
                    'permission' => 'view-activity-log',
                ],
            ],
        ],
    ],

];
