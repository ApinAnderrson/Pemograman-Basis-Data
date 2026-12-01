<?php
// Pembayaran: dari booking (?booking_id=..) atau transaksi manual tanpa booking.
require_once __DIR__ . '/../includes/init.php';

$user = require_login(['owner', 'staff']);

$bookingId = (int) (get_param('booking_id') ?? 0);
$booking = $bookingId ? find_booking($bookingId) : null;
if ($bookingId && !$booking) {
    set_flash('Booking tidak ditemukan.', 'error');
    redirect('bookings.php');
}

$taxEnabled = get_setting('tax_enabled', '0') === '1';
$taxRate = (float) get_setting('tax_rate', '0');
$taxLabel = get_setting('tax_label', 'Pajak');

$customers = fetch_all('SELECT id, name, phone FROM customers WHERE deleted_at IS NULL ORDER BY name');
$services = fetch_all('SELECT id, name, price FROM services WHERE deleted_at IS NULL AND is_active = 1 ORDER BY name');
$therapists = fetch_all("SELECT id, name FROM therapists WHERE deleted_at IS NULL AND status = 'active' ORDER BY name");

$subtotal = $booking ? (float) ($booking['service_ids'] ? $booking['total_price'] : $booking['service_price']) : 0;
$error = '';
$data = [
    'customer_id' => '',
    'service_id' => '',
    'therapist_id' => '',
    'subtotal' => '',
    'discount' => '0',
    'paid_amount' => '',
    'payment_method' => 'cash',
];

if (is_post()) {
    $data = array_merge($data, [
        'customer_id' => post('customer_id'),
        'service_id' => post('service_id'),
        'therapist_id' => post('therapist_id'),
        'subtotal' => post('subtotal'),
        'discount' => post('discount', '0') ?: '0',
        'paid_amount' => post('paid_amount'),
        'payment_method' => post('payment_method'),
    ]);

    $rules = [
        'discount' => 'permit_empty|decimal|greater_than_equal_to[0]',
        'paid_amount' => 'required|decimal|greater_than_equal_to[0]',
        'payment_method' => 'required|in_list[cash,transfer,qris,card,other]',
    ];
    if (!$booking) {
        $rules += [
            'customer_id' => 'required|is_natural_no_zero',
            'service_id' => 'required|is_natural_no_zero',
            'therapist_id' => 'permit_empty|is_natural_no_zero',
            'subtotal' => 'required|decimal|greater_than_equal_to[0]',
        ];
    }
    $errors = validate($data, $rules);

    if ($errors) {
        $error = 'Periksa kembali isian form: ' . implode(' ', $errors);
    } elseif ($booking && $booking['status'] !== 'awaiting_payment') {
        $error = 'Booking ini tidak bisa dibayar (status: ' . status_label($booking['status']) . ').';
    } elseif ($booking && fetch_one('SELECT id FROM transactions WHERE booking_id = ? AND deleted_at IS NULL', [$booking['id']])) {
        $error = 'Transaksi untuk booking ini sudah ada.';
    } else {
        if ($booking) {
            $customerId = $booking['customer_id'];
            $serviceId = $booking['service_id'];
            $therapistId = $booking['therapist_id'];
        } else {
            $customerId = (int) $data['customer_id'];
            $serviceId = (int) $data['service_id'];
            $therapistId = $data['therapist_id'] !== '' ? (int) $data['therapist_id'] : null;
            $subtotal = (float) $data['subtotal'];
        }
        $discount = (float) $data['discount'];
        $payment = calculate_payment($subtotal, $discount, $therapistId);

        if ((float) $data['paid_amount'] < $payment['total_amount']) {
            $error = 'Jumlah bayar kurang dari total (' . rupiah($payment['total_amount']) . ').';
        }
    }

    if (!$error) {
        $row = [
            'transaction_code' => generate_transaction_code(),
            'booking_id' => $booking ? $booking['id'] : null,
            'customer_id' => $customerId,
            'staff_id' => $user['id'],
            'therapist_id' => $therapistId,
            'service_id' => $serviceId,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'payment_method' => $data['payment_method'],
            'payment_status' => 'paid',
            'paid_at' => now(),
            'created_by' => $user['id'],
        ] + $payment;

        $newId = db_transaction(function () use ($row, $booking, $user) {
            $newId = db_insert('transactions', $row + ['created_at' => now(), 'updated_at' => now()]);

            // Setelah dibayar, booking menjadi selesai dan kunjungan customer bertambah
            if ($booking) {
                db_update('bookings', ['status' => 'completed', 'updated_by' => $user['id'], 'updated_at' => now()], $booking['id']);
                db_query('UPDATE customers SET total_visits = total_visits + 1 WHERE id = ?', [$booking['customer_id']]);
            }
            return $newId;
        });

        log_audit($booking ? 'create' : 'manual_create', 'transactions', $newId, null, $row);
        if ($booking) {
            log_audit('update_status', 'bookings', $booking['id'], ['status' => 'awaiting_payment'], ['status' => 'completed']);
        }

        set_flash('Pembayaran berhasil dicatat.');
        redirect('transaction_detail.php?id=' . $newId);
    }
}

