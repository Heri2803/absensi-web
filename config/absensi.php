<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Notifikasi
    |--------------------------------------------------------------------------
    */

    'notifications' => [

        /*
         * Mail selalu ikut karena paling andal — push bisa gagal diam-diam
         * kalau perangkat mati, subscription kedaluwarsa, atau izin dicabut.
         * Database selalu ikut supaya ada jejak in-app.
         */
        'channels' => [
            'default' => ['database', 'mail'],

            // Notifikasi yang butuh perhatian segera juga dikirim via push.
            'urgent' => ['database', 'mail', 'webpush'],
        ],

        /*
         * Alert gagal geofence dibatasi satu kali per karyawan per hari.
         * Tanpa ini, satu orang yang mencoba absen sepuluh kali dari luar
         * radius akan membanjiri kotak masuk atasannya.
         */
        'geofence_alert_throttle_minutes' => 1440,

        // Saldo cuti dianggap "hampir habis" pada nilai ini ke bawah.
        'low_balance_threshold' => 3,

        // Pengajuan yang menunggu lebih lama dari ini diingatkan ke approver.
        'pending_approval_reminder_hours' => 24,
    ],

    /*
    |--------------------------------------------------------------------------
    | Web Push
    |--------------------------------------------------------------------------
    */

    'push' => [

        /*
         * Kalau true, user diarahkan ke halaman aktivasi notifikasi sampai
         * ada minimal satu subscription tersimpan.
         *
         * Dimatikan saat testing (lihat phpunit.xml) karena browser headless
         * tidak bisa memberi izin notifikasi.
         */
        'required' => (bool) env('PUSH_REQUIRED', true),
    ],

];
