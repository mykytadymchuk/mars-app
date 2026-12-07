<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../services/databaseConnect.php';
require_once __DIR__ . '/services/accessFunctions.php';
require_once __DIR__ . '/services/viewFunctions.php';
requireAppPermission($usersCollection, $employeesCollection, 'manageIncomes');

require_once __DIR__ . '/services/dateRange.php';
require_once __DIR__ . '/views/dateRangeControls.php';
require_once __DIR__ . '/views/incomeList.php';

$dateRange = DateRange::fromQuery($_GET);

$searchField = $_GET['field'] ?? 'supplier';
$search = trim($_GET['search'] ?? '');
if (!in_array($searchField, ['supplier', 'date', 'material'], true))
    $searchField = 'supplier';
$incomes = $incomesCollection->find(['incomeDate' => $dateRange->bounds()], ['sort' => ['incomeDate' => -1, 'createdAt' => -1]])->toArray();
if ($search !== '') {
    $incomes = array_values(array_filter($incomes, static function ($income) use ($searchField, $search): bool {
        if ($searchField === 'date') {
            $date = (string) ($income['incomeDate'] ?? '');
            $formattedDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? (new DateTimeImmutable($date))->format('d.m.Y') : '';
            return containsText($date, $search) || containsText($formattedDate, $search);
        }
        $value = $searchField === 'supplier' ? ($income['supplierName'] ?? '') : ($income['materialName'] ?? '');
        return containsText((string) $value, $search);
    }));
}
?>
<!doctype html>
<html lang="uk">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="icon" href="src/mars-reklama.com.ua-favicon.ico" type="image/png" />
    <link rel="stylesheet" href="styles/general-style.css" />
    <link rel="stylesheet" href="styles/table-page-style.css" />
    <link rel="stylesheet" href="styles/search-bar-style.css" />
    <link rel="stylesheet" href="styles/page-header-style.css" />
    <link rel="stylesheet" href="styles/nav-bar-style.css" />
    <title>Надходження</title>
  <link rel="stylesheet" href="styles/responsive.css" />
</head>

<body>
    <form action="" method="get">
        <?php foreach ($dateRange->custom ? $dateRange->dates() : ['week' => $dateRange->weekOffset] as $name => $value): ?>
        <input type="hidden" name="<?= htmlText($name) ?>" value="<?= htmlText($value) ?>" />
      <?php endforeach; ?>
        <header class="main-header"><img src="src/logo.jpg" alt="mars-logo" id="header-logo" draggable="false" />
            <div class="search-bar-container"><select name="field" id="income-search-select" class="search-select">
                    <option value="supplier" <?= $searchField === 'supplier' ? 'selected' : '' ?>>Постачальник</option>
                    <option value="date" <?= $searchField === 'date' ? 'selected' : '' ?>>Дата</option>
                    <option value="material" <?= $searchField === 'material' ? 'selected' : '' ?>>Матеріал</option>
                </select><input type="text" name="search" id="income-search" class="search-bar" placeholder="Пошук"
                    value="<?= htmlText($search) ?>" /><button class="search-button"><img src="src/search.png"
                        alt="search-button" draggable="false" /></button></div>
            <div class="add-new-item" id="add-new-income">+</div>
            <div class="header-right-corner">
                <p id="main-greetings">Вітаю, <?= htmlText($_SESSION['username']) ?>!</p>
            </div>
        </header>
    </form>
    <?php renderDateRangeControls($dateRange, 'incomes.php', ['field' => $searchField, 'search' => $search]); ?>
    <?php renderIncomeList($incomes, 'Не було знайдено жодного надходження!', allowDelete: true); ?>
    <script>document.getElementById('header-logo').onclick = () => location.href = 'main.php'; document.getElementById('add-new-income').onclick = () => location.href = 'addIncome.php';</script>
  <script src="scripts/chat-notifications.js" defer></script>
</body>

</html>
