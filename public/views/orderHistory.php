<?php
require_once __DIR__ . '/dateRangeControls.php';

function renderOrderHistory(
    string $title,
    string $subject,
    DateRange $dateRange,
    string $page,
    array $parameters,
    array $orders,
    string $emptyMessage,
    string $fallbackCustomer = ''
): void {
    $ordersByDate = [];
    foreach ($orders as $order) {
        $ordersByDate[$order['createdDate'] ?? ''][] = $order;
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
    <link rel="stylesheet" href="styles/order-style.css" />
    <link rel="stylesheet" href="styles/responsive.css" />
    <title><?= htmlText($title) ?> — <?= htmlText($subject) ?></title>
</head>
<body>
    <div class="main-header">
        <img src="src/logo.jpg" alt="mars-logo" id="header-logo" draggable="false" />
        <div class="header-right-corner">
            <p id="main-greetings"><?= htmlText($subject) ?> · Замовлення</p>
        </div>
    </div>
    <?php renderDateRangeControls($dateRange, $page, $parameters, true); ?>
    <main class="main-body orders-list">
        <?php if (!$orders): ?>
            <p class="none-message"><?= htmlText($emptyMessage) ?></p>
        <?php endif; ?>
        <?php foreach ($ordersByDate as $date => $dayOrders): ?>
            <section class="orders-date-group">
                <h2><?= (new DateTimeImmutable($date, $dateRange->start->getTimezone()))->format('d.m.Y') ?></h2>
                <?php foreach ($dayOrders as $order): ?>
                    <?php
                    $orderId = (string) $order['_id'];
                    $status = (string) ($order['status'] ?? 'Створено');
                    $statusClass = match ($status) {
                        'Готове' => 'status-complete',
                        'Скасовано' => 'status-cancelled',
                        default => 'status-active',
                    };
                    $items = $order['items'] ?? [];
                    ?>
                    <article class="order-card">
                        <div class="order-card-heading">
                            <div>
                                <p class="order-number">ЗАМОВЛЕННЯ №<?= htmlText(substr($orderId, -6)) ?></p>
                                <h3><?= htmlText($order['customerName'] ?? $fallbackCustomer) ?></h3>
                            </div>
                            <span class="order-status <?= $statusClass ?>"><?= htmlText($status) ?></span>
                        </div>
                        <div class="order-card-summary">
                            <span><?= count($items) ?> позицій</span>
                            <span>Створено <?= htmlText(orderFormatDateTime($order['createdAt'] ?? null)) ?></span>
                        </div>
                        <ul>
                            <?php foreach ($items as $item): ?>
                                <li><?= htmlText($item['printType'] ?? '') ?> · <?= htmlText($item['materialName'] ?? '') ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="order-card-actions">
                            <a class="order-action-button" href="order.php?id=<?= rawurlencode($orderId) ?>">Відкрити замовлення</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </main>
    <script>document.getElementById('header-logo').onclick = () => location.href = 'main.php';</script>
    <script src="scripts/chat-notifications.js" defer></script>
</body>
</html>
    <?php
}
