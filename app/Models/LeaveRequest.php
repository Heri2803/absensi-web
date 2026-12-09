<?php

namespace App\Models;

use App\Enums\LeaveType;
use App\Enums\RequestStatus;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'user_id',
        'jenis',
        'tanggal_mulai',
        'tanggal_selesai',
        'total_hari',
        'alasan',
        'lampiran_path',
        'status',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected $casts = [
        'jenis' => LeaveType::class,
        'status' => RequestStatus::class,
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'approved_at' => 'datetime',
        'total_hari' => 'integer',
    ];

    // ---------------------------------------------------------------- Relasi

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', RequestStatus::Approved);
    }

    /**
     * Pengajuan yang rentang tanggalnya bersinggungan dengan rentang tertentu.
     * Dipakai untuk cek bentrok saat karyawan mengajukan cuti baru.
     */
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

    public function coversDate(string $tanggal): bool
    {
        return $tanggal >= $this->tanggal_mulai->toDateString()
            && $tanggal <= $this->tanggal_selesai->toDateString();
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
                'event' => 'cuti-diajukan',
                'description' => "Mengajukan {$this->jenis->label()} ({$this->rangeLabel()})",
            ];
        }

        if ($eloquentEvent === 'updated' && $this->wasChanged('status')) {
            $nama = $this->user?->name ?? 'karyawan';

            return match ($this->status) {
                RequestStatus::Approved => ['event' => 'cuti-disetujui', 'description' => "Menyetujui {$this->jenis->label()} {$nama} ({$this->rangeLabel()})"],
                RequestStatus::Rejected => ['event' => 'cuti-ditolak', 'description' => "Menolak {$this->jenis->label()} {$nama} ({$this->rangeLabel()})"],
                RequestStatus::Cancelled => ['event' => 'cuti-dibatalkan', 'description' => "Membatalkan {$this->jenis->label()} ({$this->rangeLabel()})"],
                default => null,
            };
        }

        return null;
    }
}
