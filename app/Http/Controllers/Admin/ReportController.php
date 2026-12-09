<?php

namespace App\Http\Controllers\Admin;

use App\Exports\AttendanceExport;
use App\Exports\LeaveExport;
use App\Exports\ToolActivityExport;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\KopraExporter;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    /**
     * Jangkauan data mengikuti permission, konsisten dengan halaman lain:
     * view-all-attendance → semua; view-team-attendance → tim; selain itu diri
     * sendiri.
     *
     * @return array<int, int>|null
     */
    private function scopeIds(User $user): ?array
    {
        if ($user->can('view-all-attendance')) {
            return null;
        }

        if ($user->can('view-team-attendance')) {
            return [$user->id, ...$user->subordinates()->pluck('id')->all()];
        }

        return [$user->id];
    }

    public function attendance(Request $request): BinaryFileResponse
    {
        $this->authorize('export-reports');

        $data = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'bulan' => ['required', 'integer', 'between:1,12'],
        ]);

        $filename = "absensi-{$data['tahun']}-{$data['bulan']}.xlsx";

        return Excel::download(
            new AttendanceExport($data['tahun'], $data['bulan'], $this->scopeIds($request->user())),
            $filename
        );
    }

    public function leave(Request $request): BinaryFileResponse
    {
        $this->authorize('export-reports');

        $data = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
        ]);

        return Excel::download(
            new LeaveExport($data['tahun'], $this->scopeIds($request->user())),
            "rekap-cuti-{$data['tahun']}.xlsx"
        );
    }

    /**
     * Export gaji ke format template Bank Mandiri KOPRA (slip Final/Paid periode).
     */
    public function payrollKopra(Request $request, KopraExporter $exporter): BinaryFileResponse
    {
        $this->authorize('export-reports');

        $data = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'bulan' => ['required', 'integer', 'between:1,12'],
        ]);

        $path = $exporter->build($data['tahun'], $data['bulan']);

        return response()->download($path, "kopra-gaji-{$data['tahun']}-{$data['bulan']}.xlsx")
            ->deleteFileAfterSend();
    }

    public function toolActivity(Request $request): BinaryFileResponse
    {
        $this->authorize('export-reports');

        $data = $request->validate([
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        return Excel::download(
            new ToolActivityExport($data['tanggal_mulai'], $data['tanggal_selesai'], $this->scopeIds($request->user())),
            "aktivitas-tools-{$data['tanggal_mulai']}-sd-{$data['tanggal_selesai']}.xlsx"
        );
    }
}
