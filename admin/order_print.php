<?php
// Struk order untuk printer thermal (lebar 58, 80, atau 100 mm).
require_once __DIR__ . '/../includes/init.php';

require_login(['owner', 'staff']);

$order = find_order((int) (get_param('id') ?? 0));
if (!$order) {
    die('Order tidak ditemukan.');
}

$width = (int) (get_param('width') ?? 80);
if (!in_array($width, [58, 80, 100])) {
    $width = 80;
}
$fontSize = $width >= 100 ? 13 : ($width >= 80 ? 12 : 10);
$titleSize = $width >= 100 ? 18 : ($width >= 80 ? 16 : 13);
$qrSize = $width >= 100 ? 150 : ($width >= 80 ? 130 : 100);

$isCompleted = $order['status'] === 'completed';
$transaction = $isCompleted
    ? fetch_one('SELECT * FROM transactions WHERE order_id = ? AND deleted_at IS NULL ORDER BY id DESC LIMIT 1', [$order['id']])
    : null;

$duration = $order['total_duration'] ?: $order['service_duration'];
$price = $order['service_ids'] ? $order['total_price'] : $order['service_price'];
$reviewUrl = app_url('rating.php?code=' . urlencode($order['order_code']));

$rows = [
    'No. Order' => '<b>' . esc($order['order_code']) . '</b>',
    'Customer' => esc($order['customer_name']),
    'Telepon' => esc($order['customer_phone'] ?: '-'),
    'Kendaraan' => esc($order['unit_name'] ?: '-'),
    'Plat Nomor' => esc($order['plate_number'] ?: '-'),
    'Layanan' => esc($order['service_names'] ?: $order['service_name']),
    'Mekanik' => esc($order['mechanic_name'] ?? '-'),
    'Hari/Tgl' => hari_tanggal($order['order_date']),
    'Jam' => jam($order['start_time']) . " WIB ({$duration} menit)",
    'Ruang' => esc($order['workbench_name'] ?? '-'),
];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Struk Order <?= esc($order['order_code']) ?></title>
    <style>
        @page { size: <?= $width ?>mm auto; margin: 0; }
        body { margin: 0; padding: 10px; }
        @media print { body { padding: 0; } }
        .struk { width: <?= $width * 3.78 ?>px; font-family: 'Courier New', monospace; font-size: <?= $fontSize ?>px; padding: 8px; color: #000; }
        .center { text-align: center; }
        .line { border-top: 1px dashed #000; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 1px 0; vertical-align: top; }
        td:last-child { text-align: right; }
        .total td { font-weight: bold; font-size: <?= $fontSize + 2 ?>px; }
        #qrcode img, #qrcode canvas { margin: 0 auto; }
    </style>
</head>
<body>
<div class="struk">
    <div class="center">
        <div style="font-size: <?= $titleSize ?>px; font-weight: bold;"><?= esc(APP_NAME) ?></div>
        <div style="font-size: <?= $fontSize - 2 ?>px;">STRUK ORDER</div>
    </div>
    <div class="line"></div>
    <table>
        <?php foreach ($rows as $label => $value): ?>
            <tr><td><?= $label ?></td><td><?= $value ?></td></tr>
        <?php endforeach; ?>
    </table>
    <div class="line"></div>

    <?php if ($transaction): ?>
        <div class="center"><b>DETAIL PEMBAYARAN</b></div>
        <table>
            <tr><td>No. Transaksi</td><td><?= esc($transaction['transaction_code']) ?></td></tr>
            <tr><td>Subtotal</td><td><?= rupiah($transaction['subtotal']) ?></td></tr>
            <tr><td>Diskon</td><td><?= rupiah($transaction['discount']) ?></td></tr>
            <?php if ($transaction['tax_amount'] > 0): ?>
                <tr><td>Pajak</td><td><?= rupiah($transaction['tax_amount']) ?></td></tr>
            <?php endif; ?>
            <tr class="total"><td>TOTAL BAYAR</td><td><?= rupiah($transaction['total_amount']) ?></td></tr>
            <tr><td>Metode</td><td><?= esc(payment_method_label($transaction['payment_method'])) ?></td></tr>
            <tr><td>Waktu Bayar</td><td><?= tanggal($transaction['paid_at'], true) ?></td></tr>
        </table>
    <?php else: ?>
        <table>
            <tr class="total"><td>TOTAL</td><td><?= rupiah($price) ?></td></tr>
        </table>
    <?php endif; ?>
    <div class="line"></div>

    <?php if ($isCompleted): ?>
        <div class="center" style="margin: 8px 0;">
            <div id="qrcode"></div>
            <div style="font-size: <?= $fontSize - 2 ?>px; margin-top: 4px;">Scan untuk review</div>
        </div>
    <?php else: ?>
        <div class="center" style="font-size: <?= $fontSize - 2 ?>px;">
            Mohon hadir 5-10 menit sebelum jadwal.<br>Hubungi kami jika ada perubahan.
        </div>
    <?php endif; ?>
    <div class="line"></div>
    <div class="center" style="font-size: <?= $fontSize - 3 ?>px; color: #666;">Dicetak: <?= date('d/m/Y H:i') ?></div>
</div>

<?php if ($isCompleted): ?>
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <script>
        new QRCode(document.getElementById('qrcode'), { text: <?= json_encode($reviewUrl) ?>, width: <?= $qrSize ?>, height: <?= $qrSize ?> });
    </script>
<?php endif; ?>
<script>
    window.onload = function () { setTimeout(function () { window.print(); }, 300); };
</script>
</body>
</html>
