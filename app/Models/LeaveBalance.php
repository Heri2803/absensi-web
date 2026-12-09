<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveBalance extends Model
{
    use HasFactory;

    /**
     * `sisa` adalah stored generated column di MySQL — sengaja tidak fillable
     * supaya tidak ada kode yang mencoba menulisnya.
     */
    protected $fillable = [
        'user_id',
        'tahun',
        'total_cuti',
        'carried_over',
        'terpakai',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'total_cuti' => 'integer',
        'carried_over' => 'integer',
        'terpakai' => 'integer',
        'sisa' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hak(): int
    {
        return $this->total_cuti + $this->carried_over;
    }

    public function isLow(int $threshold = 3): bool
    {
        return $this->sisa <= $threshold;
    }
}
