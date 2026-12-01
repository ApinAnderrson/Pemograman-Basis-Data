<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

$id = (int) (get_param('id') ?? 0);
$therapist = fetch_one('SELECT * FROM therapists WHERE id = ? AND deleted_at IS NULL', [$id]);
if (!$therapist) {
    set_flash('Terapis tidak ditemukan.', 'error');
    redirect('therapists.php');
}

if (is_post()) {
    $day = (int) post('day_of_week');
    $existing = fetch_one('SELECT * FROM therapist_schedules WHERE therapist_id = ? AND day_of_week = ?', [$id, $day]);

    if (post('action') === 'delete') {
        if ($existing) {
            db_query('DELETE FROM therapist_schedules WHERE id = ?', [$existing['id']]);
            log_audit('delete', 'therapist_schedules', $existing['id'], $existing, null);
        }
        set_flash('Jadwal ' . day_name($day) . ' berhasil dihapus.');
        redirect('therapist_schedule.php?id=' . $id);
    }

    $data = [
        'start_time' => post('start_time'),
        'end_time' => post('end_time'),
        'is_available' => post('is_available') === '1' ? 1 : 0,
    ];
    $errors = validate($data, [
        'start_time' => 'required|valid_time',
        'end_time' => 'required|valid_time',
    ]);

    if ($day < 0 || $day > 6 || $errors) {
        set_flash('Jam mulai dan jam selesai wajib diisi dengan benar.', 'error');
    } elseif ($data['start_time'] >= $data['end_time']) {
        set_flash('Jam selesai harus setelah jam mulai.', 'error');
    } elseif ($existing) {
        db_update('therapist_schedules', $data + ['updated_at' => now()], $existing['id']);
        log_audit('update', 'therapist_schedules', $existing['id'], $existing, $data);
        set_flash('Jadwal ' . day_name($day) . ' berhasil diperbarui.');
    } else {
        $data += ['therapist_id' => $id, 'day_of_week' => $day];
        $newId = db_insert('therapist_schedules', $data + ['created_at' => now(), 'updated_at' => now()]);
        log_audit('create', 'therapist_schedules', $newId, null, $data);
        set_flash('Jadwal ' . day_name($day) . ' berhasil ditambahkan.');
    }
    redirect('therapist_schedule.php?id=' . $id);
}

$schedules = [];
foreach (fetch_all('SELECT * FROM therapist_schedules WHERE therapist_id = ?', [$id]) as $row) {
    $schedules[$row['day_of_week']] = $row;
}

$title = 'Jadwal Terapis';
require __DIR__ . '/layout/header.php';
?>

<div class="mb-6">
    <a href="therapist_detail.php?id=<?= $id ?>" class="text-sm text-gray-500 hover:text-gray-700">&larr; <?= esc($therapist['name']) ?></a>
    <h1 class="text-2xl font-bold text-gray-800 mt-2">Jadwal <?= esc($therapist['name']) ?></h1>
    <p class="text-sm text-gray-500 mt-1">Kelola jadwal kerja mingguan</p>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 md:p-6 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase">
            <tr>
                <th class="px-4 py-3">Hari</th>
                <th class="px-4 py-3">Jam Mulai</th>
                <th class="px-4 py-3">Jam Selesai</th>
                <th class="px-4 py-3">Tersedia</th>
                <th class="px-4 py-3">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            <?php foreach ([1, 2, 3, 4, 5, 6, 0] as $day):
                $s = $schedules[$day] ?? null;
                $formId = 'jadwal-' . $day;
            ?>
                <tr class="<?= $s ? '' : 'bg-gray-50/50' ?>">
                    <td class="px-4 py-3 font-medium text-gray-700">
                        <?= day_name($day) ?>
                        <?php if (!$s): ?><span class="block text-xs text-gray-400 font-normal">Belum diatur</span><?php endif; ?>
                    </td>
                    <td class="px-4 py-3"><input form="<?= $formId ?>" type="time" name="start_time" value="<?= $s ? jam($s['start_time']) : '' ?>" required class="px-3 py-2 border border-gray-300 rounded-xl text-sm"></td>
                    <td class="px-4 py-3"><input form="<?= $formId ?>" type="time" name="end_time" value="<?= $s ? jam($s['end_time']) : '' ?>" required class="px-3 py-2 border border-gray-300 rounded-xl text-sm"></td>
                    <td class="px-4 py-3"><input form="<?= $formId ?>" type="checkbox" name="is_available" value="1" <?= !$s || $s['is_available'] ? 'checked' : '' ?> class="w-4 h-4 rounded border-gray-300 text-primary-600"></td>
                    <td class="px-4 py-3">
                        <div class="flex gap-1">
                            <form method="post" id="<?= $formId ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="day_of_week" value="<?= $day ?>">
                                <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white text-xs font-medium px-3 py-1.5 rounded-lg">Simpan</button>
                            </form>
                            <?php if ($s): ?>
                                <form method="post" onsubmit="return confirm('Hapus jadwal <?= day_name($day) ?>?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="day_of_week" value="<?= $day ?>">
                                    <button type="submit" class="text-red-600 hover:bg-red-50 text-xs font-medium px-3 py-1.5 rounded-lg">Hapus</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
