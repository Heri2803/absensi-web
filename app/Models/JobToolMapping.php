<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobToolMapping extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'user_id',
        'nama_tool',
        'url_domain',
        'icon',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ---------------------------------------------------------------- Relasi

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ToolActivityLog::class);
    }

    // ----------------------------------------------------------------- Scope

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Tool yang dipetakan khusus untuk user ini (per karyawan, M16).
     */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }

    /**
     * Normalisasi host: buang skema, port, dan prefix "www." agar cocok dengan
     * yang dikirim extension.
     */
    public static function normalizeDomain(string $value): string
    {
        $host = parse_url($value, PHP_URL_HOST) ?: $value;

        return preg_replace('/^www\./i', '', strtolower(trim($host)));
    }

    // -------------------------------------------------------------- Audit log

    protected function describeActivity(string $eloquentEvent): ?array
    {
        return match ($eloquentEvent) {
            'created' => ['event' => 'tool-dibuat', 'description' => "Menambah mapping tool {$this->nama_tool}"],
            'deleted' => ['event' => 'tool-dihapus', 'description' => "Menghapus mapping tool {$this->nama_tool}"],
            'updated' => $this->changedColumns() === [] ? null
                : ['event' => 'tool-diubah', 'description' => "Mengubah mapping tool {$this->nama_tool}"],
            default => null,
        };
    }
}
