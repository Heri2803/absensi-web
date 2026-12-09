<?php

namespace App\Models;

use App\Enums\DurasiMode;
use App\Enums\RequestStatus;
use App\Enums\SpecialRequestType;
use App\Models\Concerns\LogsActivity;
use App\Services\GeofenceTarget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpecialRequest extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'user_id',
        'jenis',
        'durasi_mode',
        'jam_keluar',
        'jam_kembali',
        'branch_id',
        'lat',
        'lng',
        'radius_meter',
        'alamat',
        'tanggal_mulai',
        'tanggal_selesai',
        'alasan',
        'status',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected $casts = [
        'jenis' => SpecialRequestType::class,
        'durasi_mode' => DurasiMode::class,
        'status' => RequestStatus::class,
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'approved_at' => 'datetime',
        'lat' => 'float',
        'lng' => 'float',
        'radius_meter' => 'integer',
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

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // ----------------------------------------------------------------- Scope

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', RequestStatus::Pending);
    }

    /**
     * Pengajuan approved yang mencakup tanggal tertentu. Ini gerbang yang
     * dipakai AttendanceService sebelum mengizinkan absen WFH / visit.
     */
    public function scopeActiveOn(Builder $query, string $tanggal): Builder
    {
        return $query->where('status', RequestStatus::Approved)
            ->where('tanggal_mulai', '<=', $tanggal)
            ->where('tanggal_selesai', '>=', $tanggal);
    }

    public function scopeOverlapping(Builder $query, string $mulai, string $selesai): Builder
    {
        return $query->where('tanggal_mulai', '<=', $selesai)
            ->where('tanggal_selesai', '>=', $mulai);
    }

    // ---------------------------------------------------------------- Helper

    public function isPending(): bool
    {
        return $this->status === RequestStatus::Pending;
    }

    public function isFullDay(): bool
    {
        return $this->durasi_mode === DurasiMode::Sehari;
    }

    /**
     * Titik geofence lokasi visit (pin). Null untuk WFH atau bila belum diisi.
     */
    public function locationTarget(): ?GeofenceTarget
    {
        if ($this->lat === null || $this->lng === null) {
            return null;
        }

        return GeofenceTarget::coordinates(
            $this->lat,
            $this->lng,
            $this->radius_meter ?? 100,
            $this->alamat ?: 'Lokasi Visit',
        );
    }

    /**
     * Batas kembali (untuk mode sebagian) sebagai datetime pada tanggal absensi.
     */
    public function returnDeadlineOn(\Carbon\CarbonInterface $date): ?\Carbon\CarbonInterface
    {
        if ($this->durasi_mode !== DurasiMode::Sebagian || ! $this->jam_kembali) {
            return null;
        }

        return $date->copy()->setTimeFromTimeString($this->jam_kembali);
    }

    public function rangeLabel(): string
    {
        return $this->tanggal_mulai->translatedFormat('d M')
            .' – '.$this->tanggal_selesai->translatedFormat('d M Y');
    }

    // -------------------------------------------------------------- Audit log

    protected function describeActivity(string $eloquentEvent): ?array
    {
        if ($eloquentEvent === 'created') {
            return [
                'event' => 'khusus-diajukan',
                'description' => "Mengajukan {$this->jenis->label()} ({$this->rangeLabel()})",
            ];
        }

        if ($eloquentEvent === 'updated' && $this->wasChanged('status')) {
            $nama = $this->user?->name ?? 'karyawan';

            return match ($this->status) {
                RequestStatus::Approved => ['event' => 'khusus-disetujui', 'description' => "Menyetujui {$this->jenis->label()} {$nama} ({$this->rangeLabel()})"],
                RequestStatus::Rejected => ['event' => 'khusus-ditolak', 'description' => "Menolak {$this->jenis->label()} {$nama} ({$this->rangeLabel()})"],
                RequestStatus::Cancelled => ['event' => 'khusus-dibatalkan', 'description' => "Membatalkan {$this->jenis->label()} ({$this->rangeLabel()})"],
                default => null,
            };
        }

        return null;
    }
}
