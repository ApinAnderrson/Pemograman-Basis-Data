<?php
require_once __DIR__ . '/../includes/init.php';

$user = require_login(['owner', 'staff']);

$id = (int) (get_param('id') ?? 0);
$order = null;
if ($id) {
    $order = find_order($id);
    if (!$order) {
        set_flash('Order tidak ditemukan.', 'error');
        redirect('orders.php');
    }
    if ($order['status'] !== 'pending') {
        set_flash('Hanya order dengan status Pending yang bisa diedit.', 'error');
        redirect('order_detail.php?id=' . $id);
    }
}

$customers = fetch_all('SELECT id, name, phone FROM customers WHERE deleted_at IS NULL ORDER BY name');
$services = fetch_all('SELECT id, name, duration_minutes, price FROM services WHERE deleted_at IS NULL AND is_active = 1 ORDER BY name');
$mechanics = fetch_all("SELECT id, name FROM mechanics WHERE deleted_at IS NULL AND status = 'active' ORDER BY name");
$workbenches = fetch_all("SELECT id, name FROM workbenches WHERE deleted_at IS NULL AND status = 'active' ORDER BY name");

$errors = [];
if ($order) {
    $data = [
        'customer_id' => $order['customer_id'],
        'unit_name' => $order['unit_name'],
        'plate_number' => $order['plate_number'],
        'service_ids' => $order['service_ids'] ? explode(',', $order['service_ids']) : [$order['service_id']],
        'mechanic_id' => $order['mechanic_id'],
        'workbench_id' => $order['workbench_id'],
        'order_date' => $order['order_date'],
        'start_time' => jam($order['start_time']),
        'source' => $order['source'],
        'notes' => $order['notes'],
    ];
} else {
    $data = [
        'customer_id' => get_param('customer_id') ?? '',
        'unit_name' => '',
        'plate_number' => '',
        'service_ids' => [],
        'mechanic_id' => '',
        'workbench_id' => '',
        'order_date' => date('Y-m-d'),
        'start_time' => date('H:i'),
        'source' => 'walk_in',
        'notes' => '',
    ];
}

