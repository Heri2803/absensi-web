<?php

namespace App\Models;

use App\Enums\PayrollComponentType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris di slip. Identitas komponen (code/nama/tipe) di-snapshot agar slip
 * lama tak berubah walau katalog komponen diedit.
 */
class PayrollItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'payroll_id',
        'payroll_component_id',
        'code',
        'nama',
        'tipe',
        'rincian_qty',
        'rincian_rate',
        'jumlah',
        'urutan',
    ];

    protected $casts = [
        'tipe' => PayrollComponentType::class,
        'rincian_qty' => 'decimal:2',
        'rincian_rate' => 'integer',
        'jumlah' => 'integer',
        'urutan' => 'integer',
    ];

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class);
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(PayrollComponent::class, 'payroll_component_id');
    }

    /** Rincian siap tampil, mis. "26 × 11.000" (bila ada). */
    public function rincian(): ?string
    {
        if ($this->rincian_qty === null || $this->rincian_rate === null) {
            return null;
        }

        $qty = rtrim(rtrim(number_format((float) $this->rincian_qty, 2, ',', '.'), '0'), ',');

        return $qty.' × '.number_format($this->rincian_rate, 0, ',', '.');
    }
}
