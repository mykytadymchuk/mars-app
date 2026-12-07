<?php

session_start();
if (($_SESSION['logged_in'] ?? false) !== true) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/../services/databaseConnect.php';
require_once __DIR__ . '/services/accessFunctions.php';
require_once __DIR__ . '/services/orderServiceFunctions.php';
require_once __DIR__ . '/services/viewFunctions.php';

$user = requireAppPermission($usersCollection, $employeesCollection, 'manageOrderServices');
$catalog = orderServiceCatalog($db->selectCollection('orderServices'));
$_SESSION['order_services_token'] ??= bin2hex(random_bytes(32));
$token = $_SESSION['order_services_token'];
$message = match ($_GET['status'] ?? '') {
    'added' => 'Послуга доступна для нових позицій замовлень.',
    'removed' => 'Послугу вилучено зі списку. Збережені замовлення не змінено.',
    'invalid' => 'Введіть назву послуги від 1 до 100 символів.',
    'failed' => 'Не вдалося зберегти зміни.',
    default => '',
};
?>
<!doctype html>
<html lang="uk">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="icon" href="src/mars-reklama.com.ua-favicon.ico" />
    <link rel="stylesheet" href="styles/general-style.css" />
    <link rel="stylesheet" href="styles/table-page-style.css" />
    <link rel="stylesheet" href="styles/page-header-style.css" />
    <link rel="stylesheet" href="styles/nav-bar-style.css" />
    <link rel="stylesheet" href="styles/responsive.css" />
    <title>Послуги</title>
</head>
<body>
    <header class="main-header">
        <a href="main.php"><img src="src/logo.jpg" alt="На головну" id="header-logo" /></a>
        <div class="header-right-corner"><p id="main-greetings">Вітаю, <?= htmlText($user['Логін']) ?>!</p></div>
    </header>
    <main class="main-body">
        <h1 class="material-type" style="margin-top: 0">Послуги</h1>
        <?php if ($message !== ''): ?><p class="table" role="status"><?= htmlText($message) ?></p><?php endif; ?>
        <?php foreach (ORDER_SERVICE_CATEGORIES as $category => $title): ?>
            <section class="table" aria-labelledby="<?= htmlText($category) ?>-title">
                <h2 class="table-header" id="<?= htmlText($category) ?>-title"><?= htmlText($title) ?></h2>
                <form class="income-range-form" action="services/orderServiceProcess.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlText($token) ?>" />
                    <input type="hidden" name="category" value="<?= htmlText($category) ?>" />
                    <input type="hidden" name="action" value="add" />
                    <label>Назва послуги <input name="name" type="text" maxlength="100" required /></label>
                    <button type="submit">Додати</button>
                </form>
                <?php if (!$catalog[$category]): ?>
                    <hr />
                    <p>Немає доступних послуг.</p>
                <?php else: ?>
                    <?php foreach ($catalog[$category] as $name): ?>
                        <hr />
                        <div class="table-element">
                            <p class="material-position"><?= htmlText($name) ?></p>
                            <form class="right-side income-delete-form" action="services/orderServiceProcess.php" method="post">
                                <input type="hidden" name="csrf_token" value="<?= htmlText($token) ?>" />
                                <input type="hidden" name="category" value="<?= htmlText($category) ?>" />
                                <input type="hidden" name="action" value="remove" />
                                <input type="hidden" name="name" value="<?= htmlText($name) ?>" />
                                <button class="income-delete" type="submit" aria-label="Вилучити: <?= htmlText($name) ?>">Вилучити</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </main>
    <script src="scripts/chat-notifications.js" defer></script>
</body>
</html>
