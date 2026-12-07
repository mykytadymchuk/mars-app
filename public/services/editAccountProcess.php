<?php

session_start();
if (($_SESSION['logged_in'] ?? false) !== true) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../../services/databaseConnect.php';
require_once __DIR__ . '/accessFunctions.php';

$user = requireAppPermission($usersCollection, $employeesCollection, 'changePassword', '../login.php');
$token = $_POST['csrf_token'] ?? null;
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($token) ||
    !hash_equals($_SESSION['edit_account_token'] ?? '', $token) || $token === '') {
    http_response_code(403);
    exit;
}

$canChangeUsername = appCan($user, 'changeUsername');
$currentUsername = (string) $user['Логін'];
$newUsername = $canChangeUsername ? ($_POST['username'] ?? $currentUsername) : $currentUsername;
$password = $_POST['password'] ?? '';

if (!is_string($newUsername) || trim($newUsername) === '' || preg_match('/[\x00-\x1F\x7F]/', $newUsername)) {
    header('Location: ../editAccount.php?error=invalid_username');
    exit;
}
$newUsername = trim($newUsername);
$rename = $canChangeUsername && $newUsername !== $currentUsername;
if (!is_string($password) || ($password === '' && !$rename)) {
    header('Location: ../editAccount.php?error=empty_password');
    exit;
}
if ($password !== '' && (strlen($password) < 4 || str_contains($password, "\0"))) {
    header('Location: ../editAccount.php?error=invalid_password');
    exit;
}

try {
    $changes = [];
    if ($password !== '') $changes['Пароль'] = password_hash($password, PASSWORD_DEFAULT);
    $employee = null;
    if ($rename) {
        if ($usersCollection->findOne(['Логін' => $newUsername])) {
            header('Location: ../editAccount.php?error=username_exists');
            exit;
        }
        // Also enforce uniqueness when two account updates run concurrently.
        $usersCollection->createIndex(['Логін' => 1], ['unique' => true]);
        $employeeFilter = isset($user['Працівник ID']) ? ['_id' => $user['Працівник ID']] : ['Логін' => $currentUsername];
        $employee = $employeesCollection->findOne($employeeFilter);
        if ($employee) $changes['Працівник ID'] = $employee['_id'];
        $changes['Логін'] = $newUsername;
    }

    $result = $usersCollection->updateOne(
        ['_id' => $user['_id'], 'Логін' => $currentUsername, 'Роль' => $user['Роль']],
        ['$set' => $changes]
    );
    if ($result->getMatchedCount() !== 1) {
        header('Location: ../editAccount.php?error=unknown_error');
        exit;
    }
    if ($rename) {
        $_SESSION['username'] = $newUsername;
        session_regenerate_id(true);
        if ($employee) {
            $employeesCollection->updateOne(['_id' => $employee['_id']], ['$set' => ['Логін' => $newUsername]]);
        }
    }
    header('Location: ../editAccount.php?error=success');
} catch (MongoDB\Driver\Exception\BulkWriteException $exception) {
    $error = $exception->getCode() === 11000 ? 'username_exists' : 'unknown_error';
    header('Location: ../editAccount.php?error=' . $error);
} catch (Throwable $exception) {
    header('Location: ../editAccount.php?error=unknown_error');
}
exit;
