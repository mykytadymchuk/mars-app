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
$name = trim($_POST['name'] ?? '');
$type = $_POST['type'] ?? '';
$folderId = $_POST['folder'] ?? '';
$parent = null;
$folderQuery = '';

if ($folderId !== '') {
    try {
        $parent = $filesCollection->findOne(['_id' => new ObjectId($folderId), 'Тип' => 'folder']);
    } catch (Exception $exception) {
        $parent = null;
    }
    if (!$parent) {
        header('Location: ../files.php');
        exit;
    }
    $folderQuery = '?folder=' . rawurlencode($folderId);
}

$fail = static function (string $error) use ($folderQuery): never {
    $separator = $folderQuery === '' ? '?' : '&';
    header('Location: ../addFile.php' . $folderQuery . $separator . 'error=' . $error);
    exit;
};
if ($name === '') $fail('empty_name');
if (!in_array($type, ['file', 'folder'], true)) $fail('invalid_file');

try {
    $parentId = $parent['_id'] ?? null;
    if ($filesCollection->findOne(['Батьківська папка' => $parentId, 'Назва' => $name])) $fail('item_exists');

    $today = new DateTimeImmutable('today', new DateTimeZone('Europe/Kyiv'));
    $document = [
        '_id' => new ObjectId(),
        'Назва' => $name,
        'Тип' => $type,
        'Батьківська папка' => $parentId,
        'Дата завантаження' => $today->format('Y-m-d'),
    ];
    if ($type === 'file') {
        $upload = $_FILES['uploadedFile'] ?? null;
        if (!$upload || $upload['error'] === UPLOAD_ERR_NO_FILE) $fail('file_required');
        if (in_array($upload['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            || $upload['size'] > 20 * 1024 * 1024) {
            $fail('file_too_large');
        }
        if ($upload['error'] !== UPLOAD_ERR_OK) $fail('invalid_file');

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
        if (!$mime) $fail('invalid_file');

        $extension = pathinfo($upload['name'], PATHINFO_EXTENSION);
        $storedName = (string) $document['_id'];
        if ($extension !== '') $storedName .= '.' . preg_replace('/[^a-zA-Z0-9]/', '', $extension);

        $directory = __DIR__ . '/../src/files/';
        if (!is_dir($directory) && !mkdir($directory, 0755, true)) $fail('invalid_file');
        if (!move_uploaded_file($upload['tmp_name'], $directory . $storedName)) $fail('invalid_file');

        $document['Файл'] = $storedName;
        $document['Оригінальна назва'] = basename($upload['name']);
        $document['MIME тип'] = $mime;
    }

    $filesCollection->insertOne($document);
    header('Location: ../files.php' . $folderQuery);
} catch (Exception $exception) {
    $fail('invalid_file');
}
exit;
