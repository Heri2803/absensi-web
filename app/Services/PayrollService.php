<?php

namespace App\Services;

use App\Enums\PayrollComponentMethod;
use App\Enums\PayrollComponentType;
use App\Enums\PayrollStatus;
use App\Exceptions\PayrollException;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\Payroll;
use App\Models\PayrollComponent;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Mesin penggajian berbasis komponen. Periode gaji bulan X berjalan dari tanggal
 * 26 bulan sebelumnya sampai 25 bulan X, dengan basis 26 hari kerja.
 *
 * Gaji Pokok  = round(gaji_pokok_penuh / 26 × pengali), pengali = min(26,
 *               hari_masuk + tanggal_merah_nasional_non_Minggu + cuti/izin/sakit_disetujui).
 * Tunjangan harian = rate × hari_masuk. Potongan telat & pulang cepat = rate ×
 * jumlah blok jam (dibulatkan ke atas per hari, nominal dari Pot Terlambat).
 * Ditransfer = penerimaan − potongan, dibulatkan ke Rp100 terdekat.
 */
class PayrollService
{
    public const BASIS_HARI = 26;

    public const ROUND_TO = 100;

    /**
     * Rentang periode gaji untuk (tahun, bulan): 26 bulan lalu → 25 bulan ini.
     *
     * @return array{0: CarbonInterface, 1: CarbonInterface} [mulai, selesai]
     */
    public function period(int $tahun, int $bulan): array
    {
        $mulai = Carbon::create($tahun, $bulan, 26)->subMonthNoOverflow()->startOfDay();
        $selesai = Carbon::create($tahun, $bulan, 25)->endOfDay();

        return [$mulai, $selesai];
    }

    /**
     * Periode gaji yang sedang berjalan pada tanggal tertentu (default hari ini).
     * Tanggal ≥ 26 masuk ke periode bulan berikutnya (periode X = 26 X-1 → 25 X).
     *
     * @return array{0: int, 1: int} [tahun, bulan]
     */
    public function currentPeriod(?CarbonInterface $on = null): array
    {
        $on = $on ? $on->copy() : Carbon::today();
        $ref = $on->day >= 26 ? $on->copy()->addMonthNoOverflow() : $on;

        return [$ref->year, $ref->month];
    }

