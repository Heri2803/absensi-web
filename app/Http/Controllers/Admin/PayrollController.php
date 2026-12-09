<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PayrollComponentType;
use App\Enums\PayrollStatus;
use App\Http\Controllers\Controller;
use App\Models\Payroll;
use Illuminate\View\View;

class PayrollController extends Controller
{
    /**
     * Halaman cetak slip gaji untuk HR/admin (semua karyawan). Print-friendly,
     * tanpa layout aplikasi. Simpan sebagai PDF lewat dialog cetak browser.
     */
    public function slip(Payroll $payroll): View
    {
        $this->authorize('manage-payroll');

        return $this->renderSlip($payroll);
    }

    /**
     * Cetak slip milik karyawan sendiri: hanya payroll miliknya yang sudah
     * difinalkan (final/paid). Tidak bisa melihat slip orang lain / draft.
     */
    public function mySlip(Payroll $payroll): View
    {
        $this->authorize('view-own-payroll');

        abort_unless(
            $payroll->user_id === auth()->id()
                && in_array($payroll->status, [PayrollStatus::Final, PayrollStatus::Paid], true),
            403
        );

        return $this->renderSlip($payroll);
    }

    private function renderSlip(Payroll $payroll): View
    {
        $payroll->load('user', 'items');

        $earnings = $payroll->items->where('tipe', PayrollComponentType::Earning)->sortBy('urutan');
        $deductions = $payroll->items->where('tipe', PayrollComponentType::Deduction)->sortBy('urutan');

        return view('admin.payroll-slip', compact('payroll', 'earnings', 'deductions'));
    }
}
