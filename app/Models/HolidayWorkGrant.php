<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Izin masuk pada hari libur / hari non-kerja untuk user tertentu. Hanya user
 * yang punya grant di tanggal itu yang absennya dianggap sah — mencegah user
 * lain ikut absen di lokasi padahal sebenarnya libur.
 */
class HolidayWorkGrant extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'user_id',
        'tanggal',
        'granted_by',
        'alasan',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public static function existsFor(User $user, string $tanggal): bool
    {
        return static::where('user_id', $user->id)
            ->whereDate('tanggal', $tanggal)
            ->exists();
    }

    // -------------------------------------------------------------- Audit log

    protected function describeActivity(string $eloquentEvent): ?array
    {
        $nama = $this->user?->name ?? 'karyawan';
        $tgl = $this->tanggal instanceof \Carbon\CarbonInterface
            ? $this->tanggal->translatedFormat('d M Y')
            : (string) $this->tanggal;

        return match ($eloquentEvent) {
            'created' => ['event' => 'grant-libur-dibuat', 'description' => "Memberi izin masuk libur untuk {$nama} ({$tgl})"],
            'deleted' => ['event' => 'grant-libur-dihapus', 'description' => "Mencabut izin masuk libur {$nama} ({$tgl})"],
            default => null,
        };
    }
}
