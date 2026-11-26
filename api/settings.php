<?php
// Pengaturan aplikasi (reCAPTCHA, pajak, komisi default).
require_once __DIR__ . '/../includes/init.php';

// GET api/settings.php?action=recaptcha  (publik, dipakai halaman login)
if ($method === 'GET' && $action === 'recaptcha') {
    json_response([
        'status' => true,
        'data' => [
            'recaptcha' => [
                'enabled' => get_setting('recaptcha_enabled', '0') === '1',
                'site_key' => get_setting('recaptcha_site_key', ''),
            ],
            'tax' => [
                'enabled' => get_setting('tax_enabled', '0') === '1',
                'rate' => (float) get_setting('tax_rate', '0'),
                'label' => get_setting('tax_label', 'Pajak'),
            ],
        ],
    ]);
}

require_login(['owner']);

// GET api/settings.php
if ($method === 'GET' && $action === '') {
    json_response([
        'status' => true,
        'data' => fetch_all('SELECT * FROM settings'),
    ]);
}

// PUT api/settings.php
if ($method === 'PUT' && $action === '') {
    $input = get_input();

    $rules = [
        'recaptcha_enabled' => 'in_list[0,1]',
        'recaptcha_site_key' => 'permit_empty|max_length[500]',
        'recaptcha_secret_key' => 'permit_empty|max_length[500]',
        'tax_enabled' => 'in_list[0,1]',
        'tax_rate' => 'permit_empty|decimal|greater_than_equal_to[0]|less_than_equal_to[100]',
        'tax_label' => 'permit_empty|max_length[100]',
        'default_commission_rate' => 'permit_empty|decimal|greater_than_equal_to[0]|less_than_equal_to[100]',
    ];

    foreach ($input as $key => $value) {
        if (!isset($rules[$key])) {
            continue;
        }

        $errors = validate([$key => $value], [$key => $rules[$key]]);
        if ($errors) {
            json_error("Nilai tidak valid untuk {$key}.", 422, $errors);
        }
        if (mb_strlen((string) $value) > 500) {
            json_error("Nilai tidak valid untuk {$key}.", 422, [$key => "Nilai {$key} tidak valid (max_length)."]);
        }

        set_setting($key, (string) $value);
    }

    json_response(['status' => true, 'message' => 'Pengaturan berhasil disimpan.']);
}

not_found_route();
