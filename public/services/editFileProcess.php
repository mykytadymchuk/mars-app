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
$id = $_POST['id'] ?? '';
$name = trim($_POST['name'] ?? '');

try {
    $objectId = new ObjectId($id);
    $item = $filesCollection->findOne(['_id' => $objectId]);
} catch (Exception $exception) {
    $item = null;
}
if (!$item) {
    header('Location: ../files.php');
    exit;
}

$back = '../editFile.php?id=' . rawurlencode($id);
if ($name === '') {
    header('Location: ' . $back . '&error=empty_name');
    exit;
}

try {
    $parentId = $item['Батьківська папка'] ?? null;
    $duplicate = $filesCollection->findOne([
        'Батьківська папка' => $parentId,
        'Назва' => $name,
        '_id' => ['$ne' => $objectId],
    ]);
    if ($duplicate) {
        header('Location: ' . $back . '&error=item_exists');
        exit;
    }

    $filesCollection->updateOne(['_id' => $objectId], ['$set' => ['Назва' => $name]]);
    $folderQuery = $parentId ? '?folder=' . rawurlencode((string) $parentId) : '';
    header('Location: ../files.php' . $folderQuery);
} catch (Exception $exception) {
    header('Location: ' . $back . '&error=empty_name');
}
exit;
