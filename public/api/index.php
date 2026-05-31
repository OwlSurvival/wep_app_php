<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = request_path();

try {
    $db = new DatabaseService(pdo());
} catch (Throwable $e) {
    json_response(['error' => 'Database connection failed', 'message' => $e->getMessage()], 503);
}

if ($path === '/cats/test' && $method === 'GET') {
    json_response(['status' => 200]);
}

if ($path === '/cats/insert-cat-records' && $method === 'POST') {
    $body = json_body();
    if ($body === [] || !array_is_list($body)) {
        json_response(['error' => 'Expected JSON array of records'], 400);
    }
    $db->store($body);
    json_response(new stdClass());
}

if ($path === '/cats/records' && $method === 'GET') {
    $date = $_GET['date'] ?? '';
    if ($date === '') {
        json_response(['error' => 'Parameter date is required'], 400);
    }
    json_response($db->getRecords($date));
}

if ($path === '/cats/record-by-id' && $method === 'GET') {
    $id = $_GET['id'] ?? '';
    if ($id === '') {
        json_response(['error' => 'Parameter id is required'], 400);
    }
    $record = $db->getRecordById($id);
    if ($record === null) {
        json_response(['error' => 'Record not found'], 404);
    }
    json_response($record);
}

if ($path === '/cats/update-record' && $method === 'POST') {
    $body = json_body();
    if ($body === []) {
        json_response(['error' => 'Expected JSON object'], 400);
    }
    $db->update($body);
    json_response(new stdClass());
}

if ($path === '/cats/record-remove' && $method === 'DELETE') {
    $id = $_GET['id'] ?? '';
    if ($id === '') {
        json_response(['error' => 'Parameter id is required'], 400);
    }
    $db->deleteRecord($id);
    json_response(new stdClass());
}

if ($path === '/cats/chart-data/eaten' && $method === 'GET') {
    $yearMonth = $_GET['year-month'] ?? '';
    if ($yearMonth === '') {
        json_response(['error' => 'Parameter year-month is required'], 400);
    }
    json_response($db->getEatenByNameYdm($yearMonth));
}

if ($path === '/cats/chart-data/mood' && $method === 'GET') {
    $yearMonth = $_GET['year-month'] ?? '';
    if ($yearMonth === '') {
        json_response(['error' => 'Parameter year-month is required'], 400);
    }
    json_response($db->getMoodNameYdm($yearMonth));
}

if ($path === '/tools/fill-by-random-data' && $method === 'GET') {
    set_time_limit(300);
    (new DevToolService($db))->fillByRandomData();
    http_response_code(200);
    exit;
}

json_response(['error' => 'Not found', 'path' => $path], 404);
