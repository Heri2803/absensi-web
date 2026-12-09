<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Slip Gaji — {{ $payroll->user->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; color: #111; margin: 0; padding: 24px; font-size: 13px; }
        .sheet { max-width: 820px; margin: 0 auto; }
        .head { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #111; padding-bottom: 6px; margin-bottom: 12px; }
        .head h1 { font-size: 18px; margin: 0; }
        .head .slip { font-size: 14px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; }
        .info td { border: 1px solid #999; padding: 4px 8px; }
        .info .label { width: 90px; color: #444; }
        .cols { display: flex; gap: 0; margin-top: 12px; border: 1px solid #111; }
        .col { width: 50%; }
        .col + .col { border-left: 1px solid #111; }
        .col h2 { font-size: 13px; background: #f0f0f0; margin: 0; padding: 5px 8px; border-bottom: 1px solid #111; }
        .line { display: flex; justify-content: space-between; padding: 4px 8px; border-bottom: 1px solid #ddd; }
        .line .desc { flex: 1; }
        .line .rincian { color: #666; font-size: 11px; width: 90px; text-align: right; }
        .line .amt { width: 100px; text-align: right; }
        .subtotal { display: flex; justify-content: space-between; padding: 6px 8px; font-weight: bold; background: #f6f6f6; border-top: 1px solid #111; }
        .totals { margin-top: 12px; border: 1px solid #111; }
        .totals .row { display: flex; justify-content: space-between; padding: 6px 10px; border-bottom: 1px solid #ddd; }
        .totals .row.grand { font-size: 16px; font-weight: bold; border-bottom: none; background: #f0f0f0; }
        .signs { display: flex; justify-content: space-between; margin-top: 40px; text-align: center; }
        .signs div { width: 30%; }
        .signs .name { border-top: 1px solid #111; padding-top: 4px; margin-top: 48px; font-weight: bold; }
        .muted { color: #777; }
        .toolbar { max-width: 820px; margin: 0 auto 16px; text-align: right; }
        .toolbar button, .toolbar a { font-size: 13px; padding: 6px 14px; border: 1px solid #888; border-radius: 4px; background: #fff; cursor: pointer; text-decoration: none; color: #111; }
        @media print { .toolbar { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('admin.payroll.detail', $payroll) }}">← Kembali</a>
        <button onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="sheet">
        <div class="head">
            <h1>PT. Urban Kreasi Bersama</h1>
            <div class="slip">SLIP GAJI</div>
        </div>

        <table class="info">
            <tr>
                <td class="label">Nama</td><td>{{ $payroll->user->name }}</td>
                <td class="label">Bulan</td><td>{{ \Carbon\Carbon::create($payroll->tahun, $payroll->bulan, 1)->translatedFormat('F Y') }}</td>
            </tr>
            <tr>
                <td class="label">Jabatan</td><td>{{ $payroll->user->jabatan ?? '—' }}</td>
                <td class="label">Tanggal</td><td>{{ $payroll->periode_selesai->format('d/m/Y') }}</td>
            </tr>
        </table>

        <div class="cols">
            <div class="col">
                <h2>PENERIMAAN</h2>
                @forelse ($earnings as $item)
                    <div class="line">
                        <span class="desc">{{ $item->nama }}</span>
                        <span class="rincian">{{ $item->rincian() }}</span>
                        <span class="amt">{{ number_format($item->jumlah, 0, ',', '.') }}</span>
                    </div>
                @empty
                    <div class="line"><span class="desc muted">—</span></div>
                @endforelse
                <div class="subtotal"><span>Total Penerimaan</span><span>{{ number_format($payroll->total_penerimaan, 0, ',', '.') }}</span></div>
            </div>

            <div class="col">
                <h2>POTONGAN</h2>
                @forelse ($deductions as $item)
                    <div class="line">
                        <span class="desc">{{ $item->nama }}</span>
                        <span class="rincian">{{ $item->rincian() }}</span>
                        <span class="amt">{{ number_format($item->jumlah, 0, ',', '.') }}</span>
                    </div>
                @empty
                    <div class="line"><span class="desc muted">—</span></div>
                @endforelse
                <div class="subtotal"><span>Total Potongan</span><span>{{ number_format($payroll->total_potongan, 0, ',', '.') }}</span></div>
            </div>
        </div>

        <div class="totals">
            <div class="row"><span>Total Penerimaan</span><span>Rp {{ number_format($payroll->total_penerimaan, 0, ',', '.') }}</span></div>
            <div class="row"><span>Total Potongan</span><span>Rp {{ number_format($payroll->total_potongan, 0, ',', '.') }}</span></div>
            <div class="row grand"><span>Total Ditransfer</span><span>Rp {{ number_format($payroll->total_ditransfer, 0, ',', '.') }}</span></div>
        </div>

        <div class="signs">
            <div><div class="muted">Dibuat Oleh</div><div class="name">{{ $payroll->generatedBy->name ?? 'HR' }}</div></div>
            <div><div class="muted">Disetujui Oleh</div><div class="name">{{ $payroll->approvedBy->name ?? ($payroll->approved_at ? 'Sistem (otomatis)' : '................') }}</div></div>
            <div><div class="muted">Diterima Oleh</div><div class="name">{{ $payroll->user->name }}</div></div>
        </div>
    </div>
</body>
</html>
