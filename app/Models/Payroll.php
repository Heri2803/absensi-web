<?php

namespace App\Models;

use App\Enums\PayrollStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Header slip gaji per karyawan per periode. Snapshot: sekali final, angka tidak
 * berubah walau gaji pokok / rate diubah kemudian.
 */
class Payroll extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'tahun',
        'bulan',
        'periode_mulai',
        'periode_selesai',
        'basis_hari',
        'gaji_pokok_penuh',
        'hari_masuk',
        'hari_libur_dibayar',
        'hari_cuti_dibayar',
        'total_penerimaan',
        'total_potongan',
        'total_ditransfer',
        'status',
        'catatan',
        'generated_by',
        'generated_at',
        'approved_by',
        'approved_at',
        'paid_at',
    ];

    protected $casts = [
        'periode_mulai' => 'date',
        'periode_selesai' => 'date',
        'basis_hari' => 'integer',
        'gaji_pokok_penuh' => 'integer',
        'hari_masuk' => 'integer',
        'hari_libur_dibayar' => 'integer',
        'hari_cuti_dibayar' => 'integer',
        'total_penerimaan' => 'integer',
        'total_potongan' => 'integer',
        'total_ditransfer' => 'integer',
        'status' => PayrollStatus::class,
        'generated_at' => 'datetime',
        'approved_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    // ---------------------------------------------------------------- Relasi

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayrollItem::class)->orderBy('urutan');
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // ---------------------------------------------------------------- Scope

    public function scopeForPeriod(Builder $query, int $tahun, int $bulan): Builder
    {
        return $query->where('tahun', $tahun)->where('bulan', $bulan);
    }

    // ---------------------------------------------------------------- Helper

    /**
     * Jumlah hari yang dipakai mengalikan tarif harian gaji pokok, di-cap pada
     * basis (26): hari masuk + tanggal merah + cuti/izin/sakit yang disetujui.
     */
    public function pengaliPokok(): int
    {
        return min(
            $this->hari_masuk + $this->hari_libur_dibayar + $this->hari_cuti_dibayar,
            $this->basis_hari
        );
    }

    /** Terkunci: hanya draft yang boleh diregenerate/diedit. */
    public function isLocked(): bool
    {
        return $this->status->isLocked();
    }
}
