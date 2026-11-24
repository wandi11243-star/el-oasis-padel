@use('App\Services\Reports\ReportFormatter', 'Format')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Bulanan — {{ $clubName }}</title>
    <style>
        @page { margin: 32px 38px 42px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #153d38; line-height: 1.5; }
        h1 { margin: 0; font-size: 23px; }
        h2 { font-size: 14px; margin: 20px 0 8px; }
        p { margin: 4px 0; }
        .header { border-bottom: 3px solid #12b981; padding-bottom: 14px; margin-bottom: 16px; }
        .muted { color: #637976; font-size: 9px; }
        table { border-collapse: collapse; width: 100%; }
        thead { display: table-header-group; }
        th, td { padding: 7px 9px; border-bottom: 1px solid #deebe7; text-align: left; overflow-wrap: break-word; }
        th { background: #edf7f3; font-size: 9px; }
        .number { text-align: right; white-space: nowrap; }
        .kpi td { width: 33.33%; border: 1px solid #deebe7; vertical-align: top; }
        .value { font-size: 15px; font-weight: bold; }
        .total { font-weight: bold; background: #edf7f3; }
        tr { page-break-inside: avoid; }
        .bep { page-break-inside: avoid; background: #103e36; color: #fff; padding: 15px; margin-top: 20px; }
        .bep h2 { color: #83e6c8; margin-top: 0; }
        .bep td { border-color: #356158; padding: 5px; }
        .bep .muted { color: #c3dcd4; }
        .footer { position: fixed; bottom: -23px; font-size: 8px; color: #637976; }
    </style>
</head>
<body>
    <div class="footer">{{ $clubName }} · Laporan dibuat {{ $generatedAt }} · Dokumen internal</div>
    <div class="header">
        <p class="muted">{{ $clubName }}</p>
        <h1>Laporan Bulanan</h1>
        <p>{{ $period->label }}</p>
        <p class="muted">{{ $period->start->format('d/m/Y') }} s/d {{ $period->end->format('d/m/Y') }} · Dicetak {{ $generatedAt }}</p>
    </div>
    <h2>Ringkasan Kinerja</h2>
    <table class="kpi">
        <tr>
            <td>Omset<div class="value">{{ Format::rupiah($financials['revenue']) }}</div></td>
            <td>Pengeluaran<div class="value">{{ Format::rupiah($financials['expenses']) }}</div></td>
            <td>Profit<div class="value">{{ Format::rupiah($financials['profit']) }}</div><span class="muted">Margin {{ Format::percentage($financials['margin']) }}</span></td>
        </tr>
        <tr>
            <td>Booking Lapangan<div class="value">{{ $operations['bookings'] }}</div></td>
            <td>Okupansi<div class="value">{{ Format::percentage($operations['occupancy']) }}</div><span class="muted">{{ $operations['hours_sold'] }} jam dari {{ $operations['capacity_hours'] }} jam</span></td>
            <td>Sesi Coach<div class="value">{{ $operations['coach_sessions'] }}</div></td>
        </tr>
        <tr>
            <td>Member Aktif Saat Cetak<div class="value">{{ $operations['active_members'] }}</div></td>
            <td colspan="2">Target Omset Bulanan<div class="value">{{ Format::rupiah($financials['target'] ?? 0) }}</div><span class="muted">Pencapaian {{ Format::percentage($financials['target_pct']) }}</span></td>
        </tr>
    </table>
    <p class="muted">Keuangan mengikuti buku besar pada bulan pilihan. Booking dan sesi tidak mencakup status batal. Member aktif mengikuti tanggal cetak.</p>

    <h2>Pendapatan per Kategori</h2>
    <table>
        <thead><tr><th>Kategori</th><th class="number">Jumlah</th></tr></thead>
        <tbody>
            @forelse ($incomeCategories as $category)
                <tr><td>{{ $category['name'] }}</td><td class="number">{{ Format::rupiah($category['amount']) }}</td></tr>
            @empty
                <tr><td colspan="2" class="muted">Belum ada pendapatan pada bulan ini.</td></tr>
            @endforelse
            <tr class="total"><td>Total Pendapatan</td><td class="number">{{ Format::rupiah($financials['revenue']) }}</td></tr>
        </tbody>
    </table>
    <h2>Pengeluaran per Kategori</h2>
    <table>
        <thead><tr><th>Kategori</th><th class="number">Jumlah</th></tr></thead>
        <tbody>
            @forelse ($expenseCategories as $category)
                <tr><td>{{ $category['name'] }}</td><td class="number">{{ Format::rupiah($category['amount']) }}</td></tr>
            @empty
                <tr><td colspan="2" class="muted">Belum ada pengeluaran pada bulan ini.</td></tr>
            @endforelse
            <tr class="total"><td>Total Pengeluaran</td><td class="number">{{ Format::rupiah($financials['expenses']) }}</td></tr>
        </tbody>
    </table>

    @if ($showBreakEven ?? true)
    <div class="bep">
        <h2>BEP &amp; ROI</h2>
        <p class="muted">Posisi saat cetak · Seluruh buku besar, tidak dibatasi bulan laporan.</p>
        <table>
            <tr><td>Investasi Awal</td><td class="number">{{ Format::rupiah($breakEven->investment_amount) }}</td></tr>
            <tr><td>Akumulasi Profit</td><td class="number">{{ Format::rupiah($breakEven->accumulated_profit) }}</td></tr>
            <tr><td>Rata-rata Profit per Bulan</td><td class="number">{{ Format::rupiah($breakEven->average_monthly_profit) }}</td></tr>
            <tr><td>Lama Beroperasi</td><td class="number">{{ $breakEven->operating_months }} bulan</td></tr>
            @if ($breakEven->remaining_amount !== null)
                <tr><td>Sisa Menuju BEP</td><td class="number">{{ Format::rupiah($breakEven->remaining_amount) }}</td></tr>
                <tr><td>Progres BEP</td><td class="number">{{ Format::percentage($breakEven->progress_percentage) }}</td></tr>
                <tr><td>ROI Tahunan</td><td class="number">{{ Format::percentage($breakEven->annual_roi_percentage) }}</td></tr>
            @endif
        </table>
        <p><strong>{{ str_replace('✅ ', '', $breakEven->estimate_label) }}</strong></p>
        <p class="muted">Mulai operasi {{ $breakEven->operation_start_date }}. Estimasi berdasarkan rata-rata profit seluruh periode operasi.</p>
    </div>
    @endif
</body>
</html>
