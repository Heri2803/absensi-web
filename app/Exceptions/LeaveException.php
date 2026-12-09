<?php

namespace App\Exceptions;

use Exception;

class LeaveException extends Exception
{
    public static function noWorkSchedule(): self
    {
        return new self('Jadwal kerja belum diatur untuk cabang Anda. Hubungi HR.');
    }

    public static function noWorkingDays(): self
    {
        return new self('Rentang tanggal yang dipilih tidak mengandung hari kerja.');
    }

    public static function insufficientBalance(int $diminta, int $sisa): self
    {
        return new self("Saldo cuti tidak mencukupi: mengajukan {$diminta} hari, sisa {$sisa} hari.");
    }

    public static function noBalanceRecord(int $tahun): self
    {
        return new self("Saldo cuti tahun {$tahun} belum dibuat. Hubungi HR.");
    }

    public static function overlapping(): self
    {
        return new self('Rentang tanggal ini bertabrakan dengan pengajuan Anda yang lain.');
    }

    public static function alreadyFinalised(): self
    {
        return new self('Pengajuan ini sudah diproses dan tidak bisa diubah lagi.');
    }

    public static function notApproved(): self
    {
        return new self('Hanya pengajuan yang sudah disetujui yang bisa dibatalkan di sini.');
    }
}
