<?php
require_once __DIR__ . '/../services/viewFunctions.php';

function renderIncomeList(
    array $incomes,
    string $emptyMessage,
    ?string $supplierName = null,
    ?DateTimeZone $timezone = null,
    bool $allowDelete = false
): void {
    $incomesByDate = [];
    foreach ($incomes as $income) {
        $incomesByDate[$income['incomeDate'] ?? ''][] = $income;
    }
    ?>
    <main class="main-body">
        <?php if (!$incomesByDate): ?>
            <p class="none-message"><?= htmlText($emptyMessage) ?></p>
        <?php endif; ?>
        <?php foreach ($incomesByDate as $date => $dayIncomes): ?>
            <section class="table">
                <div class="table-header"><?= (new DateTimeImmutable($date, $timezone))->format('d.m.Y') ?></div>
                <?php foreach ($dayIncomes as $index => $income): ?>
                    <?php
                    $name = $supplierName ?? ($income['supplierName'] ?? '');
                    $photo = $income['supplierPhoto'] ?? '';
                    ?>
                    <?php if ($index > 0): ?><hr /><?php endif; ?>
                    <div class="table-element">
                        <div class="left-side">
                            <p class="income-number"><?= $index + 1 ?></p>
                            <?php if (!empty($photo)): ?>
                                <img src="src/suppliers/<?= rawurlencode((string) $photo) ?>"
                                     alt="<?= htmlText($name) ?>" class="supplier-logo" draggable="false" />
                            <?php else: ?>
                                <p class="income-position"><?= htmlText($name) ?></p>
                            <?php endif; ?>
                            <p class="income-position"><?= htmlText($income['materialName'] ?? '') ?></p>
                            <?php foreach ($income['parameters'] ?? [] as $parameter): ?>
                                <p class="income-position" title="<?= htmlText($parameter['name'] ?? '') ?>">
                                    <?= htmlText($parameter['value'] ?? '') ?>
                                </p>
                            <?php endforeach; ?>
                        </div>
                        <div class="right-side">
                            <p class="income-count">x<?= htmlText($income['quantity'] ?? 0) ?></p>
                            <?php if ($allowDelete): ?>
                                <form action="services/deleteIncomeProcess.php" method="post" class="income-delete-form">
                                    <input type="hidden" name="id" value="<?= htmlText($income['_id']) ?>" />
                                    <button type="submit" class="income-delete" onclick="return confirm('Видалити це надходження?')">
                                        Видалити
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </main>
    <?php
}
