<?php
session_start(); if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../services/databaseConnect.php';
require_once __DIR__ . '/services/accessFunctions.php';
requireAppPermission($usersCollection, $employeesCollection, 'files');
use MongoDB\BSON\ObjectId;
$id = $_GET['id'] ?? ''; try { $item = $filesCollection->findOne(['_id' => new ObjectId($id)]); } catch (Exception $e) { $item = null; } if (!$item) { header('Location: files.php'); exit; }
$back = 'files.php' . (!empty($item['Батьківська папка']) ? '?folder=' . rawurlencode((string) $item['Батьківська папка']) : ''); $error = $_GET['error'] ?? '';
$messages = ['empty_name' => 'Введіть назву.', 'item_exists' => 'Елемент з такою назвою вже існує в цій папці.'];
?>
<!doctype html><html lang="uk"><head><meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1.0" /><link rel="icon" href="src/mars-reklama.com.ua-favicon.ico" type="image/png" /><link rel="stylesheet" href="styles/form-style.css" /><link rel="stylesheet" href="styles/general-style.css" /><title>Редагування файлу</title>  <link rel="stylesheet" href="styles/responsive.css" />
</head><body><div class="main-header"><img src="src/logo.jpg" alt="mars-logo" id="header-logo" draggable="false" /><div class="header-right-corner"><p id="main-greetings">Вітаю, <?= htmlspecialchars($_SESSION['username']) ?>!</p></div></div><div class="main-body"><p class="page-title">РЕДАГУВАННЯ <?= ($item['Тип'] ?? '') === 'folder' ? 'ПАПКИ' : 'ФАЙЛУ' ?></p><form action="services/editFileProcess.php" method="post"><input type="hidden" name="id" value="<?= htmlspecialchars($id) ?>" /><div class="form-row"><label class="form-element" for="fileName">Назва</label><input id="fileName" name="name" class="text-input" value="<?= htmlspecialchars($item['Назва'] ?? '') ?>" required /></div><div class="form-buttons"><input type="submit" value="Змінити" class="submit-button" /><button type="button" id="cancel-button">Скасувати</button></div></form></div><?php if (isset($messages[$error])): ?><script>alert(<?= json_encode($messages[$error]) ?>);</script><?php endif; ?><script>const back=<?= json_encode($back) ?>;document.getElementById('header-logo').onclick=()=>location.href='main.php';document.getElementById('cancel-button').onclick=()=>location.href=back;</script>  <script src="scripts/chat-notifications.js" defer></script>
</body></html>
