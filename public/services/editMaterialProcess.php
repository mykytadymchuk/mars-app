<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) { header('Location: ../login.php'); exit; }
require_once __DIR__ . '/../../services/databaseConnect.php';
require_once __DIR__ . '/accessFunctions.php';
require_once __DIR__ . '/materialFunctions.php';
requireAppPermission($usersCollection, $employeesCollection, 'manageMaterials', '../login.php');
use MongoDB\BSON\ObjectId;

$id = $_POST['id'] ?? '';
$back = '../editMaterial.php?id=' . urlencode($id);
try { $materialId = new ObjectId($id); } catch (Throwable $exception) { header('Location: ../materials.php'); exit; }
$material = parseMaterialForm($_POST);
if (isset($material['error'])) {
    header("Location: $back&error=" . $material['error']);
    exit;
}

try {
    $result = $materialsCollection->updateOne(['_id' => $materialId], ['$set' => $material + ['updatedAt' => new MongoDB\BSON\UTCDateTime()]]);
    if ($result->getMatchedCount() === 0) { header('Location: ../materials.php'); exit; }
    header('Location: ../materials.php'); exit;
} catch (Throwable $exception) { header("Location: $back&error=unknown_error"); exit; }
