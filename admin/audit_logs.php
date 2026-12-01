<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

$filters = [
    'user' => get_param('user') ?? '',
    'action' => get_param('action') ?? '',
    'table_name' => get_param('table_name') ?? '',
    'start_date' => get_param('start_date') ?? '',
    'end_date' => get_param('end_date') ?? '',
];

$sql = 'SELECT * FROM audit_logs WHERE 1 = 1';
$params = [];
if ($filters['user'] !== '') {
    $sql .= " AND user_name LIKE ? ESCAPE '!'";
    $params[] = like_value($filters['user']);
}
if ($filters['action'] !== '') {
    $sql .= ' AND action = ?';
    $params[] = $filters['action'];
}
if ($filters['table_name'] !== '') {
    $sql .= " AND table_name LIKE ? ESCAPE '!'";
    $params[] = like_value($filters['table_name']);
}
if ($filters['start_date'] !== '') {
    $sql .= ' AND DATE(created_at) >= ?';
    $params[] = $filters['start_date'];
}
if ($filters['end_date'] !== '') {
    $sql .= ' AND DATE(created_at) <= ?';
    $params[] = $filters['end_date'];
}
$result = paginate($sql, $params, 'created_at DESC, id DESC', get_param('page') ?? 1, 20);

// Tampilkan isi JSON old/new values dengan rapi
function audit_values($json)
{
    $values = $json ? json_decode($json, true) : null;
    if (!$values) {
        return '<p class="text-xs text-gray-400">-</p>';
    }
    return '<pre class="text-xs bg-gray-50 rounded-lg p-3 overflow-x-auto whitespace-pre-wrap">'
        . esc(json_encode($values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '</pre>';
}

$title = 'Audit Log';
require __DIR__ . '/layout/header.php';
?>

<div class="space-y-4">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <form method="get" class="flex flex-wrap gap-3 items-end">
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">User</label>
                <input type="text" name="user" value="<?= esc($filters['user']) ?>" placeholder="Cari user..." class="<?= $inputClass ?>">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Action</label>
                <select name="action" class="<?= $inputClass ?>">
                    <option value="">Semua Action</option>
                    <?php foreach (['create', 'update', 'delete', 'login', 'logout', 'check_in', 'check_out', 'update_status'] as $a): ?>
                        <option value="<?= $a ?>" <?= $filters['action'] === $a ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $a)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Tabel</label>
                <input type="text" name="table_name" value="<?= esc($filters['table_name']) ?>" placeholder="Nama tabel..." class="<?= $inputClass ?>">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Dari</label>
                <input type="date" name="start_date" value="<?= esc($filters['start_date']) ?>" class="<?= $inputClass ?>">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Sampai</label>
                <input type="date" name="end_date" value="<?= esc($filters['end_date']) ?>" class="<?= $inputClass ?>">
            </div>
            <button type="submit" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 rounded-xl text-sm">Filter</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <?php if (!$result['data']): ?>
            <p class="text-center py-12 text-gray-400">Tidak ada data audit log</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <div class="min-w-[720px] text-sm">
                    <div class="grid grid-cols-6 bg-gray-50 border-b border-gray-200 text-xs font-semibold text-gray-500 uppercase">
                        <span class="px-4 py-3">Waktu</span>
                        <span class="px-4 py-3">User</span>
                        <span class="px-4 py-3">Action</span>
                        <span class="px-4 py-3">Tabel</span>
                        <span class="px-4 py-3">Record ID</span>
                        <span class="px-4 py-3">IP</span>
                    </div>
                    <?php foreach ($result['data'] as $log): ?>
                        <!-- <details> bisa dibuka-tutup tanpa JavaScript -->
                        <details class="border-b border-gray-100 text-gray-700">
                            <summary class="grid grid-cols-6 cursor-pointer hover:bg-gray-50 list-none">
                                <span class="px-4 py-3"><?= tanggal($log['created_at'], true) ?></span>
                                <span class="px-4 py-3"><?= esc($log['user_name'] ?? '-') ?></span>
                                <span class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs bg-gray-100"><?= esc($log['action']) ?></span></span>
                                <span class="px-4 py-3"><?= esc($log['table_name']) ?></span>
                                <span class="px-4 py-3"><?= esc($log['record_id']) ?></span>
                                <span class="px-4 py-3 text-xs text-gray-500"><?= esc($log['ip_address'] ?? '-') ?></span>
                            </summary>
                            <div class="px-4 pb-4">
                                <h4 class="text-sm font-semibold text-gray-700 mb-2">Detail Perubahan</h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div><p class="text-xs font-medium text-gray-500 mb-1">Nilai Lama</p><?= audit_values($log['old_values']) ?></div>
                                    <div><p class="text-xs font-medium text-gray-500 mb-1">Nilai Baru</p><?= audit_values($log['new_values']) ?></div>
                                </div>
                            </div>
                        </details>
                    <?php endforeach; ?>
                </div>
            </div>
            <?= pagination_links($result) ?>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
