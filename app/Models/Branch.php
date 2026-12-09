<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    /**
     * Batas radius geofence yang boleh diinput HR. Di bawah 20 m akurasi GPS
     * ponsel biasa sudah tidak reliable; di atas 500 m geofence kehilangan makna.
     */
    public const RADIUS_MIN = 20;

    public const RADIUS_MAX = 500;

    protected $fillable = [
        'nama_cabang',
        'kode',
        'alamat',
        'latitude',
        'longitude',
        'radius_meter',
        'is_active',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'radius_meter' => 'integer',
        'is_active' => 'boolean',
    ];

    // ---------------------------------------------------------------- Relasi

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function workSchedules(): HasMany
    {
        return $this->hasMany(WorkSchedule::class);
    }

    public function specialRequests(): HasMany
    {
        return $this->hasMany(SpecialRequest::class);
    }

    // ----------------------------------------------------------------- Scope

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    // -------------------------------------------------------------- Audit log

    protected function describeActivity(string $eloquentEvent): ?array
    {
        return match ($eloquentEvent) {
            'created' => ['event' => 'cabang-dibuat', 'description' => "Menambah cabang {$this->nama_cabang}"],
            'deleted' => ['event' => 'cabang-dihapus', 'description' => "Menghapus cabang {$this->nama_cabang}"],
            'updated' => $this->changedColumns() === [] ? null
                : ['event' => 'cabang-diubah', 'description' => "Mengubah cabang {$this->nama_cabang}"],
            default => null,
        };
    }
}
