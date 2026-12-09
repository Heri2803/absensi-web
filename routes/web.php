<?php

use App\Http\Controllers\AttendancePhotoController;
use App\Http\Controllers\LeaveAttachmentController;
use App\Http\Controllers\PushSubscriptionController;
use App\Livewire\Admin\BranchManager;
use App\Livewire\Admin\HolidayManager;
use App\Livewire\Admin\WorkScheduleManager;
use App\Livewire\Attendance\History as AttendanceHistory;
use App\Livewire\Attendance\Today as AttendanceToday;
use App\Livewire\Leave\LeaveApprovalList;
use App\Livewire\Leave\LeaveRequestForm;
use App\Livewire\Notifications\NotificationList;
use App\Livewire\SpecialRequest\SpecialApprovalList;
use App\Livewire\SpecialRequest\SpecialRequestForm;
use App\Livewire\ToolTracking\ActivityDashboard;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Halaman utama tidak menampilkan landing bawaan Laravel — sistem ini internal,
// jadi langsung ke login (atau ke dashboard kalau sesi masih aktif).
Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
})->name('home');

/*
 * Rute yang sengaja TIDAK digerbangi push.subscribed — kalau ikut digerbangi,
 * user yang belum berlangganan akan terjebak dalam pengalihan tanpa akhir.
 */
Route::middleware('auth')->group(function () {
    Route::view('aktivasi-notifikasi', 'push.activate')->name('push.activate');

    Route::post('push/subscribe', [PushSubscriptionController::class, 'store'])->name('push.subscribe');
    Route::delete('push/subscribe', [PushSubscriptionController::class, 'destroy'])->name('push.unsubscribe');

    Route::view('profile', 'profile')->name('profile');

    // Pencarian lokasi untuk peta (proxy Nominatim). Dipakai map-picker.js.
    Route::get('geocode', [\App\Http\Controllers\GeocodeController::class, 'search'])->name('geocode');
});

Route::get('dashboard', \App\Livewire\Dashboard\Overview::class)
    ->middleware(['auth', 'verified', 'push.subscribed'])
    ->name('dashboard');

Route::middleware(['auth', 'push.subscribed'])->group(function () {
    Route::get('absensi', AttendanceToday::class)->name('attendance.index');
    Route::get('absensi/riwayat', AttendanceHistory::class)->name('attendance.history');

    // Foto disajikan lewat controller, bukan disk publik — otorisasinya
    // diperiksa per permintaan oleh AttendancePolicy.
    Route::get('absensi/{attendance}/foto/{kind}', [AttendancePhotoController::class, 'show'])
        ->whereIn('kind', ['in', 'out'])
        ->name('attendance.photo');

    Route::get('cuti', LeaveRequestForm::class)->name('leave.index');
    Route::get('cuti/{leaveRequest}/lampiran', [LeaveAttachmentController::class, 'show'])
        ->name('leave.attachment');

    Route::get('persetujuan', LeaveApprovalList::class)
        ->middleware('permission:approve-leave')
        ->name('approval.index');

    Route::get('notifikasi', NotificationList::class)->name('notifications.index');

    Route::get('pengajuan-khusus', SpecialRequestForm::class)->name('special-request.index');
    Route::get('persetujuan-khusus', SpecialApprovalList::class)
        ->middleware('permission:approve-special')
        ->name('special-approval.index');

    // Slip gaji milik sendiri — karyawan hanya bisa melihat/mencetak slip-nya
    // sendiri yang sudah difinalkan (otorisasi diperiksa di komponen/controller).
    Route::get('slip-gaji', \App\Livewire\Payroll\MyPayroll::class)->name('payslip.index');
    Route::get('slip-gaji/{payroll}', [\App\Http\Controllers\Admin\PayrollController::class, 'mySlip'])
        ->name('payslip.show');

    // Estimasi gaji berjalan milik sendiri — akses lolos hanya bila HR/SA
    // mengaktifkan estimasi_gaji_visible untuk karyawan (dicek di komponen).
    Route::get('estimasi-gaji', \App\Livewire\Payroll\RunningPayroll::class)->name('payroll.running');
});