if (is_post()) {
    $data = [
        'customer_id' => post('customer_id'),
        'unit_name' => post('unit_name'),
        'plate_number' => format_plate(post('plate_number')),
        'service_ids' => array_values(array_filter((array) ($_POST['service_ids'] ?? []), 'is_numeric')),
        'mechanic_id' => post('mechanic_id'),
        'workbench_id' => post('workbench_id'),
        'order_date' => post('order_date'),
        'start_time' => post('start_time'),
        'source' => post('source'),
        'notes' => post('notes'),
    ];

    $errors = validate($data, [
        'customer_id' => 'required|is_natural_no_zero',
        'order_date' => 'required|valid_date',
        'start_time' => 'required|valid_time',
        'unit_name' => 'required|max_length[150]',
        'plate_number' => 'required|max_length[15]|regex_match[/^[A-Z0-9 ]+$/]',
        'source' => 'required|in_list[walk_in,whatsapp,phone,online]',
        'mechanic_id' => 'required|is_natural_no_zero',
        'workbench_id' => 'permit_empty|is_natural_no_zero',
    ], [
        'customer_id' => ['required' => 'Customer wajib dipilih.'],
        'unit_name' => ['required' => 'Kendaraan wajib diisi.', 'max_length' => 'Nama kendaraan maksimal 150 karakter.'],
        'plate_number' => ['required' => 'Plat nomor wajib diisi.', 'max_length' => 'Plat nomor maksimal 15 karakter.', 'regex_match' => 'Plat nomor hanya boleh huruf, angka, dan spasi.'],
        'order_date' => ['required' => 'Tanggal wajib diisi.'],
        'start_time' => ['required' => 'Jam mulai wajib diisi.'],
        'mechanic_id' => ['required' => 'Mekanik wajib dipilih.'],
    ]);
    if (!$data['service_ids']) {
        $errors['service_ids'] = 'Pilih minimal 1 layanan.';
    }

    if (!$errors) {
        // Hitung jam selesai dari total durasi semua layanan
        $totalDuration = 0;
        foreach ($data['service_ids'] as $serviceId) {
            $service = fetch_one('SELECT duration_minutes FROM services WHERE id = ? AND deleted_at IS NULL', [$serviceId]);
            if (!$service) {
                $errors['service_ids'] = 'Layanan tidak ditemukan.';
                break;
            }
            $totalDuration += $service['duration_minutes'];
        }
        $endTime = date('H:i:s', strtotime($data['start_time']) + $totalDuration * 60);

        if (!$errors && order_overlap($data['mechanic_id'], $data['order_date'], $data['start_time'], $endTime, $id ?: null)) {
            $errors['mechanic_id'] = 'Jadwal mekanik bentrok pada waktu tersebut.';
        }
    }

    if (!$errors) {
        $row = [
            'customer_id' => (int) $data['customer_id'],
            'mechanic_id' => (int) $data['mechanic_id'],
            'workbench_id' => $data['workbench_id'] !== '' ? (int) $data['workbench_id'] : null,
            'service_id' => (int) $data['service_ids'][0],
            'unit_name' => $data['unit_name'],
            'plate_number' => $data['plate_number'],
            'order_date' => $data['order_date'],
            'start_time' => $data['start_time'],
            'end_time' => $endTime,
            'source' => $data['source'],
            'notes' => $data['notes'] !== '' ? $data['notes'] : null,
        ];

        if ($id) {
            $row['updated_by'] = $user['id'];
            db_transaction(function () use ($id, $row, $data) {
                db_update('orders', $row + ['updated_at' => now()], $id);
                save_order_services($id, $data['service_ids']);
            });
            log_audit('update', 'orders', $id, $order, $row);
            set_flash('Order berhasil diperbarui.');
            redirect('order_detail.php?id=' . $id);
        }

        $row['order_code'] = generate_order_code($row['order_date']);
        $row['status'] = 'pending';
        $row['created_by'] = $user['id'];

        $newId = db_transaction(function () use ($row, $data) {
            $newId = db_insert('orders', $row + ['created_at' => now(), 'updated_at' => now()]);
            save_order_services($newId, $data['service_ids']);
            return $newId;
        });

        // Notifikasi ke staff dan mekanik
        $customer = fetch_one('SELECT name FROM customers WHERE id = ?', [$row['customer_id']]);
        $message = "Order baru {$row['order_code']} dari {$customer['name']} pada {$row['order_date']}.";
        foreach (fetch_all("SELECT id FROM users WHERE role = 'staff' AND is_active = 1 AND deleted_at IS NULL") as $staff) {
            create_notification($staff['id'], 'Order Baru', $message, 'order', $newId);
        }
        $mechanicUser = mechanic_user($row['mechanic_id']);
        if ($mechanicUser) {
            create_notification($mechanicUser['id'], 'Order Baru', $message, 'order', $newId);
        }

        log_audit('create', 'orders', $newId, null, $row);
        set_flash('Order berhasil dibuat.');
        redirect('order_detail.php?id=' . $newId);
    }
}

$title = $id ? 'Edit Order' : 'Order Baru';
require __DIR__ . '/layout/header.php';
?>

