<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Jejak audit lintas role. Ditulis lewat trait LogsActivity (CRUD master data
 * & pengajuan), listener auth (login/logout), dan panggilan eksplisit di
 * AttendanceService. Hanya dibaca oleh Super Admin.
 */
class ActivityLog extends Model
{
    use HasFactory;

    /** Tidak ada updated_at — log bersifat append-only. */
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'event',
        'description',
        'subject_type',
        'subject_id',
        'properties',
        'ip_address',
    ];

    protected $casts = [
        'properties' => 'array',
    ];

    // ---------------------------------------------------------------- Relasi

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    // ----------------------------------------------------------------- Scope

    public function scopeForEvent(Builder $query, string $event): Builder
    {
        return $query->where('event', $event);
    }

    // ----------------------------------------------------------------- Tulis

    /**
     * Mencatat satu kejadian. Pelaku diambil dari user yang login (NULL bila
     * dijalankan dari konsol/tanpa sesi).
     *
     * @param  array<string, mixed>  $properties
     */
    public static function record(string $event, string $description, ?Model $subject = null, array $properties = []): self
    {
        return static::create([
            'user_id' => Auth::id(),
            'event' => $event,
            'description' => $description,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => App::runningInConsole() ? null : Request::ip(),
        ]);
    }
}
