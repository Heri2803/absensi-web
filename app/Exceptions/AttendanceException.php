<?php

namespace App\Exceptions;

use App\Models\Branch;
use Exception;

/**
 * Pelanggaran aturan absensi. Pesannya sengaja ditulis untuk langsung
 * ditampilkan ke karyawan, bukan untuk log teknis.
 */
class AttendanceException extends Exception
{
    public static function alreadyCheckedIn(): self
    {
        return new self('Anda sudah melakukan absen masuk hari ini.');
    }

    public static function notCheckedIn(): self
    {
        return new self('Anda belum absen masuk hari ini.');
    }

    public static function alreadyCheckedOut(): self
    {
        return new self('Anda sudah melakukan absen pulang hari ini.');
    }

    public static function outsideGeofence(string $detail): self
    {
        return new self($detail);
    }

    public static function noApprovedRequest(string $jenis): self
    {
        return new self("Tidak ada pengajuan {$jenis} yang disetujui untuk hari ini.");
    }

    public static function noBranchAssigned(): self
    {
        return new self('Anda belum terdaftar di cabang mana pun. Hubungi HR.');
    }

    public static function visitLocationMissing(): self
    {
        return new self('Pengajuan visit belum punya titik lokasi. Hubungi HR.');
    }

    public static function returnNotApplicable(): self
    {
        return new self('Absen kembali hanya berlaku untuk visit sebagian hari yang sedang berjalan.');
    }

    public static function alreadyReturned(): self
    {
        return new self('Anda sudah melakukan absen kembali ke kantor hari ini.');
    }

    public static function branchInactive(Branch $branch): self
    {
        return new self("Cabang {$branch->nama_cabang} sedang nonaktif.");
    }

    public static function noWorkSchedule(): self
    {
        return new self('Jadwal kerja belum diatur. Hubungi HR sebelum melakukan absen.');
    }

    public static function notAWorkingDay(): self
    {
        return new self('Hari ini bukan hari kerja menurut jadwal Anda.');
    }

    public static function onHoliday(string $nama): self
    {
        return new self("Hari ini libur ({$nama}).");
    }

    public static function onApprovedLeave(): self
    {
        return new self('Anda sedang dalam masa cuti/izin yang disetujui.');
    }
}
