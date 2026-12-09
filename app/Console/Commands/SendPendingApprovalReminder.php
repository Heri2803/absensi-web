<?php

namespace App\Console\Commands;

use App\Enums\RequestStatus;
use App\Models\LeaveRequest;
use App\Models\SpecialRequest;
use App\Models\User;
use App\Notifications\PendingApprovalReminder;
use Illuminate\Console\Command;

class SendPendingApprovalReminder extends Command
{
    protected $signature = 'absensi:reminder-approval';

    protected $description = 'Mengingatkan approver tentang pengajuan yang lama menggantung';

    public function handle(): int
    {
        $batas = now()->subHours(config('absensi.notifications.pending_approval_reminder_hours'));
        $terkirim = 0;

        User::active()->chunkById(100, function ($users) use ($batas, &$terkirim) {
            foreach ($users as $approver) {
                if (! $approver->can('approve-leave') && ! $approver->can('approve-special')) {
                    continue;
                }

                // Cakupannya sama dengan halaman persetujuan: HR melihat semua,
                // atasan hanya bawahannya. Pengajuan sendiri tidak dihitung.
                $scope = function ($query) use ($approver) {
                    $query->where('user_id', '!=', $approver->id);

                    if (! $approver->can('view-all-attendance')) {
                        $query->whereIn('user_id', $approver->subordinates()->pluck('id'));
                    }
                };

                $cuti = LeaveRequest::where('status', RequestStatus::Pending)
                    ->where('created_at', '<=', $batas)
                    ->where($scope);

                $khusus = SpecialRequest::where('status', RequestStatus::Pending)
                    ->where('created_at', '<=', $batas)
                    ->where($scope);

                $jumlahCuti = $approver->can('approve-leave') ? (clone $cuti)->count() : 0;
                $jumlahKhusus = $approver->can('approve-special') ? (clone $khusus)->count() : 0;

                if ($jumlahCuti === 0 && $jumlahKhusus === 0) {
                    continue;
                }

                $terlama = collect([
                    $jumlahCuti > 0 ? (clone $cuti)->min('created_at') : null,
                    $jumlahKhusus > 0 ? (clone $khusus)->min('created_at') : null,
                ])->filter()->min();

                $approver->notify(new PendingApprovalReminder(
                    $jumlahCuti,
                    $jumlahKhusus,
                    (int) now()->diffInHours($terlama)
                ));

                $terkirim++;
            }
        });

        $this->info("Pengingat persetujuan dikirim ke {$terkirim} approver.");

        return self::SUCCESS;
    }
}
