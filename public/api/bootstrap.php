<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/src/DatabaseService.php';
require_once __DIR__ . '/src/DevToolService.php';

function db_config(): array
{
    static $config = null;
    if ($config === null) {
        $path = dirname(__DIR__) . '/config/database.php';
        if (!is_file($path)) {
            throw new RuntimeException('Создайте config/database.php из config/database.php.example');
        }
        $config = require $path;
    }
    return $config;
}

function pdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = db_config();
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $c['host'],
            (int) $c['port'],
            $c['dbname'],
            $c['charset']
        );
        $pdo = new PDO($dsn, $c['user'], $c['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

function json_response(mixed $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        json_response(['error' => 'Invalid JSON body'], 400);
    }
    return $decoded;
}

function request_path(): string
{
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    return rtrim($uri, '/') ?: '/';
}
