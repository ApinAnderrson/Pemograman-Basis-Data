<?php
require_once __DIR__ . '/../includes/init.php';

$me = require_login(['owner']);

if (is_post()) {
    $id = (int) post('id');
    $target = fetch_one('SELECT * FROM users WHERE id = ? AND deleted_at IS NULL', [$id]);

    if (!$target) {
        set_flash('User tidak ditemukan.', 'error');
    } elseif (post('action') === 'reset') {
        // Password baru acak, ditampilkan sekali ke owner
        $newPassword = bin2hex(random_bytes(4));
        db_update('users', ['password' => password_hash($newPassword, PASSWORD_DEFAULT), 'updated_at' => now()], $id);
        log_audit('update', 'users', $id, null, ['action' => 'reset_password', 'username' => $target['username']]);
        set_flash("Password user \"{$target['username']}\" berhasil direset. Password baru: {$newPassword}");
    } elseif (post('action') === 'delete') {
        $bookingCount = (int) fetch_value('SELECT COUNT(*) FROM bookings WHERE created_by = ? AND deleted_at IS NULL', [$id]);
        $txCount = (int) fetch_value('SELECT COUNT(*) FROM transactions WHERE (staff_id = ? OR created_by = ?) AND deleted_at IS NULL', [$id, $id]);

        if ($id === (int) $me['id']) {
            set_flash('Tidak bisa menghapus akun sendiri.', 'error');
        } elseif ($bookingCount > 0 || $txCount > 0) {
            set_flash("User tidak dapat dihapus karena masih memiliki {$bookingCount} booking dan {$txCount} transaksi.", 'error');
        } else {
            soft_delete('users', $id);
            log_audit('delete', 'users', $id, ['username' => $target['username'], 'full_name' => $target['full_name']], null);
            set_flash('User berhasil dihapus.');
        }
    }
    redirect('users.php');
}

$role = get_param('role') ?? '';
$search = get_param('search') ?? '';
$sql = 'SELECT id, username, email, full_name, role, is_active, last_login FROM users WHERE deleted_at IS NULL';
$params = [];
if ($role !== '') {
    $sql .= ' AND role = ?';
    $params[] = $role;
}
if ($search !== '') {
    $sql .= " AND (username LIKE ? ESCAPE '!' OR full_name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!')";
    $params = array_merge($params, [like_value($search), like_value($search), like_value($search)]);
}
$result = paginate($sql, $params, 'id ASC', get_param('page') ?? 1, 15);

$title = 'Users';
require __DIR__ . '/layout/header.php';
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <h1 class="text-xl md:text-2xl font-bold text-gray-800">Users</h1>
        <p class="text-sm text-gray-500 mt-0.5">Kelola akun pengguna aplikasi</p>
    </div>
    <a href="user_form.php" class="inline-flex items-center justify-center bg-primary-600 hover:bg-primary-700 text-white font-medium py-2.5 px-5 rounded-xl text-sm">+ Tambah User</a>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 md:p-6">
    <form method="get" class="mb-4 flex flex-wrap gap-2">
        <input type="text" name="search" value="<?= esc($search) ?>" placeholder="Cari username, nama, email..." class="<?= $inputClass ?> max-w-xs">
        <select name="role" class="<?= $inputClass ?> max-w-[180px]">
            <option value="">Semua Role</option>
            <?php foreach (['owner', 'staff', 'therapist'] as $r): ?>
                <option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= role_label($r) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 rounded-xl text-sm">Filter</button>
    </form>

    <?php if (!$result['data']): ?>
        <p class="text-center py-12 text-gray-400">Belum ada data user</p>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200 text-left text-xs font-semibold text-gray-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Username</th>
                        <th class="px-4 py-3">Nama Lengkap</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Login Terakhir</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    <?php foreach ($result['data'] as $row): ?>
                        <tr>
                            <td class="px-4 py-3 font-medium text-gray-800"><?= esc($row['username']) ?></td>
                            <td class="px-4 py-3"><?= esc($row['full_name']) ?></td>
                            <td class="px-4 py-3"><?= esc($row['email']) ?></td>
                            <td class="px-4 py-3"><?= role_label($row['role']) ?></td>
                            <td class="px-4 py-3"><?= badge($row['is_active'] ? 'active' : 'inactive') ?></td>
                            <td class="px-4 py-3 whitespace-nowrap"><?= tanggal($row['last_login'], true) ?></td>
                            <td class="px-4 py-3">
                                <div class="flex gap-1">
                                    <a href="user_form.php?id=<?= $row['id'] ?>" class="text-gray-600 hover:bg-gray-100 text-xs font-medium px-2 py-1 rounded-lg">Edit</a>
                                    <form method="post" onsubmit="return confirm('Reset password user <?= esc($row['username']) ?>?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="reset">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <button type="submit" class="text-amber-600 hover:bg-amber-50 text-xs font-medium px-2 py-1 rounded-lg">Reset Password</button>
                                    </form>
                                    <?php if ($row['id'] != $me['id']): ?>
                                        <form method="post" onsubmit="return confirm('Hapus user <?= esc($row['username']) ?>?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                            <button type="submit" class="text-red-600 hover:bg-red-50 text-xs font-medium px-2 py-1 rounded-lg">Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= pagination_links($result) ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
