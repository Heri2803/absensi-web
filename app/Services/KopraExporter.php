<?php

namespace App\Services;

use App\Enums\PayrollStatus;
use App\Models\Payroll;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Membangun file upload gaji dalam format template Bank Mandiri KOPRA (sheet
 * "INPUT TRANSACTION HERE" + referensi bank & picklist). Dibangun dari nol —
 * bukan memuat template asli — agar cepat dan tidak bergantung file eksternal.
 *
 * Baris record diambil dari payroll berstatus Final/Paid pada periode terpilih;
 * Amount = Total Ditransfer. Data bank per karyawan dari users.bank_code/no.
 */
class KopraExporter
{
    /** Kolom RECORD (baris 16) sesuai template KOPRA. */
    private const RECORD_HEADERS = [
        'A' => 'No.', 'B' => 'Transfer Method', 'C' => 'Destination Acc No.',
        'D' => 'Transfer Currency', 'E' => 'Transfer Amount', 'F' => 'Destination Acc Name',
        'G' => 'Destination Acc Address', 'H' => 'Destination Bank Code', 'I' => 'Charge Instruction',
        'J' => 'Transaction Reference', 'K' => 'Remark', 'L' => 'Beneficiary Notification E-mail',
        'M' => 'Remittance Code', 'N' => 'Remittance Information', 'O' => 'Sender to Receiver Code',
        'P' => 'Sender to Receiver Information', 'Q' => 'Purpose of Transaction', 'R' => 'Beneficiary Type',
        'S' => 'Does Beneficiary reside in Indonesia?', 'T' => 'Is Beneficiary a Citizen of Indonesia?',
        'U' => 'Is Remitter identical to Beneficiary?', 'V' => 'Is Remitter affiliated with Beneficiary?',
    ];

    private const FORMAT_HINTS = [
        'B' => 'X(9)', 'C' => 'X(35)', 'D' => 'X(3)', 'E' => 'X(18.2)', 'F' => 'X(70)', 'G' => 'X(105)',
        'H' => 'X(11)', 'I' => 'X(3)', 'J' => 'X(19)', 'K' => 'X(200)', 'L' => 'X(100)', 'M' => 'X(3)',
        'N' => 'X(140)', 'O' => 'X(3)', 'P' => 'X(140)', 'Q' => 'X(4)', 'R' => '1 to 3',
        'S' => 'Y or N', 'T' => 'Y or N', 'U' => 'Y or N', 'V' => 'Y or N',
    ];

    private const TYPE_HINTS = [
        'B' => 'Picklist', 'C' => 'Alphanumeric', 'D' => 'Alphabet Only', 'E' => 'Numeric Only',
        'F' => 'Alphanumeric', 'G' => 'Alphanumeric', 'H' => 'Alphanumeric', 'I' => 'Alphabet Only',
        'J' => 'Alphanumeric', 'K' => 'Alphanumeric', 'L' => 'Alphanumeric', 'M' => 'Alphabet Only',
        'N' => 'Alphanumeric', 'O' => 'Alphabet Only', 'P' => 'Alphanumeric', 'Q' => 'Numeric Only',
        'R' => 'Numeric Only', 'S' => 'Alphabet Only', 'T' => 'Alphabet Only', 'U' => 'Alphabet Only',
        'V' => 'Alphabet Only',
    ];

    public function __construct(private PayrollService $payroll)
    {
    }

    /**
     * Bangun file KOPRA untuk periode, kembalikan path file sementara.
     */
    public function build(int $tahun, int $bulan): string
    {
        [, $selesai] = $this->payroll->period($tahun, $bulan);

        $payrolls = Payroll::with('user')
            ->forPeriod($tahun, $bulan)
            ->whereIn('status', [PayrollStatus::Final->value, PayrollStatus::Paid->value])
            ->get()
            ->sortBy(fn (Payroll $p) => $p->user->name)
            ->values();

        $ss = new Spreadsheet();
        $this->buildInputSheet($ss->getActiveSheet(), $payrolls, $selesai, $tahun, $bulan);
        $this->buildBankSheet($ss->createSheet());
        $this->buildPicklistSheet($ss->createSheet());
        $ss->setActiveSheetIndex(0);

        $dir = storage_path('app/kopra');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $path = $dir.'/kopra-'.$tahun.'-'.$bulan.'-'.uniqid().'.xlsx';
        (new Xlsx($ss))->save($path);

        return $path;
    }

