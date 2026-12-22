<?php
require __DIR__ . '/includes/api.php';
require_login();
$valid_formats = ['xlsx', 'pdf', 'csv'];
$format = in_array(get('format'), $valid_formats, true) ? get('format') : 'pdf';
$valid_periods = ['harian', 'mingguan', 'bulanan', 'tahunan', 'kustom'];
$period = in_array(get('period'), $valid_periods, true) ? get('period') : 'bulanan';
$ref    = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('ref')) ? get('ref') : date('Y-m-d');
$start  = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('start')) ? get('start') : null;
$end    = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('end'))   ? get('end')   : null;

/* Export CSV langsung dari data transaksi (tanpa endpoint khusus) */
if ($format === 'csv') {
    $query = ['period' => $period, 'ref' => $ref];
    if ($period === 'kustom') {
        if (!$start || !$end) { flash('error', 'Periode kustom memerlukan tanggal mulai dan akhir.'); redirect('laporan.php'); }
        $query['start'] = $start;
        $query['end']   = $end;
    }
    $r = api_auth('GET', '/reports', $query);
    if (!$r['ok']) { flash('error', err_message($r, 'Data laporan gagal dimuat.')); redirect('laporan.php'); }
    $d = $r['data'];
    $txs = $d['transactions'] ?? [];
    $fname = 'laporan-untungin-' . $period . '-' . $ref . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $fname . '"');
    /* BOM agar Excel bisa baca UTF-8 */
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Tanggal', 'Keterangan', 'Kategori', 'Jenis', 'Metode', 'Jumlah (Rp)']);
    $method_labels = ['tunai' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS', 'e_wallet' => 'Dompet digital', 'lainnya' => 'Lainnya'];
    foreach ($txs as $t) {
        fputcsv($out, [
            $t['transaction_date'],
            $t['description'],
            $t['category']['name'] ?? '',
            $t['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran',
            $method_labels[$t['payment_method']] ?? $t['payment_method'],
            number_format((float)$t['amount'], 0, ',', '.'),
        ]);
    }
    /* Baris ringkasan */
    fputcsv($out, []);
    $s = $d['summary'];
    fputcsv($out, ['', 'Total Pemasukan', '', '', '', number_format((float)$s['income'], 0, ',', '.')]);
    fputcsv($out, ['', 'Total Pengeluaran', '', '', '', number_format((float)$s['expense'], 0, ',', '.')]);
    fputcsv($out, ['', 'Laba Bersih', '', '', '', number_format((float)$s['profit'], 0, ',', '.')]);
    fclose($out);
    exit;
}

$query = ['format' => $format, 'period' => $period, 'ref' => $ref];
if ($period === 'kustom') {
    if (!$start || !$end) { flash('error', 'Periode kustom memerlukan tanggal mulai dan akhir.'); redirect('laporan.php'); }
    $query['start'] = $start;
    $query['end']   = $end;
}
$r = api_auth('GET', '/reports/export', $query);
if (!$r['ok']) { flash('error', err_message($r, 'Laporan gagal dibuat.')); redirect('laporan.php'); }
$mime = $format === 'xlsx' ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'application/pdf';
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="laporan-untungin-' . $period . '-' . $ref . '.' . $format . '"');
header('Content-Length: ' . strlen($r['body']));
echo $r['body'];
