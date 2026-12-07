<?php

session_start();
if (($_SESSION['logged_in'] ?? false) !== true) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../../services/databaseConnect.php';
require_once __DIR__ . '/accessFunctions.php';
require_once __DIR__ . '/orderServiceFunctions.php';

requireAppPermission($usersCollection, $employeesCollection, 'manageOrderServices', '../login.php');

$token = $_POST['csrf_token'] ?? null;
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($token) || $token === ''
    || !hash_equals($_SESSION['order_services_token'] ?? '', $token)) {
    http_response_code(403);
    exit;
}

$category = $_POST['category'] ?? '';
$action = $_POST['action'] ?? '';
$name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
if (!is_string($category) || !isset(ORDER_SERVICE_CATEGORIES[$category])
    || !in_array($action, ['add', 'remove'], true)
    || !preg_match('/\A[^\p{C}]{1,100}\z/u', $name)) {
    header('Location: ../orderServices.php?status=invalid');
    exit;
}

try {
    setOrderServiceActive($db->selectCollection('orderServices'), $category, $name, $action === 'add');
    header('Location: ../orderServices.php?status=' . ($action === 'add' ? 'added' : 'removed'));
} catch (MongoDB\Driver\Exception\RuntimeException $exception) {
    header('Location: ../orderServices.php?status=failed');
}
exit;
