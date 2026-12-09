<?php

namespace App\Models;

use App\Enums\PayrollComponentMethod;
use App\Enums\PayrollComponentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Katalog komponen gaji: satu baris = satu kemungkinan baris di slip.
 */
class PayrollComponent extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'nama',
        'tipe',
        'metode',
        'default_rate',
        'grup',
        'urutan',
        'aktif',
    ];

    protected $casts = [
        'tipe' => PayrollComponentType::class,
        'metode' => PayrollComponentMethod::class,
        'default_rate' => 'integer',
        'urutan' => 'integer',
        'aktif' => 'boolean',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['nominal', 'rate_override', 'aktif'])
            ->withTimestamps();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function scopeEarnings(Builder $query): Builder
    {
        return $query->where('tipe', PayrollComponentType::Earning->value);
    }

    public function scopeDeductions(Builder $query): Builder
    {
        return $query->where('tipe', PayrollComponentType::Deduction->value);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('urutan');
    }
}
