<?php
// Export laporan ke PDF (Dompdf) atau Excel (PhpSpreadsheet).
// Contoh: api/export.php?format=pdf&report=revenue&start_date=2025-01-01&end_date=2025-01-31
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

$format = get_param('format') ?? 'pdf';
$report = get_param('report') ?? 'revenue';
if ($report === 'therapist-performance') {
    $report = 'therapist';
}

if (!in_array($format, ['pdf', 'excel']) || !in_array($report, ['revenue', 'transactions', 'therapist'])) {
    json_error('Invalid report type.', 400);
}

$startDate = get_param('start_date') ?? date('Y-m-01');
$endDate = get_param('end_date') ?? date('Y-m-d');
if (!is_valid_date($startDate) || !is_valid_date($endDate) || $startDate > $endDate) {
    json_error('Periode laporan tidak valid.', 422);
}

require_once __DIR__ . '/../vendor/autoload.php';

// ---------------------------------------------------------------------------
// Ambil data laporan
// ---------------------------------------------------------------------------

function revenue_data($startDate, $endDate)
{
    return fetch_all(
        "SELECT DATE(paid_at) AS date, SUM(total_amount) AS gross, SUM(net_revenue) AS net,
                SUM(commission_amount) AS commission, SUM(tax_amount) AS tax, COUNT(*) AS tx_count
         FROM transactions
         WHERE payment_status = 'paid' AND deleted_at IS NULL
           AND DATE(paid_at) >= ? AND DATE(paid_at) <= ?
         GROUP BY DATE(paid_at)
         ORDER BY date ASC",
        [$startDate, $endDate]
    );
}

function transaction_data($startDate, $endDate)
{
    return fetch_all(
        "SELECT transactions.transaction_code, transactions.paid_at, customers.name AS customer_name,
                services.name AS service_name, therapists.name AS therapist_name,
                transactions.total_amount, transactions.payment_method, transactions.payment_status,
                transactions.tax_amount, transactions.commission_amount, transactions.net_revenue
         FROM transactions
         LEFT JOIN customers ON customers.id = transactions.customer_id
         LEFT JOIN services ON services.id = transactions.service_id
         LEFT JOIN therapists ON therapists.id = transactions.therapist_id
         WHERE transactions.deleted_at IS NULL
           AND DATE(transactions.paid_at) >= ? AND DATE(transactions.paid_at) <= ?
         ORDER BY transactions.paid_at DESC",
        [$startDate, $endDate]
    );
}

function therapist_data($startDate, $endDate)
{
    $result = [];
    foreach (fetch_all('SELECT id, name FROM therapists WHERE deleted_at IS NULL') as $t) {
        $bookings = fetch_one(
            "SELECT COUNT(*) AS completed, COALESCE(SUM(s.duration_minutes), 0) AS total_minutes
             FROM bookings b
             LEFT JOIN services s ON s.id = b.service_id
             WHERE b.therapist_id = ? AND b.status = 'completed' AND b.deleted_at IS NULL
               AND b.booking_date >= ? AND b.booking_date <= ?",
            [$t['id'], $startDate, $endDate]
        );
        $revenue = fetch_one(
            "SELECT COALESCE(SUM(total_amount), 0) AS revenue, COALESCE(SUM(commission_amount), 0) AS commission,
                    COALESCE(SUM(tax_amount), 0) AS tax
             FROM transactions
             WHERE therapist_id = ? AND payment_status = 'paid' AND deleted_at IS NULL
               AND DATE(paid_at) >= ? AND DATE(paid_at) <= ?",
            [$t['id'], $startDate, $endDate]
        );

        $result[] = [
            'name' => $t['name'],
            'services_handled' => (int) $bookings['completed'],
            'hours_worked' => round((float) $bookings['total_minutes'] / 60, 2),
            'revenue' => (float) $revenue['revenue'],
            'commission' => (float) $revenue['commission'],
            'tax' => (float) $revenue['tax'],
        ];
    }
    return $result;
}

