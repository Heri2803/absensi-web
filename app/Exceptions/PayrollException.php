<?php

namespace App\Exceptions;

use Exception;

class PayrollException extends Exception
{
    public static function locked(): self
    {
        return new self('Payroll ini sudah final/dibayar dan tidak bisa diubah lagi.');
    }

    public static function notDraft(): self
    {
        return new self('Hanya payroll berstatus draft yang bisa difinalkan.');
    }

    public static function notFinal(): self
    {
        return new self('Hanya payroll berstatus final yang bisa ditandai dibayar.');
    }

    public static function alreadyDraft(): self
    {
        return new self('Payroll ini sudah berstatus draft.');
    }
}
