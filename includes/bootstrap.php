<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

require_once dirname(__DIR__) . '/config/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/services.php';

try {
    $pdo = get_db_connection();
} catch (Throwable $ex) {
    http_response_code(500);
    echo '<!doctype html><html lang="vi"><meta charset="utf-8"><title>Lỗi kết nối CSDL</title>'
        . '<body style="font-family:sans-serif;max-width:680px;margin:48px auto;padding:20px;line-height:1.6">'
        . '<h1>Không thể kết nối cơ sở dữ liệu MySQL</h1>'
        . '<p>Vui lòng kiểm tra MySQL trong XAMPP đã bật và đã import file <code>database/schema.sql</code>.</p>'
        . '</body></html>';
    exit;
}