function rupiah($value)
{
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

// ---------------------------------------------------------------------------
// Isi tabel laporan: judul, warna header, kolom, dan baris
// ---------------------------------------------------------------------------

if ($report === 'revenue') {
    $title = 'Laporan Revenue';
    $color = '#4CAF50';
    $headers = ['Tanggal', 'Transaksi', 'Gross Revenue', 'Pajak', 'Net Revenue', 'Komisi'];
    $excelHeaders = ['Tanggal', 'Jumlah Transaksi', 'Gross Revenue', 'Pajak', 'Net Revenue', 'Komisi'];
    $rows = [];
    foreach (revenue_data($startDate, $endDate) as $row) {
        $rows[] = [$row['date'], $row['tx_count'], $row['gross'], $row['tax'], $row['net'], $row['commission']];
    }
} elseif ($report === 'transactions') {
    $title = 'Laporan Transaksi';
    $color = '#2196F3';
    $headers = ['Kode', 'Tanggal', 'Pelanggan', 'Layanan', 'Terapis', 'Total', 'Pajak', 'Metode', 'Status'];
    $excelHeaders = ['Kode', 'Tanggal', 'Pelanggan', 'Layanan', 'Terapis', 'Total', 'Pajak', 'Metode Pembayaran', 'Status'];
    $rows = [];
    foreach (transaction_data($startDate, $endDate) as $row) {
        $rows[] = [
            $row['transaction_code'], $row['paid_at'], (string) $row['customer_name'], (string) $row['service_name'],
            (string) $row['therapist_name'], $row['total_amount'], $row['tax_amount'], $row['payment_method'], $row['payment_status'],
        ];
    }
} else {
    $title = 'Laporan Kinerja Terapis';
    $color = '#FF9800';
    $headers = ['Nama Terapis', 'Layanan Ditangani', 'Jam Kerja', 'Revenue', 'Pajak', 'Komisi'];
    $excelHeaders = $headers;
    $rows = [];
    foreach (therapist_data($startDate, $endDate) as $row) {
        $rows[] = [(string) $row['name'], $row['services_handled'], $row['hours_worked'], $row['revenue'], $row['tax'], $row['commission']];
    }
}

$fileType = get_param('report') ?? 'revenue';
$filename = "{$fileType}_report_{$startDate}_to_{$endDate}";

// ---------------------------------------------------------------------------
// Export PDF
// ---------------------------------------------------------------------------
if ($format === 'pdf') {
    $html = '';
    foreach ($rows as $row) {
        $html .= '<tr>';
        foreach ($row as $col => $value) {
            if ($report === 'revenue' && $col === 1) {
                $html .= '<td>' . number_format($value) . '</td>';
            } elseif (($report === 'revenue' && $col >= 2) || ($report === 'transactions' && in_array($col, [5, 6])) || ($report === 'therapist' && $col >= 3)) {
                $html .= '<td>' . rupiah($value) . '</td>';
            } elseif ($report === 'therapist' && $col === 2) {
                $html .= '<td>' . $value . ' jam</td>';
            } else {
                $html .= '<td>' . esc($value) . '</td>';
            }
        }
        $html .= '</tr>';
    }

    // Baris total untuk laporan revenue
    if ($report === 'revenue') {
        $html .= '<tr style="font-weight:bold; background:#f0f0f0;">
            <td>TOTAL</td><td>-</td>
            <td>' . rupiah(array_sum(array_column($rows, 2))) . '</td>
            <td>' . rupiah(array_sum(array_column($rows, 3))) . '</td>
            <td>' . rupiah(array_sum(array_column($rows, 4))) . '</td>
            <td>-</td>
        </tr>';
    }

    $fontSize = $report === 'transactions' ? '11px' : '12px';
    $padding = $report === 'transactions' ? '6px' : '8px';

    $page = '<html><head><style>
        body{font-family:Arial,sans-serif;font-size:' . $fontSize . '}
        h2{text-align:center;margin-bottom:5px}
        .subtitle{text-align:center;color:#666;margin-bottom:20px}
        table{width:100%;border-collapse:collapse}
        th,td{border:1px solid #ddd;padding:' . $padding . ';text-align:left}
        th{background:' . $color . ';color:white}
    </style></head><body>
    <h2>' . $title . '</h2>
    <p class="subtitle">Periode: ' . esc($startDate) . ' s/d ' . esc($endDate) . '</p>
    <table>
        <tr><th>' . implode('</th><th>', $headers) . '</th></tr>
        ' . $html . '
    </table></body></html>';

    $dompdf = new \Dompdf\Dompdf();
    $dompdf->loadHtml($page);
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
    echo $dompdf->output();
    exit;
}

// ---------------------------------------------------------------------------
// Export Excel
// ---------------------------------------------------------------------------
$spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setCellValue('A1', $title);
$sheet->setCellValue('A2', 'Periode: ' . $startDate . ' s/d ' . $endDate);

$columns = range('A', 'I');
foreach ($excelHeaders as $i => $header) {
    $sheet->setCellValue($columns[$i] . '4', $header);
}

$rowNumber = 5;
foreach ($rows as $row) {
    foreach ($row as $i => $value) {
        $cell = $columns[$i] . $rowNumber;
        // Teks nama ditulis sebagai string supaya tidak dibaca sebagai rumus
        $isText = ($report === 'transactions' && in_array($i, [2, 3, 4])) || ($report === 'therapist' && $i === 0);
        if ($isText) {
            $sheet->setCellValueExplicit($cell, $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        } else {
            $sheet->setCellValue($cell, $value);
        }
    }
    $rowNumber++;
}

$tempFile = tempnam(sys_get_temp_dir(), 'spa_report_');
if ($tempFile === false) {
    throw new RuntimeException('Gagal menyiapkan file laporan.');
}
$writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
$writer->save($tempFile);
$body = file_get_contents($tempFile);
unlink($tempFile);

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '.xlsx"');
echo $body;
exit;