$title = $booking ? 'Pembayaran Booking' : 'Pembayaran Manual';
require __DIR__ . '/layout/header.php';
?>

<div class="mb-6">
    <a href="<?= $booking ? 'booking_detail.php?id=' . $booking['id'] : 'transactions.php' ?>" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali</a>
    <h1 class="text-xl font-bold text-gray-800 mt-2"><?= $title ?></h1>
</div>

<?php if ($booking && $booking['status'] !== 'awaiting_payment'): ?>
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 text-center max-w-2xl">
        <p class="font-medium text-gray-700">Booking tidak bisa dibayar</p>
        <p class="text-sm text-gray-500 mt-1">Status booking saat ini: <?= status_label($booking['status']) ?></p>
    </div>
<?php else: ?>

<form method="post" id="payment-form" class="space-y-4 max-w-2xl">
    <?= csrf_field() ?>

    <?php if ($booking): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">Informasi Booking</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                <div><span class="text-gray-400">Kode Booking</span><p class="font-semibold text-primary-600 font-mono"><?= esc($booking['booking_code']) ?></p></div>
                <div><span class="text-gray-400">Customer</span><p class="font-semibold text-gray-800"><?= esc($booking['customer_name']) ?></p></div>
                <div><span class="text-gray-400">Layanan</span><p class="font-semibold text-gray-800"><?= esc($booking['service_names'] ?: $booking['service_name']) ?></p></div>
                <div><span class="text-gray-400">Terapis</span><p class="font-semibold text-gray-800"><?= esc($booking['therapist_name'] ?? '-') ?></p></div>
            </div>
            <input type="hidden" id="subtotal" value="<?= $subtotal ?>">
        </div>
    <?php else: ?>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Customer <span class="text-red-500">*</span></label>
                <select name="customer_id" required class="<?= $inputClass ?>">
                    <option value="">-- Pilih --</option>
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $data['customer_id'] == $c['id'] ? 'selected' : '' ?>><?= esc($c['name'] . ($c['phone'] ? ' (' . $c['phone'] . ')' : '')) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Layanan <span class="text-red-500">*</span></label>
                <select name="service_id" id="service_id" required class="<?= $inputClass ?>">
                    <option value="">-- Pilih --</option>
                    <?php foreach ($services as $s): ?>
                        <option value="<?= $s['id'] ?>" data-price="<?= (float) $s['price'] ?>" <?= $data['service_id'] == $s['id'] ? 'selected' : '' ?>><?= esc($s['name']) ?> - <?= rupiah($s['price']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Terapis</label>
                <select name="therapist_id" class="<?= $inputClass ?>">
                    <option value="">-- Pilih --</option>
                    <?php foreach ($therapists as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= $data['therapist_id'] == $t['id'] ? 'selected' : '' ?>><?= esc($t['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Subtotal (Rp) <span class="text-red-500">*</span></label>
                <input type="number" name="subtotal" id="subtotal" value="<?= esc($data['subtotal']) ?>" required min="0" placeholder="0" class="<?= $inputClass ?>">
            </div>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 space-y-3">
        <h3 class="text-sm font-semibold text-gray-700">Perhitungan</h3>
        <div class="flex justify-between text-sm">
            <span class="text-gray-500">Subtotal</span>
            <span class="font-semibold text-gray-800" id="subtotal-text"><?= rupiah($subtotal) ?></span>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Diskon (Rp)</label>
            <input type="number" name="discount" id="discount" value="<?= esc($data['discount']) ?>" min="0" class="<?= $inputClass ?>">
        </div>
        <?php if ($taxEnabled && $taxRate > 0): ?>
            <div class="flex justify-between text-sm">
                <span class="text-gray-500"><?= esc($taxLabel) ?> (<?= $taxRate ?>%)</span>
                <span class="font-semibold text-gray-800" id="tax-text">Rp 0</span>
            </div>
        <?php endif; ?>
        <div class="flex justify-between items-center border-t border-gray-100 pt-3">
            <span class="text-sm font-semibold text-gray-700">Total Bayar</span>
            <span class="text-xl font-bold text-primary-600" id="total-text"><?= rupiah($subtotal) ?></span>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah Bayar (Rp) <span class="text-red-500">*</span></label>
            <input type="number" name="paid_amount" id="paid" value="<?= esc($data['paid_amount']) ?>" required min="0" class="<?= $inputClass ?>">
        </div>
        <div class="flex justify-between items-center bg-gray-50 rounded-xl px-4 py-3 border border-gray-200">
            <span class="text-sm font-semibold text-gray-700">Kembalian</span>
            <span class="text-lg font-bold text-green-600" id="change-text">Rp 0</span>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Metode Pembayaran <span class="text-red-500">*</span></label>
            <select name="payment_method" required class="<?= $inputClass ?>">
                <?php foreach (['cash' => 'Cash', 'transfer' => 'Transfer', 'qris' => 'QRIS', 'card' => 'Kartu (Debit/Kredit)', 'other' => 'Lainnya'] as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $data['payment_method'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="text-red-600 text-sm bg-red-50 p-3 rounded-xl"><?= esc($error) ?></div>
    <?php endif; ?>

    <div class="flex gap-3">
        <a href="<?= $booking ? 'booking_detail.php?id=' . $booking['id'] : 'transactions.php' ?>" class="px-6 py-2.5 border border-gray-300 text-gray-700 rounded-xl text-sm font-medium hover:bg-gray-50">Batal</a>
        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-medium py-2.5 px-6 rounded-xl text-sm">Bayar</button>
    </div>
</form>

<script>
    // Hitung total dan kembalian langsung saat angka diketik
    var taxRate = <?= $taxEnabled ? $taxRate : 0 ?>;

    function rupiah(n) {
        return 'Rp ' + Math.round(n).toLocaleString('id-ID');
    }

    function hitung() {
        var subtotal = parseFloat(document.getElementById('subtotal').value) || 0;
        var discount = parseFloat(document.getElementById('discount').value) || 0;
        var paid = parseFloat(document.getElementById('paid').value) || 0;
        var afterDiscount = Math.max(0, subtotal - discount);
        var tax = Math.round(afterDiscount * taxRate) / 100;
        var total = afterDiscount + tax;
        var change = paid - total;

        document.getElementById('subtotal-text').textContent = rupiah(subtotal);
        if (document.getElementById('tax-text')) {
            document.getElementById('tax-text').textContent = rupiah(tax);
        }
        document.getElementById('total-text').textContent = rupiah(total);
        var changeText = document.getElementById('change-text');
        changeText.textContent = (change < 0 ? '- ' : '') + rupiah(Math.abs(change));
        changeText.className = 'text-lg font-bold ' + (change < 0 ? 'text-red-600' : 'text-green-600');
    }

    // Pilih layanan -> subtotal otomatis diisi harga layanan
    var serviceSelect = document.getElementById('service_id');
    if (serviceSelect) {
        serviceSelect.addEventListener('change', function () {
            var price = this.options[this.selectedIndex].getAttribute('data-price');
            if (price) {
                document.getElementById('subtotal').value = price;
            }
            hitung();
        });
    }

    ['subtotal', 'discount', 'paid'].forEach(function (id) {
        document.getElementById(id).addEventListener('input', hitung);
    });
    hitung();
</script>

<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>