    private function buildInputSheet($sheet, $payrolls, Carbon $selesai, int $tahun, int $bulan): void
    {
        $sheet->setTitle('INPUT TRANSACTION HERE');

        // Instruksi (sesuai template).
        $sheet->setCellValue('B2', 'Dear valued customers of Bank Mandiri,');
        $sheet->setCellValue('B3', '1. Do not change the header/record position, column, row, and/or format.');
        $sheet->setCellValue('B4', '2. Do not change the name of this sheet.');
        $sheet->setCellValue('B5', '3. On the RECORDS section, please choose "Transfer Method" first. The cell color will automatically adjust based on the transfer method that you choose.');
        $sheet->setCellValue('B6', '4. White cell is mandatory, gray is optional, black is non-mandatory to be filled (System will ignore black cells if filled).');
        $sheet->setCellValue('B7', '5. For Priority Payroll (transaction at 00:00), please input "In-House" Transfer method on all the records. For Multi-Service Payroll (payroll to other bank), please refer to "List of Bank Codes" sheet.');

        // HEADER.
        $sheet->setCellValue('B10', 'HEADER');
        $sheet->setCellValue('B11', 'Transfer Date');
        $sheet->setCellValue('C11', 'Debit Account No.');
        $sheet->setCellValue('B12', 'X(8)');
        $sheet->setCellValue('C12', 'X(40)');
        $sheet->setCellValue('B13', 'yyyymmdd');
        $sheet->setCellValue('C13', 'Numeric Only');
        $sheet->setCellValue('B14', $selesai->format('Ymd'));
        $sheet->setCellValueExplicit('C14', (string) config('kopra.debit_account', ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);

        // RECORDS.
        $sheet->setCellValue('B15', 'RECORDS');
        foreach (self::RECORD_HEADERS as $col => $label) {
            $sheet->setCellValue($col.'16', $label);
        }
        foreach (self::FORMAT_HINTS as $col => $hint) {
            $sheet->setCellValue($col.'17', $hint);
        }
        foreach (self::TYPE_HINTS as $col => $hint) {
            $sheet->setCellValue($col.'18', $hint);
        }
        $sheet->getStyle('A16:V18')->getFont()->setBold(true);

        // Baris data.
        $mandiri = config('kopra.mandiri_swift', 'BMRIIDJA');
        $prefix = config('kopra.ref_prefix', 'GAJI');
        $bulanNama = Carbon::create($tahun, $bulan, 1)->translatedFormat('F');
        $ref = $selesai->format('d/m').'/'.$prefix.'/'.$tahun;

        $row = 19;
        $no = 1;
        foreach ($payrolls as $p) {
            $user = $p->user;
            $inHouse = $user->bank_code && $user->bank_code === $mandiri;
            $firstName = trim(explode(' ', (string) $user->name)[0]);

            $sheet->setCellValue('A'.$row, $no);
            $sheet->setCellValue('B'.$row, $user->bank_code ? ($inHouse ? 'In-House' : 'BI FAST') : '');
            $sheet->setCellValueExplicit('C'.$row, (string) $user->bank_account_no, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('D'.$row, 'IDR');
            $sheet->setCellValue('E'.$row, (int) $p->total_ditransfer);
            $sheet->getStyle('E'.$row)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->setCellValue('F'.$row, $user->name);
            $sheet->setCellValue('H'.$row, $inHouse ? '' : (string) $user->bank_code);
            $sheet->setCellValue('I'.$row, 'OUR');
            $sheet->setCellValue('J'.$row, $ref);
            $sheet->setCellValue('K'.$row, 'Gaji '.$bulanNama.' '.$tahun.' '.$firstName);
            $sheet->setCellValue('Q'.$row, '1');   // Purpose of Transaction
            $sheet->setCellValue('R'.$row, '2');   // Beneficiary Type (karyawan)
            if (! $inHouse) {                        // Field regulator BI untuk antar-bank
                $sheet->setCellValue('S'.$row, 'Y');
                $sheet->setCellValue('T'.$row, 'Y');
            }
            $sheet->setCellValue('U'.$row, 'N');
            $sheet->setCellValue('V'.$row, 'N');

            $row++;
            $no++;
        }

        foreach (range('A', 'V') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->getStyle('E19:E'.max(19, $row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
    }

    private function buildBankSheet($sheet): void
    {
        $sheet->setTitle('List of Bank Codes');
        $sheet->setCellValue('A1', 'Bank');
        $sheet->setCellValue('B1', 'Code');
        $sheet->getStyle('A1:B1')->getFont()->setBold(true);

        $row = 2;
        foreach (collect(config('kopra_banks', []))->sort() as $code => $nama) {
            $sheet->setCellValue('A'.$row, $nama);
            $sheet->setCellValueExplicit('B'.$row, (string) $code, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $row++;
        }
        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);
    }

    private function buildPicklistSheet($sheet): void
    {
        $sheet->setTitle('Picklist');
        foreach (['In-House', 'BI FAST', 'Online', 'SKN', 'RTGS'] as $i => $method) {
            $sheet->setCellValue('A'.($i + 1), $method);
        }
    }
}
