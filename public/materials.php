<?php

session_start();

if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../services/databaseConnect.php';
require_once __DIR__ . '/services/accessFunctions.php';
require_once __DIR__ . '/services/viewFunctions.php';
$user = requireAppPermission($usersCollection, $employeesCollection, 'viewMaterials');


$allMaterials = $materialsCollection->find([], ['sort' => ['name' => 1, 'createdAt' => 1]])->toArray();
$parameterNames = [];
foreach ($allMaterials as $material) {
    foreach (($material['parameters'] ?? []) as $parameter) {
        $name = trim((string) ($parameter['name'] ?? ''));
        if ($name !== '') $parameterNames[$name] = $name;
    }
}
natcasesort($parameterNames);

$selectedField = (string) ($_GET['field'] ?? 'name');
$search = trim((string) ($_GET['search'] ?? ''));
if ($selectedField !== 'name' && $selectedField !== 'type' && !isset($parameterNames[substr($selectedField, 6)])) $selectedField = 'name';
$contains = static function ($value, string $needle): bool {
    $value = (string) $value;
    return function_exists('mb_stripos') ? mb_stripos($value, $needle, 0, 'UTF-8') !== false : stripos($value, $needle) !== false;
};

$materialsByType = ['roll' => [], 'sheet' => []];
$hasMaterials = false;
foreach ($allMaterials as $material) {
    $type = $material['type'] ?? '';
    if (!isset($materialsByType[$type])) continue;
    $matches = $search === '';
    if ($search !== '') {
        if ($selectedField === 'name') {
            $matches = $contains($material['name'] ?? '', $search);
        } elseif ($selectedField === 'type') {
            $matches = $contains($type === 'roll' ? 'Рулонний' : 'Листовий', $search);
        } else {
            $parameterName = substr($selectedField, 6);
            foreach (($material['parameters'] ?? []) as $parameter) {
                if (($parameter['name'] ?? '') !== $parameterName) continue;
                foreach (($parameter['values'] ?? []) as $value) {
                    if ($contains($value, $search)) { $matches = true; break 2; }
                }
            }
        }
    }
    if (!$matches) continue;
    $materialsByType[$type][(string) ($material['name'] ?? '')][] = $material;
    $hasMaterials = true;
}

?>

<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="icon" href="src/mars-reklama.com.ua-favicon.ico" type="image/png" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&family=Roboto+Condensed:ital,wght@0,100..900;1,100..900&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap"
        rel="stylesheet" />
    <link rel="stylesheet" href="styles/general-style.css" />
    <link rel="stylesheet" href="styles/table-page-style.css" />
    <link rel="stylesheet" href="styles/search-bar-style.css" />
    <link rel="stylesheet" href="styles/page-header-style.css" />
    <title>Матеріали</title>
  <link rel="stylesheet" href="styles/responsive.css" />
</head>

<body>
    <?php $canManageMaterials = appCan($user, 'manageMaterials'); ?>
    <form action="" method="get">
        <div class="main-header">
            <img src="src/logo.jpg" alt="mars-logo" id="header-logo" draggable="false" />
            <div class="search-bar-container">
                <select name="field" id="supplier-search-select" class="search-select">
                    <option value="name" <?= $selectedField === 'name' ? 'selected' : '' ?>>Матеріал</option>
                    <option value="type" <?= $selectedField === 'type' ? 'selected' : '' ?>>Тип</option>
                    <?php foreach ($parameterNames as $parameterName): ?>
                        <option value="param:<?= htmlText($parameterName) ?>" <?= $selectedField === 'param:' . $parameterName ? 'selected' : '' ?>><?= htmlText($parameterName) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="search" id="supplier-search" class="search-bar" placeholder="Пошук" value="<?= htmlText($search) ?>">
                <button class="search-button">
                    <img src="src/search.png" alt="search-button" draggable="false" />
                </button>

            </div>
            <?php if ($canManageMaterials): ?><div class="add-new-item" id="add-new-material">+</div><?php endif; ?>

            <div class="header-right-corner">
                <p id="main-greetings">Вітаю,
                    <?= htmlspecialchars($_SESSION["username"]) ?>!
                </p>
            </div>
        </div>

    </form>

    <main class="main-body">
        <?php if (!$hasMaterials): ?>
            <p class="none-message">Не було знайдено жодного матеріалу!</p>
        <?php else: ?>
        <?php foreach (['roll' => 'Рулонні матеріали', 'sheet' => 'Листові матеріали'] as $type => $title): ?>
            <?php if (empty($materialsByType[$type])) continue; ?>
            <p class="material-type"><?= $title ?></p>
            <?php foreach ($materialsByType[$type] as $name => $materials): ?>
                <section class="table">
                    <div class="table-header"><?= htmlText($name) ?></div>
                    <?php foreach ($materials as $number => $material): ?>
                        <?php if ($number > 0): ?><hr /><?php endif; ?>
                        <div class="table-element">
                            <div class="left-side">
                                <p class="material-number"><?= $number + 1 ?></p>
                                <p class="material-position"><?= htmlText($material['name'] ?? '') ?></p>
                                <?php foreach (($material['parameters'] ?? []) as $parameter): ?>
                                    <?php $values = $parameter['values'] ?? []; ?>
                                    <?php if (count($values) === 1): ?>
                                        <p class="material-position" title="<?= htmlText($parameter['name'] ?? '') ?>"><?= htmlText($values[0]) ?></p>
                                    <?php elseif (count($values) > 1): ?>
                                        <div class="multiple-params" title="<?= htmlText($parameter['name'] ?? '') ?>">
                                            <?php foreach ($values as $value): ?><p class="material-position"><?= htmlText($value) ?></p><?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($canManageMaterials): ?><div class="right-side"><a class="material-edit" href="editMaterial.php?id=<?= urlencode((string) $material['_id']) ?>">Редагувати</a></div><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </section>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <?php endif; ?>
    </main>

    <script>
        const marsLogo = document.getElementById("header-logo");
        const addButton = document.getElementById("add-new-material");
        marsLogo.addEventListener("click", () => {
            window.location.href = "main.php";
        });

        addButton?.addEventListener("click", () => {
            window.location.href = "addMaterial.php";
        });
    </script>
  <script src="scripts/chat-notifications.js" defer></script>
</body>

</html>