/*
 * Administrasi organisasi. Jadwal kerja & hari libur ikut permission
 * `manage-branches` karena ketiganya satu domain: konfigurasi tempat dan waktu
 * kerja yang jadi acuan perhitungan absensi.
 */
Route::middleware(['auth', 'push.subscribed', 'permission:manage-branches'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('cabang', BranchManager::class)->name('branches');
        Route::get('jadwal-kerja', WorkScheduleManager::class)->name('work-schedules');
        Route::get('hari-libur', HolidayManager::class)->name('holidays');
    });

Route::get('admin/karyawan', \App\Livewire\Admin\UserManager::class)
    ->middleware(['auth', 'push.subscribed', 'permission:manage-users'])
    ->name('admin.users');

/*
 * Laporan. Halaman indeks butuh view-reports; unduhan Excel butuh
 * export-reports (dicek ulang di controller).
 */
Route::middleware(['auth', 'push.subscribed', 'permission:view-reports'])
    ->prefix('laporan')
    ->name('report.')
    ->group(function () {
        Route::get('/', \App\Livewire\Reports\ReportIndex::class)->name('index');
        Route::get('absensi', [\App\Http\Controllers\Admin\ReportController::class, 'attendance'])->name('attendance');
        Route::get('cuti', [\App\Http\Controllers\Admin\ReportController::class, 'leave'])->name('leave');
        Route::get('gaji-kopra', [\App\Http\Controllers\Admin\ReportController::class, 'payrollKopra'])->name('payroll-kopra');
        Route::get('aktivitas-tools', [\App\Http\Controllers\Admin\ReportController::class, 'toolActivity'])->name('tool-activity');
    });

/*
 * Aktivitas tools. Mapping ikut permission manage-job-tools (administrasi),
 * dashboard-nya ikut view-reports (bisa dilihat manager untuk timnya).
 */
Route::middleware(['auth', 'push.subscribed'])->group(function () {
    Route::get('admin/job-tools', \App\Livewire\Admin\JobToolMappingManager::class)
        ->middleware('permission:manage-job-tools')
        ->name('admin.job-tools');

    Route::get('aktivitas-tools', ActivityDashboard::class)
        ->middleware('permission:view-reports')
        ->name('tool-activity.index');

    // Jejak audit lintas role — hanya Super Admin (lolos lewat Gate::before).
    Route::get('admin/log-aktivitas', \App\Livewire\Admin\ActivityLogViewer::class)
        ->middleware('permission:view-activity-log')
        ->name('admin.activity-log');

    // Penggajian — HR & Super Admin.
    Route::middleware('permission:manage-payroll')->group(function () {
        Route::get('admin/gaji', \App\Livewire\Admin\PayrollManager::class)->name('admin.payroll');
        // Rute statik didaftarkan sebelum wildcard {payroll} agar tidak tertangkap.
        Route::get('admin/gaji/komponen', \App\Livewire\Admin\EmployeeComponentManager::class)->name('admin.payroll.components');
        Route::get('admin/gaji/tarif', \App\Livewire\Admin\PayrollRateManager::class)->name('admin.payroll.rates');
        Route::get('admin/gaji/estimasi', \App\Livewire\Admin\RunningPayrollMonitor::class)->name('admin.payroll.running');
        Route::get('admin/gaji/{payroll}', \App\Livewire\Admin\PayrollDetail::class)->name('admin.payroll.detail');
        Route::get('admin/gaji/{payroll}/slip', [\App\Http\Controllers\Admin\PayrollController::class, 'slip'])
            ->name('admin.payroll.slip');

        // Monitoring gaji per karyawan (ditautkan dari Manajemen Karyawan).
        Route::get('admin/karyawan/{user}/gaji', \App\Livewire\Admin\EmployeePayroll::class)->name('admin.users.payroll');
    });

    // Izin masuk hari libur — HR & Super Admin (manage-branches).
    Route::get('admin/izin-libur', \App\Livewire\Admin\HolidayWorkGrantManager::class)
        ->middleware('permission:manage-branches')
        ->name('admin.holiday-grants');
});

require __DIR__.'/auth.php';
