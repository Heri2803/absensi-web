<?php

namespace App\Exceptions;

use Exception;

class SpecialRequestException extends Exception
{
    public static function locationRequired(): self
    {
        return new self('Pengajuan visit harus menyertakan titik lokasi tujuan di peta.');
    }

    public static function hoursRequired(): self
    {
        return new self('Mode sebagian hari harus mengisi jam keluar dan jam kembali.');
    }

    public static function invalidHours(): self
    {
        return new self('Jam kembali harus setelah jam keluar.');
    }

    public static function overlappingSpecial(): self
    {
        return new self('Rentang tanggal ini bertabrakan dengan pengajuan khusus Anda yang lain.');
    }

    public static function overlappingLeave(): self
    {
        return new self('Rentang tanggal ini bertabrakan dengan pengajuan cuti/izin Anda.');
    }

    public static function noWorkingDays(): self
    {
        return new self('Rentang tanggal yang dipilih tidak mengandung hari kerja.');
    }

    public static function alreadyFinalised(): self
    {
        return new self('Pengajuan ini sudah diproses dan tidak bisa diubah lagi.');
    }

    public static function notApproved(): self
    {
        return new self('Hanya pengajuan yang sudah disetujui yang bisa ditarik.');
    }
}