<div class="mb-6">
    <a href="<?= $id ? 'order_detail.php?id=' . $id : 'orders.php' ?>" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali</a>
    <h1 class="text-xl font-bold text-gray-800 mt-2"><?= $title ?></h1>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 max-w-3xl">
    <form method="post" class="space-y-4">
        <?= csrf_field() ?>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Customer <span class="text-red-500">*</span></label>
            <div class="flex gap-2">
                <select name="customer_id" required class="<?= $inputClass ?>">
                    <option value="">-- Pilih --</option>
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $data['customer_id'] == $c['id'] ? 'selected' : '' ?>><?= esc($c['name'] . ($c['phone'] ? ' (' . $c['phone'] . ')' : '')) ?></option>
                    <?php endforeach; ?>
                </select>
                <a href="customer_form.php" class="px-3 py-2.5 border border-gray-300 rounded-xl text-sm whitespace-nowrap hover:bg-gray-50">+ Baru</a>
            </div>
            <?php if (isset($errors['customer_id'])): ?><p class="text-red-500 text-xs mt-1"><?= esc($errors['customer_id']) ?></p><?php endif; ?>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Kendaraan (merk, tipe, tahun) <span class="text-red-500">*</span></label>
                <input type="text" name="unit_name" value="<?= esc($data['unit_name']) ?>" required maxlength="150" placeholder="Contoh: Toyota Avanza 1.3 G 2019" class="<?= $inputClass ?>">
                <?= field_error($errors, 'unit_name') ?>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Plat Nomor <span class="text-red-500">*</span></label>
                <input type="text" name="plate_number" value="<?= esc($data['plate_number']) ?>" required maxlength="15" placeholder="B 1234 ABC" class="<?= $inputClass ?> uppercase">
                <?= field_error($errors, 'plate_number') ?>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Layanan <span class="text-red-500">*</span></label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 border border-gray-200 rounded-xl p-3 max-h-60 overflow-y-auto">
                <?php foreach ($services as $s): ?>
                    <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                        <input type="checkbox" name="service_ids[]" value="<?= $s['id'] ?>" <?= in_array($s['id'], $data['service_ids']) ? 'checked' : '' ?> class="w-4 h-4 rounded border-gray-300 text-primary-600">
                        <span><?= esc($s['name']) ?> <span class="text-gray-400">(<?= $s['duration_minutes'] ?> min, <?= rupiah($s['price']) ?>)</span></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (isset($errors['service_ids'])): ?><p class="text-red-500 text-xs mt-1"><?= esc($errors['service_ids']) ?></p><?php endif; ?>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Mekanik <span class="text-red-500">*</span></label>
                <select name="mechanic_id" required class="<?= $inputClass ?>">
                    <option value="">-- Pilih --</option>
                    <?php foreach ($mechanics as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= $data['mechanic_id'] == $t['id'] ? 'selected' : '' ?>><?= esc($t['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['mechanic_id'])): ?><p class="text-red-500 text-xs mt-1"><?= esc($errors['mechanic_id']) ?></p><?php endif; ?>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Stall Servis</label>
                <select name="workbench_id" class="<?= $inputClass ?>">
                    <option value="">-- Pilih --</option>
                    <?php foreach ($workbenches as $r): ?>
                        <option value="<?= $r['id'] ?>" <?= $data['workbench_id'] == $r['id'] ? 'selected' : '' ?>><?= esc($r['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Order <span class="text-red-500">*</span></label>
                <input type="date" name="order_date" value="<?= esc($data['order_date']) ?>" required class="<?= $inputClass ?>">
                <?php if (isset($errors['order_date'])): ?><p class="text-red-500 text-xs mt-1"><?= esc($errors['order_date']) ?></p><?php endif; ?>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Jam Mulai <span class="text-red-500">*</span></label>
                <input type="time" name="start_time" value="<?= esc($data['start_time']) ?>" required class="<?= $inputClass ?>">
                <?php if (isset($errors['start_time'])): ?><p class="text-red-500 text-xs mt-1"><?= esc($errors['start_time']) ?></p><?php endif; ?>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Sumber <span class="text-red-500">*</span></label>
                <select name="source" required class="<?= $inputClass ?>">
                    <?php foreach (['walk_in', 'whatsapp', 'phone', 'online'] as $source): ?>
                        <option value="<?= $source ?>" <?= $data['source'] === $source ? 'selected' : '' ?>><?= source_label($source) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Catatan</label>
            <textarea name="notes" rows="3" class="<?= $inputClass ?>"><?= esc($data['notes']) ?></textarea>
        </div>

        <div class="flex gap-3 pt-4 border-t border-gray-100">
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2.5 px-6 rounded-xl text-sm">Simpan</button>
            <a href="orders.php" class="px-6 py-2.5 text-sm font-medium text-gray-600 border border-gray-300 rounded-xl hover:bg-gray-50">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
