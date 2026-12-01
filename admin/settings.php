<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

$keys = ['recaptcha_enabled', 'recaptcha_site_key', 'recaptcha_secret_key', 'tax_enabled', 'tax_rate', 'tax_label', 'default_commission_rate'];
$settings = [];
foreach (fetch_all('SELECT `key`, value FROM settings') as $row) {
    $settings[$row['key']] = $row['value'];
}
$settings += ['recaptcha_enabled' => '0', 'recaptcha_site_key' => '', 'recaptcha_secret_key' => '', 'tax_enabled' => '0', 'tax_rate' => '0', 'tax_label' => 'Pajak', 'default_commission_rate' => '0'];

$errors = [];
if (is_post()) {
    $data = [
        'recaptcha_enabled' => post('recaptcha_enabled') === '1' ? '1' : '0',
        'recaptcha_site_key' => post('recaptcha_site_key'),
        'recaptcha_secret_key' => post('recaptcha_secret_key'),
        'tax_enabled' => post('tax_enabled') === '1' ? '1' : '0',
        'tax_rate' => post('tax_rate') !== '' ? post('tax_rate') : '0',
        'tax_label' => post('tax_label') !== '' ? post('tax_label') : 'Pajak',
        'default_commission_rate' => post('default_commission_rate') !== '' ? post('default_commission_rate') : '0',
    ];
    $errors = validate($data, [
        'recaptcha_site_key' => 'permit_empty|max_length[500]',
        'recaptcha_secret_key' => 'permit_empty|max_length[500]',
        'tax_rate' => 'decimal|greater_than_equal_to[0]|less_than_equal_to[100]',
        'tax_label' => 'max_length[100]',
        'default_commission_rate' => 'decimal|greater_than_equal_to[0]|less_than_equal_to[100]',
    ], [
        'tax_rate' => ['decimal' => 'Tarif pajak harus angka 0 - 100.', 'greater_than_equal_to' => 'Tarif pajak harus angka 0 - 100.', 'less_than_equal_to' => 'Tarif pajak harus angka 0 - 100.'],
        'default_commission_rate' => ['decimal' => 'Komisi harus angka 0 - 100.', 'greater_than_equal_to' => 'Komisi harus angka 0 - 100.', 'less_than_equal_to' => 'Komisi harus angka 0 - 100.'],
    ]);
    if ($data['recaptcha_enabled'] === '1' && ($data['recaptcha_site_key'] === '' || $data['recaptcha_secret_key'] === '')) {
        $errors['recaptcha_site_key'] = 'Site Key dan Secret Key wajib diisi untuk mengaktifkan reCAPTCHA.';
    }

    if (!$errors) {
        foreach ($keys as $key) {
            set_setting($key, $data[$key]);
        }
        log_audit('update', 'settings', 0, null, array_diff_key($data, ['recaptcha_secret_key' => 1]));
        set_flash('Pengaturan berhasil disimpan.');
        redirect('settings.php');
    }
    $settings = $data;
}

$title = 'Pengaturan';
require __DIR__ . '/layout/header.php';
?>

<form method="post" class="space-y-6 max-w-2xl">
    <?= csrf_field() ?>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-4">
        <h3 class="text-base font-semibold text-gray-800">Google reCAPTCHA</h3>
        <label class="flex items-center gap-3 cursor-pointer">
            <input type="checkbox" name="recaptcha_enabled" value="1" <?= $settings['recaptcha_enabled'] === '1' ? 'checked' : '' ?> class="w-4 h-4 rounded border-gray-300 text-primary-600">
            <span class="text-sm text-gray-700">Aktifkan reCAPTCHA di halaman login</span>
        </label>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Site Key</label>
            <input type="text" name="recaptcha_site_key" value="<?= esc($settings['recaptcha_site_key']) ?>" placeholder="Masukkan Site Key dari Google reCAPTCHA" class="<?= $inputClass ?>">
            <?= field_error($errors, 'recaptcha_site_key') ?>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Secret Key</label>
            <input type="password" name="recaptcha_secret_key" value="<?= esc($settings['recaptcha_secret_key']) ?>" placeholder="Masukkan Secret Key dari Google reCAPTCHA" class="<?= $inputClass ?>">
        </div>
        <p class="text-xs text-gray-400">Dapatkan dari <a href="https://www.google.com/recaptcha/admin" target="_blank" class="text-primary-600 hover:underline">Google reCAPTCHA Admin</a> (pilih reCAPTCHA v2 "I'm not a robot").</p>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-4">
        <h3 class="text-base font-semibold text-gray-800">Pengaturan Pajak</h3>
        <label class="flex items-center gap-3 cursor-pointer">
            <input type="checkbox" name="tax_enabled" value="1" <?= $settings['tax_enabled'] === '1' ? 'checked' : '' ?> class="w-4 h-4 rounded border-gray-300 text-primary-600">
            <span class="text-sm text-gray-700">Aktifkan Pajak</span>
        </label>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Tarif Pajak (%)</label>
                <input type="number" step="0.01" min="0" max="100" name="tax_rate" value="<?= esc($settings['tax_rate']) ?>" placeholder="0" class="<?= $inputClass ?>">
                <?= field_error($errors, 'tax_rate') ?>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Label Pajak</label>
                <input type="text" name="tax_label" value="<?= esc($settings['tax_label']) ?>" placeholder="Pajak" class="<?= $inputClass ?>">
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-4">
        <h3 class="text-base font-semibold text-gray-800">Komisi Default Terapis</h3>
        <div class="max-w-xs">
            <label class="block text-sm font-medium text-gray-700 mb-1">Komisi (%)</label>
            <input type="number" step="0.01" min="0" max="100" name="default_commission_rate" value="<?= esc($settings['default_commission_rate']) ?>" placeholder="0" class="<?= $inputClass ?>">
            <?= field_error($errors, 'default_commission_rate') ?>
            <p class="text-xs text-gray-400 mt-1">Dipakai untuk terapis baru yang komisinya dikosongkan.</p>
        </div>
    </div>

    <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2.5 px-6 rounded-xl text-sm">Simpan Pengaturan</button>
</form>

<?php require __DIR__ . '/layout/footer.php'; ?>
