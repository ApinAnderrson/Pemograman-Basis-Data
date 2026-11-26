<?php

return [
    'host'     => getenv('SPA_DB_HOST') ?: '127.0.0.1',
    'port'     => getenv('SPA_DB_PORT') ?: '3307',
    'database' => getenv('SPA_DB_NAME') ?: 'smpdb',
    'username' => getenv('SPA_DB_USER') ?: 'root',
    'password' => getenv('SPA_DB_PASSWORD') ?: '',
];
