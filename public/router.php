<?php
/**
 * Точка входа для встроенного PHP-сервера (без MAMP):
 *   php -S localhost:8080 router.php
 * Запускать из папки public.
 */
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if (str_starts_with($uri, '/cats') || str_starts_with($uri, '/tools')) {
    require dirname(__DIR__) . '/api/index.php';
    return true;
}

$file = __DIR__ . $uri;
if ($uri !== '/' && is_file($file)) {
    return false;
}

if ($uri === '/' || $uri === '') {
    header('Location: /index.html');
    exit;
}

return false;
