<?php

namespace App\Enums;

enum PayrollComponentType: string
{
    case Earning = 'earning';
    case Deduction = 'deduction';

    public function label(): string
    {
        return match ($this) {
            self::Earning => 'Penerimaan',
            self::Deduction => 'Potongan',
        };
    }
}
