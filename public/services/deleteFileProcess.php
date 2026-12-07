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
$folderId = $_POST['folder'] ?? '';

try {
    $rootId = new ObjectId($id);
    $root = $filesCollection->findOne(['_id' => $rootId]);
} catch (Exception $exception) {
    $root = null;
}
if (!$root) {
    header('Location: ../files.php');
    exit;
}

try {
    $ids = [(string) $rootId => $rootId];
    $pending = [$rootId];
    while ($pending) {
        $parentId = array_pop($pending);
        foreach ($filesCollection->find(['Батьківська папка' => $parentId]) as $child) {
            $childId = $child['_id'];
            if (isset($ids[(string) $childId])) continue;
            $ids[(string) $childId] = $childId;
            $pending[] = $childId;
        }
    }

    $filter = ['_id' => ['$in' => array_values($ids)]];
    foreach ($filesCollection->find($filter) as $item) {
        if (empty($item['Файл'])) continue;
        $path = __DIR__ . '/../src/files/' . basename($item['Файл']);
        if (is_file($path)) unlink($path);
    }
    $filesCollection->deleteMany($filter);
} catch (Exception $exception) {
    // Keep the user in the current folder if deletion fails.
}

$folderQuery = $folderId !== '' ? '?folder=' . rawurlencode($folderId) : '';
header('Location: ../files.php' . $folderQuery);
exit;
