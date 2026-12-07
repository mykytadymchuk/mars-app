<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../services/databaseConnect.php';
require_once __DIR__ . '/services/accessFunctions.php';
$user = requireAppPermission($usersCollection, $employeesCollection, 'viewOrders');
require_once __DIR__ . '/services/orderFunctions.php';
require_once __DIR__ . '/services/dateRange.php';
require_once __DIR__ . '/views/dateRangeControls.php';

$dateRange = DateRange::fromQuery($_GET);
$searchField = $_GET['field'] ?? 'customer'; $search = trim((string) ($_GET['search'] ?? ''));
if (!in_array($searchField, ['customer', 'number', 'status'], true)) $searchField = 'customer';
$manager = orderIsManager($user); $designer = orderIsDesigner($user); $printer = orderIsPrinter($user); $postworker = orderIsPostworker($user);
$ordersFilter = ['createdDate' => $dateRange->bounds()];
$ordersFilter += orderVisibilityFilter($user);
$orders = $ordersCollection->find($ordersFilter, ['sort' => ['createdAt' => -1]])->toArray();
if ($search !== '') {
    $orders = array_values(array_filter($orders, static function ($order) use ($searchField, $search): bool {
        $value = $searchField === 'customer' ? ($order['customerName'] ?? '') : ($searchField === 'status' ? ($order['status'] ?? '') : substr((string) ($order['_id'] ?? ''), -6));
        return containsText((string) $value, $search);
    }));
}
$ordersByDate = [];
foreach ($orders as $order) $ordersByDate[$order['createdDate'] ?? ''][] = $order;
?>
<!doctype html><html lang="uk"><head>
  <meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="icon" href="src/mars-reklama.com.ua-favicon.ico" type="image/png" /><link rel="stylesheet" href="styles/general-style.css" /><link rel="stylesheet" href="styles/table-page-style.css" /><link rel="stylesheet" href="styles/search-bar-style.css" /><link rel="stylesheet" href="styles/page-header-style.css" /><link rel="stylesheet" href="styles/nav-bar-style.css" /><link rel="stylesheet" href="styles/order-style.css" />
  <title>Замовлення</title><link rel="stylesheet" href="styles/responsive.css" />
</head><body>
  <form action="" method="get">
      <?php foreach ($dateRange->custom ? $dateRange->dates() : ['week' => $dateRange->weekOffset] as $name => $value): ?>
        <input type="hidden" name="<?= htmlText($name) ?>" value="<?= htmlText($value) ?>" />
      <?php endforeach; ?>
      <header class="main-header"><img src="src/logo.jpg" alt="mars-logo" id="header-logo" draggable="false" />
    <div class="search-bar-container"><select name="field" class="search-select"><option value="customer" <?= $searchField === 'customer' ? 'selected' : '' ?>>Клієнт</option><option value="number" <?= $searchField === 'number' ? 'selected' : '' ?>>Номер</option><option value="status" <?= $searchField === 'status' ? 'selected' : '' ?>>Статус</option></select><input type="text" name="search" class="search-bar" placeholder="Пошук" value="<?= htmlText($search) ?>" /><button class="search-button"><img src="src/search.png" alt="Пошук" /></button></div>
    <?php if ($manager): ?><div class="add-new-item" id="add-new-order">+</div><?php endif; ?>
    <div class="header-right-corner"><p id="main-greetings">Вітаю, <?= htmlText($_SESSION['username']) ?>!</p></div>
  </header></form>
  <?php renderDateRangeControls($dateRange, 'orders.php', ['field' => $searchField, 'search' => $search]); ?>
  <main class="main-body orders-list">
    <?php if (!$orders): ?><p class="none-message">Замовлень за цей період не знайдено.</p><?php endif; ?>
    <?php foreach ($ordersByDate as $date => $dayOrders): ?><section class="orders-date-group"><h2><?= htmlText((new DateTimeImmutable($date))->format('d.m.Y')) ?></h2>
      <?php foreach ($dayOrders as $order): ?>
        <?php $status = (string) ($order['status'] ?? 'Створено'); $statusClass = $status === 'Готове' ? 'status-complete' : ($status === 'Скасовано' ? 'status-cancelled' : 'status-active'); $orderId = (string) $order['_id']; ?>
        <article class="order-card"><div class="order-card-heading"><div><p class="order-number">ЗАМОВЛЕННЯ №<?= htmlText(substr($orderId, -6)) ?></p><h3><?= htmlText($order['customerName'] ?? '') ?></h3></div><span class="order-status <?= $statusClass ?>"><?= htmlText($status) ?></span></div>
          <div class="order-card-summary"><span><?= count($order['items'] ?? []) ?> позицій</span><span>Створено <?= htmlText(orderFormatDateTime($order['createdAt'] ?? null)) ?></span><span><?= htmlText($order['createdBy']['username'] ?? '') ?></span><?php if (!empty($order['assignedDesignerUsername'])): ?><span>Дизайнер: <?= htmlText($order['assignedDesignerUsername']) ?></span><?php endif; ?></div>
          <ul><?php foreach (($order['items'] ?? []) as $item): ?><li><?= htmlText($item['printType'] ?? '') ?> · <?= htmlText($item['materialName'] ?? '') ?><?php if (!empty($item['parameters'])): ?> (<?= htmlText(implode(', ', array_map(static fn($parameter) => (string) ($parameter['value'] ?? ''), orderValues($item['parameters'])))) ?>)<?php endif; ?></li><?php endforeach; ?></ul>
          <div class="order-card-actions"><a class="order-action-button" href="order.php?id=<?= rawurlencode($orderId) ?>">Відкрити замовлення</a>
            <?php if (($designer && $status === 'Створено' && empty($order['assignedDesignerId'])) || ($printer && $status === 'Очікує виконання') || ($postworker && $status === 'Очікує постобробки')): ?><form method="post" action="services/orderActionProcess.php"><input type="hidden" name="id" value="<?= htmlText($orderId) ?>" /><input type="hidden" name="action" value="<?= $designer ? 'designer_accept' : ($printer ? 'printer_accept' : 'postworker_accept') ?>" /><button class="order-action-button" type="submit">Прийняти</button></form><?php endif; ?>
            <?php if ($manager && $status !== 'Готове' && orderIsResponsibleManager($order, $user)): ?><a class="order-action-button" href="addOrder.php?id=<?= rawurlencode($orderId) ?>">Редагувати</a><?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </section><?php endforeach; ?>
  </main>
  <script>
    document.getElementById('header-logo').onclick = () => location.href = 'main.php';
    document.getElementById('add-new-order')?.addEventListener('click', () => location.href = 'addOrder.php');
  </script>
  <script src="scripts/chat-notifications.js" defer></script>
</body></html>
