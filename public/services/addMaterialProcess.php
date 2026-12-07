<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) { header('Location: ../login.php'); exit; }
require_once __DIR__ . '/../../services/databaseConnect.php';
require_once __DIR__ . '/accessFunctions.php';
require_once __DIR__ . '/materialFunctions.php';
requireAppPermission($usersCollection, $employeesCollection, 'manageMaterials', '../login.php');

$material = parseMaterialForm($_POST);
if (isset($material['error'])) {
    header("Location: ../addMaterial.php?error=" . $material['error']);
    exit;
}

try {
    $materialsCollection->insertOne($material + ['createdAt' => new MongoDB\BSON\UTCDateTime()]);
    header('Location: ../materials.php'); exit;
} catch (Throwable $exception) {
    header('Location: ../addMaterial.php?error=unknown_error'); exit;
}
