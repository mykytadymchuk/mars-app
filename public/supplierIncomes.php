<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../services/databaseConnect.php';
require_once __DIR__ . '/services/accessFunctions.php';
require_once __DIR__ . '/services/viewFunctions.php';
requireAppPermission($usersCollection, $employeesCollection, 'manageIncomes');
use MongoDB\BSON\ObjectId;

$supplierId = (string) ($_GET['supplierId'] ?? '');
try { $supplierObjectId = new ObjectId($supplierId); } catch (Throwable $e) { header('Location: suppliers.php'); exit; }
$supplier = $suppliersCollection->findOne(['_id' => $supplierObjectId]);
if (!$supplier) { header('Location: suppliers.php'); exit; }
require_once __DIR__ . '/services/dateRange.php';
require_once __DIR__ . '/views/dateRangeControls.php';
require_once __DIR__ . '/views/incomeList.php';

$dateRange = DateRange::fromQuery($_GET);
$supplierName = (string) ($supplier['Постачальник'] ?? '');
$emptyMessage = 'Надходжень від цього постачальника за період не знайдено.';
$incomes = $incomesCollection->find([
    'incomeDate' => $dateRange->bounds(),
    '$or' => [['supplierId' => $supplierObjectId], ['supplierName' => $supplierName]]
], ['sort' => ['incomeDate' => -1, 'createdAt' => -1]])->toArray();
if (($_GET['report'] ?? null) === 'pdf') {
    require_once __DIR__ . '/services/pdfReport.php';
    $dates = $dateRange->dates();
    downloadPdfReport(
        'supplierIncomes-' . $dates['start'] . '_' . $dates['end'] . '.pdf',
        'Надходження від постачальника',
        $supplierName,
        $dateRange->start,
        $dateRange->end,
        ['Дата', 'Матеріал', 'Параметри', 'Кількість'],
        incomeReportRows($incomes),
        $emptyMessage
    );
}
?>
<!doctype html>
<html lang="uk"><head>
  <meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="icon" href="src/mars-reklama.com.ua-favicon.ico" type="image/png" /><link rel="stylesheet" href="styles/general-style.css" /><link rel="stylesheet" href="styles/table-page-style.css" /><link rel="stylesheet" href="styles/page-header-style.css" /><link rel="stylesheet" href="styles/nav-bar-style.css" /><link rel="stylesheet" href="styles/responsive.css" />
  <title>Надходження — <?= htmlText($supplierName) ?></title>
</head><body>
  <div class="main-header"><img src="src/logo.jpg" alt="mars-logo" id="header-logo" draggable="false" /><div class="header-right-corner"><p id="main-greetings"><?= htmlText($supplierName) ?> · Надходження</p></div></div>
  <?php renderDateRangeControls($dateRange, 'supplierIncomes.php', ['supplierId' => $supplierId], true); ?>
  <?php renderIncomeList($incomes, $emptyMessage, $supplierName, $dateRange->start->getTimezone()); ?>
  <script>document.getElementById('header-logo').onclick = () => location.href = 'main.php';</script>
  <script src="scripts/chat-notifications.js" defer></script>
</body></html>
