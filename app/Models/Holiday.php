<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'tanggal',
        'nama',
        'is_cuti_bersama',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'is_cuti_bersama' => 'boolean',
    ];

    public static function isHoliday(CarbonInterface $date): bool
    {
        return static::whereDate('tanggal', $date)->exists();
    }

    /**
     * Daftar tanggal libur dalam rentang, sebagai string Y-m-d agar murah
     * dipakai untuk lookup saat menghitung hari kerja efektif.
     *
     * @return array<int, string>
     */
    public static function datesBetween(CarbonInterface $start, CarbonInterface $end): array
    {
        return static::whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->pluck('tanggal')
            ->map(fn ($d) => $d->toDateString())
            ->all();
    }

    // -------------------------------------------------------------- Audit log

    protected function describeActivity(string $eloquentEvent): ?array
    {
        $tanggal = $this->tanggal instanceof CarbonInterface
            ? $this->tanggal->translatedFormat('d M Y')
            : (string) $this->tanggal;

        return match ($eloquentEvent) {
            'created' => ['event' => 'libur-dibuat', 'description' => "Menambah hari libur {$this->nama} ({$tanggal})"],
            'deleted' => ['event' => 'libur-dihapus', 'description' => "Menghapus hari libur {$this->nama} ({$tanggal})"],
            'updated' => $this->changedColumns() === [] ? null
                : ['event' => 'libur-diubah', 'description' => "Mengubah hari libur {$this->nama}"],
            default => null,
        };
    }
}
