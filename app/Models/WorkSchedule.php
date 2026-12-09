<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkSchedule extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'nama',
        'branch_id',
        'jam_masuk',
        'jam_pulang',
        'toleransi_menit',
        'toleransi_pulang_menit',
        'hari_kerja',
        'is_active',
    ];

    protected $casts = [
        'toleransi_menit' => 'integer',
        'toleransi_pulang_menit' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * hari_kerja selalu dinormalkan ke array integer ISO (Senin=1 … Minggu=7).
     * Perlu karena checkbox form (Livewire) mengikat nilai sebagai string
     * ("6"), sementara isWorkingDay() membandingkan strict dengan integer
     * dayOfWeekIso — tanpa normalisasi, "6" !== 6 dan Sabtu dianggap libur.
     */
    protected function hariKerja(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => array_map('intval', json_decode($value ?? '[]', true) ?: []),
            set: fn (array $value) => json_encode(array_values(array_map('intval', $value))),
        );
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Jadwal cabang menang atas jadwal global. Mengembalikan null kalau HR
     * belum menyiapkan jadwal apa pun — pemanggil wajib menangani kasus ini.
     */
    public static function resolveFor(?int $branchId): ?self
    {
        return static::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->where('branch_id', $branchId)->orWhereNull('branch_id'))
            // branch_id NOT NULL diurutkan lebih dulu, jadi override cabang menang.
            ->orderByRaw('branch_id is null')
            ->first();
    }

    public function isWorkingDay(CarbonInterface $date): bool
    {
        return in_array($date->dayOfWeekIso, $this->hari_kerja ?? [], true);
    }

    /**
     * Batas akhir check-in sebelum dihitung telat (jam masuk + toleransi).
     */
    public function checkInDeadline(CarbonInterface $date): CarbonInterface
    {
        return $date->copy()
            ->setTimeFromTimeString($this->jam_masuk)
            ->addMinutes($this->toleransi_menit);
    }

    public function checkOutTime(CarbonInterface $date): CarbonInterface
    {
        return $date->copy()->setTimeFromTimeString($this->jam_pulang);
    }

    /**
     * Batas mulai dihitung pulang cepat (jam pulang − toleransi pulang).
     * Pulang setelah ambang ini tidak dihitung pulang cepat.
     */
    public function earlyLeaveThreshold(CarbonInterface $date): CarbonInterface
    {
        return $date->copy()
            ->setTimeFromTimeString($this->jam_pulang)
            ->subMinutes($this->toleransi_pulang_menit ?? 0);
    }

    // -------------------------------------------------------------- Audit log

    protected function describeActivity(string $eloquentEvent): ?array
    {
        return match ($eloquentEvent) {
            'created' => ['event' => 'jadwal-dibuat', 'description' => "Menambah jadwal kerja {$this->nama}"],
            'deleted' => ['event' => 'jadwal-dihapus', 'description' => "Menghapus jadwal kerja {$this->nama}"],
            'updated' => $this->changedColumns() === [] ? null
                : ['event' => 'jadwal-diubah', 'description' => "Mengubah jadwal kerja {$this->nama}"],
            default => null,
        };
    }
}
