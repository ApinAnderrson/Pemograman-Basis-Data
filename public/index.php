<?php

use App\Core\Response;
use App\Models\UserModel;

ini_set('display_errors', '0');
ini_set('log_errors', '1');

require dirname(__DIR__) . '/app/bootstrap.php';

$path = $_GET['route'] ?? ($_SERVER['PATH_INFO'] ?? '/');
$method = $_SERVER['REQUEST_METHOD'];
if (($path === '/' || $path === '') && $method === 'GET') {
    header('Content-Type: text/html; charset=utf-8');
    require dirname(__DIR__) . '/app/Views/spa.php';
    return;
}

function dispatch(string $method, string $path): Response
{
    $routes = require dirname(__DIR__) . '/app/routes.php';
    $path = trim($path, '/');
    $allowed = [];

    foreach ($routes as [$verb, $pattern, $controller, $action, $roles]) {
        $expression = strtr(preg_quote($pattern, '~'), [
            preg_quote('(:num)', '~') => '([0-9]+)',
            preg_quote('(:segment)', '~') => '([^/]+)',
        ]);
        if (!preg_match("~^$expression$~D", $path, $matches)) {
            continue;
        }
        if ($method !== $verb) {
            $allowed[] = $verb;
            continue;
        }

        if (in_array($method, ['POST', 'PUT', 'DELETE'], true)
            && ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site') {
            return error_response(403, 'Permintaan lintas situs ditolak.');
        }

        if ($roles !== null || $action === 'login') {
            $cookiePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/';
            session_name('spa_native_session');
            $started = session_start([
                'use_strict_mode' => true,
                'use_only_cookies' => true,
                'cookie_path' => $cookiePath,
                'cookie_httponly' => true,
                'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'cookie_samesite' => 'Lax',
            ]);
            if (!$started) {
                return error_response(500, 'Session PHP gagal dimulai.');
            }
        }

        if ($roles !== null) {
            $id = $_SESSION['user_id'] ?? null;
            $user = $id ? (new UserModel())->find($id) : null;
            if (!$user || !$user['is_active']) {
                clear_session();
                return error_response(401, 'Silakan masuk terlebih dahulu.');
            }
            if ($roles && !in_array($user['role'], $roles, true)) {
                return error_response(403, 'Anda tidak memiliki akses ke fitur ini.');
            }
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['therapist_id'] = $user['therapist_id'];
        }

        return (new $controller())->$action(...array_slice($matches, 1));
    }

    if ($allowed) {
        return error_response(405, 'Metode HTTP tidak diizinkan.')
            ->setHeader('Allow', implode(', ', $allowed));
    }

    return error_response(404, 'Halaman atau endpoint tidak ditemukan.');
}

function error_response(int $status, string $message): Response
{
    return (new Response())->setStatusCode($status)->setJSON(['status' => false, 'message' => $message]);
}

try {
    $response = is_string($path)
        ? dispatch($method, $path)
        : error_response(400, 'Rute tidak valid.');
} catch (InvalidArgumentException $error) {
    $response = error_response(400, $error->getMessage());
} catch (PDOException $error) {
    error_log($error->getMessage());
    $response = $error->getCode() === '23000'
        ? error_response(409, 'Data duplikat atau terkait dengan data lain.')
        : error_response(500, 'Database gagal diakses. Periksa konfigurasi dan log PHP.');
} catch (Throwable $error) {
    error_log((string) $error);
    $response = error_response(500, 'Terjadi kesalahan pada server.');
}

$response->send();
