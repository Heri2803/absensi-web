<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Enums\AttendanceType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'branch_id',
        'special_request_id',
        'tanggal',
        'type',
        'waktu_in',
        'foto_in_path',
        'lat_in',
        'lng_in',
        'accuracy_in_meter',
        'distance_in_meter',
        'ip_in',
        'waktu_kembali',
        'foto_kembali_path',
        'lat_kembali',
        'lng_kembali',
        'accuracy_kembali_meter',
        'distance_kembali_meter',
        'ip_kembali',
        'waktu_out',
        'foto_out_path',
        'lat_out',
        'lng_out',
        'accuracy_out_meter',
        'distance_out_meter',
        'ip_out',
        'status',
        'late_minutes',
        'early_leave_minutes',
        'work_minutes',
        'is_auto_checkout',
        'is_flagged',
        'flag_reason',
        'catatan',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'type' => AttendanceType::class,
        'status' => AttendanceStatus::class,
        'waktu_in' => 'datetime',
        'waktu_kembali' => 'datetime',
        'waktu_out' => 'datetime',
        'lat_in' => 'float',
        'lng_in' => 'float',
        'lat_kembali' => 'float',
        'lng_kembali' => 'float',
        'lat_out' => 'float',
        'lng_out' => 'float',
        'accuracy_in_meter' => 'float',
        'accuracy_kembali_meter' => 'float',
        'accuracy_out_meter' => 'float',
        'distance_in_meter' => 'integer',
        'distance_kembali_meter' => 'integer',
        'distance_out_meter' => 'integer',
        'late_minutes' => 'integer',
        'early_leave_minutes' => 'integer',
        'work_minutes' => 'integer',
        'is_auto_checkout' => 'boolean',
        'is_flagged' => 'boolean',
    ];

    // ---------------------------------------------------------------- Relasi

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function specialRequest(): BelongsTo
    {
        return $this->belongsTo(SpecialRequest::class);
    }

    // ----------------------------------------------------------------- Scope

    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('tanggal', today());
    }

    public function scopeForMonth(Builder $query, int $tahun, int $bulan): Builder
    {
        return $query->whereYear('tanggal', $tahun)->whereMonth('tanggal', $bulan);
    }

    public function scopeFlagged(Builder $query): Builder
    {
        return $query->where('is_flagged', true);
    }

    // ---------------------------------------------------------------- Helper

    public function hasCheckedIn(): bool
    {
        return $this->waktu_in !== null;
    }

    public function hasCheckedOut(): bool
    {
        return $this->waktu_out !== null;
    }

    public function hasReturned(): bool
    {
        return $this->waktu_kembali !== null;
    }

    /**
     * Durasi kerja siap tampil, mis. "8j 15m".
     */
    public function workDuration(): ?string
    {
        if ($this->work_minutes === null) {
            return null;
        }

        return self::formatMinutes((int) $this->work_minutes);
    }

    /**
     * Format menit ke bentuk "Xj Ym" (mis. 85 → "1j 25m"), sama seperti kolom
     * durasi. Dipakai juga untuk anotasi telat / pulang cepat.
     */
    public static function formatMinutes(int $minutes): string
    {
        return intdiv($minutes, 60).'j '.($minutes % 60).'m';
    }
}
