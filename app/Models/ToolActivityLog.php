<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ToolActivityLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'job_tool_mapping_id',
        'domain',
        'tanggal',
        'waktu_mulai',
        'waktu_selesai',
        'durasi_detik',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'waktu_mulai' => 'datetime',
        'waktu_selesai' => 'datetime',
        'durasi_detik' => 'integer',
    ];

    // ---------------------------------------------------------------- Relasi

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function toolMapping(): BelongsTo
    {
        return $this->belongsTo(JobToolMapping::class, 'job_tool_mapping_id');
    }

    // ----------------------------------------------------------------- Scope

    public function scopeOnDate(Builder $query, string $tanggal): Builder
    {
        return $query->whereDate('tanggal', $tanggal);
    }

    /**
     * Domain yang tercatat tapi belum dipetakan ke tool mana pun — bahan buat
     * HR menambah mapping baru.
     */
    public function scopeUnmapped(Builder $query): Builder
    {
        return $query->whereNull('job_tool_mapping_id');
    }

    // ---------------------------------------------------------------- Helper

    public function durasiMenit(): int
    {
        return intdiv($this->durasi_detik, 60);
    }
}