    /**
     * Estimasi gaji berjalan (read-only, TIDAK disimpan) untuk periode berjalan,
     * dihitung dari awal periode sampai $sampai (default hari ini; tidak melewati
     * akhir periode). Hanya komponen otomatis — baris manual (THR, cicilan,
     * PPh21) belum termasuk karena diinput HR saat payroll final.
     *
     * @return array<string, mixed>
     */
    public function estimate(User $user, ?CarbonInterface $sampai = null): array
    {
        [$tahun, $bulan] = $this->currentPeriod($sampai);
        [$mulai, $selesai] = $this->period($tahun, $bulan);

        $hingga = $sampai ? $sampai->copy() : Carbon::today();
        $hingga = $hingga->greaterThan($selesai) ? $selesai->copy() : $hingga;
        $hingga = $hingga->lessThan($mulai) ? $mulai->copy() : $hingga;

        $metrics = $this->dayMetrics($user, $mulai, $hingga->copy()->endOfDay());
        $items = $this->buildAutoItems($user, $metrics);

        $penerimaan = 0;
        $potongan = 0;
        foreach ($items as $item) {
            if ($item['tipe'] === PayrollComponentType::Earning->value) {
                $penerimaan += (int) $item['jumlah'];
            } else {
                $potongan += (int) $item['jumlah'];
            }
        }
        $net = $penerimaan - $potongan;

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'periode_mulai' => $mulai,
            'periode_selesai' => $selesai,
            'hitung_sampai' => $hingga,
            'hari_masuk' => $metrics['hari_masuk'],
            'hari_libur_dibayar' => $metrics['hari_libur_dibayar'],
            'hari_cuti_dibayar' => $metrics['hari_cuti_dibayar'],
            'blok_telat' => $metrics['blok_telat'],
            'blok_pulang_cepat' => $metrics['blok_pulang_cepat'],
            'items' => $items,
            'total_penerimaan' => $penerimaan,
            'total_potongan' => $potongan,
            'total_ditransfer' => (int) round($net / self::ROUND_TO) * self::ROUND_TO,
        ];
    }

    /**
     * Generate/regenerate draft payroll seluruh karyawan aktif untuk periode.
     *
     * @return int jumlah payroll yang ditulis
     */
    public function generatePeriod(int $tahun, int $bulan, ?User $by = null): int
    {
        $count = 0;

        foreach (User::active()->orderBy('name')->get() as $user) {
            try {
                $this->generateFor($user, $tahun, $bulan, $by);
                $count++;
            } catch (PayrollException) {
                // Lewati payroll yang sudah final/dibayar — tidak diregenerate.
            }
        }

        return $count;
    }

    /**
     * Generate/regenerate draft payroll satu karyawan. Baris manual (THR, cicilan,
     * PPh21) yang sudah diinput HR dipertahankan; hanya baris otomatis yang
     * dihitung ulang. Payroll yang sudah final/paid tidak boleh diregenerate.
     */
    public function generateFor(User $user, int $tahun, int $bulan, ?User $by = null): Payroll
    {
        [$mulai, $selesai] = $this->period($tahun, $bulan);

        $existing = Payroll::where('user_id', $user->id)
            ->forPeriod($tahun, $bulan)
            ->first();

        if ($existing && $existing->isLocked()) {
            throw PayrollException::locked();
        }

        $metrics = $this->dayMetrics($user, $mulai, $selesai);

        return DB::transaction(function () use ($user, $tahun, $bulan, $mulai, $selesai, $by, $existing, $metrics) {
            $payroll = $existing ?? new Payroll([
                'user_id' => $user->id,
                'tahun' => $tahun,
                'bulan' => $bulan,
            ]);

            $payroll->fill([
                'periode_mulai' => $mulai->toDateString(),
                'periode_selesai' => $selesai->toDateString(),
                'basis_hari' => self::BASIS_HARI,
                'gaji_pokok_penuh' => (int) ($user->gaji_pokok ?? 0),
                'hari_masuk' => $metrics['hari_masuk'],
                'hari_libur_dibayar' => $metrics['hari_libur_dibayar'],
                'hari_cuti_dibayar' => $metrics['hari_cuti_dibayar'],
                'status' => PayrollStatus::Draft,
                'generated_by' => $by?->id,
                'generated_at' => now(),
            ]);
            $payroll->save();

            // Hanya baris otomatis yang dihitung ulang; baris manual dijaga.
            $payroll->items()
                ->whereHas('component', fn ($q) => $q->where('metode', '!=', PayrollComponentMethod::Manual->value))
                ->delete();

            foreach ($this->buildAutoItems($user, $metrics) as $item) {
                $payroll->items()->create($item);
            }

            $this->recomputeTotals($payroll);

            return $payroll->fresh('items');
        });
    }

    /**
     * Metrik hari dalam periode. Set tanggal dibuat disjoin agar hadir di hari
     * libur (via grant) tidak dihitung dobel.
     *
     * @return array{hari_masuk:int, hari_libur_dibayar:int, hari_cuti_dibayar:int, blok_telat:int, blok_pulang_cepat:int}
     */
    public function dayMetrics(User $user, CarbonInterface $mulai, CarbonInterface $selesai): array
    {
        $rows = Attendance::where('user_id', $user->id)
            ->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])
            ->get(['tanggal', 'waktu_in', 'status', 'late_minutes', 'early_leave_minutes']);

        // pluck() → base Collection (map() pada Eloquent Collection akan tetap
        // mengembalikan Eloquent Collection sehingga unique()/diff() rusak).
        $presentDates = $rows->filter(fn ($r) => $r->waktu_in !== null)
            ->pluck('tanggal')->map(fn ($d) => $d->toDateString())->unique();

        $leaveDates = $rows->filter(fn ($r) => in_array($r->status->value, ['cuti', 'izin'], true))
            ->pluck('tanggal')->map(fn ($d) => $d->toDateString())->unique();

        // Potongan telat & pulang cepat berlaku per blok jam, dibulatkan KE ATAS
        // per hari lalu dijumlah (satu baris = satu hari; unik user+tanggal).
        $blokTelat = (int) $rows->sum(fn ($r) => (int) ceil(((int) $r->late_minutes) / 60));
        $blokPulangCepat = (int) $rows->sum(fn ($r) => (int) ceil(((int) $r->early_leave_minutes) / 60));

        // Tanggal merah nasional bukan-Minggu, bukan cuti bersama (di perusahaan
        // ini cuti bersama tetap masuk). Kurangi yang bertabrakan dengan hadir/cuti.
        $holidayDates = Holiday::whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])
            ->where('is_cuti_bersama', false)
            ->get(['tanggal'])
            ->reject(fn ($h) => $h->tanggal->isSunday())
            ->pluck('tanggal')->map(fn ($d) => $d->toDateString())->unique()
            ->diff($presentDates)
            ->diff($leaveDates);

        return [
            'hari_masuk' => $presentDates->count(),
            'hari_libur_dibayar' => $holidayDates->count(),
            'hari_cuti_dibayar' => $leaveDates->diff($presentDates)->count(),
            'blok_telat' => $blokTelat,
            'blok_pulang_cepat' => $blokPulangCepat,
        ];
    }

    /**
     * Baris-baris otomatis (prorata_pokok, per_hari_masuk, per_kejadian, tetap).
     * Baris manual tidak dibuat di sini — diinput HR.
     *
     * @param  array{hari_masuk:int, hari_libur_dibayar:int, hari_cuti_dibayar:int, blok_telat:int, blok_pulang_cepat:int}  $metrics
     * @return array<int, array<string, mixed>>
     */
    private function buildAutoItems(User $user, array $metrics): array
    {
        $pengali = min(
            $metrics['hari_masuk'] + $metrics['hari_libur_dibayar'] + $metrics['hari_cuti_dibayar'],
            self::BASIS_HARI
        );
        $gajiPokokPenuh = (int) ($user->gaji_pokok ?? 0);

        // Nominal/override per karyawan (enrollment), di-key by component id.
        $pivots = $user->payrollComponents()->get()->keyBy('id');

        $components = PayrollComponent::active()->ordered()->get();

        // Nominal telat/pulang cepat = satu sumber (komponen Pot Terlambat).
        // Pulang cepat memakai nominal yang sama, bukan rate komponennya sendiri.
        $lateComponent = $components->firstWhere('code', 'pot_terlambat');
        $lateRate = $lateComponent ? $this->rateFor($lateComponent, $pivots->get($lateComponent->id)) : 0;

        $items = [];

        foreach ($components as $component) {
            $pivot = $pivots->get($component->id);

            $line = match ($component->metode) {
                PayrollComponentMethod::ProrataPokok => $this->lineProrata($component, $gajiPokokPenuh, $pengali),
                PayrollComponentMethod::PerHariMasuk => $this->linePerHari($component, $pivot, $metrics['hari_masuk']),
                PayrollComponentMethod::PerKejadian => $this->linePerKejadian($component, $pivot, $metrics['blok_telat']),
                PayrollComponentMethod::PerJam => $this->linePerJam(
                    $component,
                    $lateRate,
                    $component->code === 'pot_pulang_cepat' ? $metrics['blok_pulang_cepat'] : $metrics['blok_telat'],
                ),
                PayrollComponentMethod::Tetap => $this->lineTetap($component, $pivot),
                PayrollComponentMethod::Manual => null,
            };

            if ($line !== null) {
                $items[] = $line;
            }
        }

        return $items;
    }

    /** @return array<string, mixed>|null */
    private function lineProrata(PayrollComponent $c, int $gajiPokokPenuh, int $pengali): ?array
    {
        if ($gajiPokokPenuh <= 0) {
            return null;
        }

        $jumlah = (int) round($gajiPokokPenuh * $pengali / self::BASIS_HARI);

        return $this->makeLine($c, null, null, $jumlah);
    }

    /** @return array<string, mixed>|null */
    private function linePerHari(PayrollComponent $c, $pivot, int $hariMasuk): ?array
    {
        $rate = $this->rateFor($c, $pivot);

        if ($rate <= 0 || $hariMasuk <= 0) {
            return null;
        }

        return $this->makeLine($c, $hariMasuk, $rate, $rate * $hariMasuk);
    }

    /** @return array<string, mixed>|null */
    private function linePerKejadian(PayrollComponent $c, $pivot, int $jumlah): ?array
    {
        $rate = $this->rateFor($c, $pivot);

        if ($rate <= 0 || $jumlah <= 0) {
            return null;
        }

        return $this->makeLine($c, $jumlah, $rate, $rate * $jumlah);
    }

    /**
     * Potongan per blok jam (telat/pulang cepat). $rate = nominal Pot Terlambat
     * (dipakai kedua baris); $blok = jumlah blok jam pada periode.
     *
     * @return array<string, mixed>|null
     */
    private function linePerJam(PayrollComponent $c, int $rate, int $blok): ?array
    {
        if ($rate <= 0 || $blok <= 0) {
            return null;
        }

        return $this->makeLine($c, $blok, $rate, $rate * $blok);
    }

    /** @return array<string, mixed>|null */
    private function lineTetap(PayrollComponent $c, $pivot): ?array
    {
        // Komponen tetap hanya berlaku bila karyawan terdaftar (punya pivot aktif).
        if ($pivot === null || ! $pivot->pivot->aktif) {
            return null;
        }

        $nominal = (int) ($pivot->pivot->nominal ?? $c->default_rate ?? 0);

        if ($nominal <= 0) {
            return null;
        }

        return $this->makeLine($c, null, null, $nominal);
    }

    private function rateFor(PayrollComponent $c, $pivot): int
    {
        return (int) ($pivot?->pivot->rate_override ?? $c->default_rate ?? 0);
    }

    /** @return array<string, mixed> */
    private function makeLine(PayrollComponent $c, ?int $qty, ?int $rate, int $jumlah): array
    {
        return [
            'payroll_component_id' => $c->id,
            'code' => $c->code,
            'nama' => $c->nama,
            'tipe' => $c->tipe->value,
            'rincian_qty' => $qty,
            'rincian_rate' => $rate,
            'jumlah' => $jumlah,
            'urutan' => $c->urutan,
        ];
    }

    /**
     * Menambah baris manual (THR/Bonus, Cicilan, PPh21, Overtime) ke draft.
     */
    public function addManualItem(Payroll $payroll, PayrollComponent $component, int $jumlah): void
    {
        if ($payroll->isLocked()) {
            throw PayrollException::locked();
        }

        $payroll->items()->updateOrCreate(
            ['payroll_component_id' => $component->id],
            [
                'code' => $component->code,
                'nama' => $component->nama,
                'tipe' => $component->tipe->value,
                'rincian_qty' => null,
                'rincian_rate' => null,
                'jumlah' => $jumlah,
                'urutan' => $component->urutan,
            ],
        );

        $this->recomputeTotals($payroll);
    }

    public function removeItem(Payroll $payroll, int $itemId): void
    {
        if ($payroll->isLocked()) {
            throw PayrollException::locked();
        }

        $payroll->items()->whereKey($itemId)->delete();

        $this->recomputeTotals($payroll);
    }

    /**
     * Hitung ulang total dari baris-baris yang ada; transfer dibulatkan ke Rp100.
     */
    public function recomputeTotals(Payroll $payroll): void
    {
        $items = $payroll->items()->get(['tipe', 'jumlah']);

        $penerimaan = (int) $items->where('tipe', PayrollComponentType::Earning)->sum('jumlah');
        $potongan = (int) $items->where('tipe', PayrollComponentType::Deduction)->sum('jumlah');
        $net = $penerimaan - $potongan;

        $payroll->update([
            'total_penerimaan' => $penerimaan,
            'total_potongan' => $potongan,
            'total_ditransfer' => (int) round($net / self::ROUND_TO) * self::ROUND_TO,
        ]);
    }

    /**
     * @param  User|null  $by  null = difinalkan otomatis oleh sistem (penjadwal).
     */
    public function finalize(Payroll $payroll, ?User $by = null): Payroll
    {
        if ($payroll->status !== PayrollStatus::Draft) {
            throw PayrollException::notDraft();
        }

        $payroll->update([
            'status' => PayrollStatus::Final,
            'approved_by' => $by?->id,
            'approved_at' => now(),
        ]);

        return $payroll->fresh();
    }

    public function markPaid(Payroll $payroll): Payroll
    {
        if ($payroll->status !== PayrollStatus::Final) {
            throw PayrollException::notFinal();
        }

        $payroll->update([
            'status' => PayrollStatus::Paid,
            'paid_at' => now(),
        ]);

        return $payroll->fresh();
    }

    /**
     * Buka kunci payroll final/dibayar kembali ke draft agar bisa dihitung ulang
     * (mis. koreksi gaji pokok yang salah input). Jejak persetujuan/pembayaran
     * dibersihkan karena angkanya akan berubah.
     */
    public function revertToDraft(Payroll $payroll): Payroll
    {
        if ($payroll->status === PayrollStatus::Draft) {
            throw PayrollException::alreadyDraft();
        }

        $payroll->update([
            'status' => PayrollStatus::Draft,
            'approved_by' => null,
            'approved_at' => null,
            'paid_at' => null,
        ]);

        return $payroll->fresh();
    }

    /**
     * Generate draft seluruh karyawan aktif untuk periode, lalu otomatis
     * finalkan yang di-flag auto_finalize_payroll. Dipakai penjadwal awal periode.
     *
     * @return array{generated: int, finalized: int}
     */
    public function generateAndAutoFinalize(int $tahun, int $bulan, ?User $by = null): array
    {
        $generated = 0;
        $finalized = 0;

        foreach (User::active()->orderBy('name')->get() as $user) {
            try {
                $payroll = $this->generateFor($user, $tahun, $bulan, $by);
                $generated++;

                if ($user->auto_finalize_payroll) {
                    $this->finalize($payroll, $by);
                    $finalized++;
                }
            } catch (PayrollException) {
                // Lewati yang sudah terkunci (mis. penjadwal dijalankan ulang).
            }
        }

        return ['generated' => $generated, 'finalized' => $finalized];
    }

    /**
     * Rekap payroll periode untuk tabel index.
     *
     * @return Collection<int, Payroll>
     */
    public function summary(int $tahun, int $bulan): Collection
    {
        return Payroll::with('user:id,name,jabatan')
            ->forPeriod($tahun, $bulan)
            ->join('users', 'users.id', '=', 'payrolls.user_id')
            ->orderBy('users.name')
            ->select('payrolls.*')
            ->get();
    }
}
