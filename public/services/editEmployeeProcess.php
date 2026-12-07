<?php

session_start();
if (($_SESSION['logged_in'] ?? false) !== true) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../../services/databaseConnect.php';
require_once __DIR__ . '/accessFunctions.php';

use MongoDB\BSON\ObjectId;

requireAppPermission($usersCollection, $employeesCollection, 'manageEmployees', '../login.php');

$id = $_POST['id'] ?? '';
$lastName = trim($_POST['employeeLastName'] ?? '');
$firstName = trim($_POST['employeeFirstName'] ?? '');
$role = trim($_POST['employeeRole'] ?? '');
$phone = trim($_POST['employeePhone'] ?? '');
$back = '../editEmployee.php?id=' . urlencode($id);
$fail = static function (string $error) use ($back): never {
    header('Location: ' . $back . '&error=' . $error);
    exit;
};

try {
    $employeeId = new ObjectId($id);
} catch (Exception $exception) {
    header('Location: ../employees.php');
    exit;
}
if ($lastName === '' || $firstName === '') $fail('empty_name');
if ($role === '') $fail('invalid_role');
if (!preg_match('/^\+380\d{9}$/', $phone)) $fail('incorrect_phone_number_format');

try {
    $employee = $employeesCollection->findOne(['_id' => $employeeId]);
    if (!$employee) {
        header('Location: ../employees.php');
        exit;
    }

    if ($rolesCollection->countDocuments() === 0) {
        $defaultRoles = ['Менеджер', 'Дизайнер', 'Бухгалтер', 'Друкар', 'Працівник постобробки'];
        $rolesCollection->insertMany(array_map(static fn ($name) => ['Назва' => $name], $defaultRoles));
    }
    if (!$rolesCollection->findOne(['Назва' => $role])) $fail('invalid_role');
    if ($employeesCollection->findOne(['Номер телефону' => $phone, '_id' => ['$ne' => $employeeId]])) $fail('employee_exists');

    $reserved = ['_id', 'Прізвище', "Ім'я", 'Роль', 'Номер телефону', 'Дата прийняття на роботу', 'Фото', 'Логін', 'Перший пароль', 'Статус'];
    $custom = [];
    $values = $_POST['customFieldValue'] ?? [];
    foreach ($_POST['customFieldName'] ?? [] as $index => $name) {
        $name = trim($name);
        $value = trim($values[$index] ?? '');
        if ($name === '' || $value === '' || in_array($name, $reserved, true)
            || str_starts_with($name, '$') || str_contains($name, '.') || str_contains($name, "\0")) {
            continue;
        }
        $custom[$name] = $value;
    }

    $changes = ['Прізвище' => $lastName, "Ім'я" => $firstName, 'Роль' => $role, 'Номер телефону' => $phone] + $custom;
    if (!isset($employee['Статус'])) $changes['Статус'] = 'Працює';

    $upload = $_FILES['employeePhoto'] ?? null;
    if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
        if (in_array($upload['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            || $upload['size'] > 20 * 1024 * 1024) {
            $fail('too_large_file');
        }
        if ($upload['error'] !== UPLOAD_ERR_OK) $fail('unknown_error');

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($extensions[$mime])) $fail('unknown_error');

        $directory = __DIR__ . '/../src/employees/';
        if (!is_dir($directory)) mkdir($directory, 0755, true);
        $photoName = $id . '.' . $extensions[$mime];
        $previousPhoto = $employee['Фото'] ?? null;
        if ($previousPhoto && $previousPhoto !== $photoName && file_exists($directory . $previousPhoto)) {
            unlink($directory . $previousPhoto);
        }
        if (!move_uploaded_file($upload['tmp_name'], $directory . $photoName)) $fail('unknown_error');
        $changes['Фото'] = $photoName;
    }

    $removedFields = [];
    foreach ($employee as $name => $value) {
        if (!in_array($name, $reserved, true) && !array_key_exists($name, $custom)) $removedFields[$name] = '';
    }
    $updates = ['$set' => $changes];
    if ($removedFields) $updates['$unset'] = $removedFields;
    $employeesCollection->updateOne(['_id' => $employeeId], $updates);

    $account = $usersCollection->findOne(['Працівник ID' => $employeeId]);
    if (!$account && !empty($employee['Логін'])) {
        $account = $usersCollection->findOne(['Логін' => $employee['Логін']]);
    }
    if ($account) {
        $usersCollection->updateOne(['_id' => $account['_id']], ['$set' => ['Роль' => $role]]);
    }
    header('Location: ../employees.php');
} catch (Exception $exception) {
    $fail('unknown_error');
}
exit;
