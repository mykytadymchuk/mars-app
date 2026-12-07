<?php

session_start();
if (($_SESSION['logged_in'] ?? false) !== true) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../../services/databaseConnect.php';
require_once __DIR__ . '/accessFunctions.php';

use MongoDB\BSON\ObjectId;

requireAppPermission($usersCollection, $employeesCollection, 'files', '../login.php');
try {
    $id = new ObjectId((string) ($_GET['id'] ?? ''));
} catch (InvalidArgumentException | MongoDB\Driver\Exception\InvalidArgumentException $exception) {
    http_response_code(404);
    exit;
}

$item = $filesCollection->findOne(['_id' => $id]);
$storedName = $item['Файл'] ?? '';
$path = __DIR__ . '/../src/files/' . basename($storedName);
if ($storedName === '' || !is_file($path)) {
    http_response_code(404);
    exit;
}

$mime = $item['MIME тип'] ?? '';
$preview = ($_GET['preview'] ?? null) === '1';
if ($preview && (!str_starts_with($mime, 'image/') || $mime === 'image/svg+xml')) {
    http_response_code(404);
    exit;
}

$name = $item['Оригінальна назва'] ?? $item['Назва'] ?? 'file';
header('Content-Type: ' . ($preview ? $mime : 'application/octet-stream'));
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: sandbox");
header('Content-Disposition: ' . ($preview ? 'inline' : 'attachment') . "; filename*=UTF-8''" . rawurlencode($name));
readfile($path);
