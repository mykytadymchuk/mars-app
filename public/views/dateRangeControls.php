<?php
require_once __DIR__ . '/../services/viewFunctions.php';

function renderDateRangeControls(DateRange $range, string $page, array $parameters, bool $report = false): void
{
    $dates = $range->dates();
    $previous = $page . '?' . http_build_query($parameters + ['week' => $range->weekOffset - 1]);
    $next = $page . '?' . http_build_query($parameters + ['week' => $range->weekOffset + 1]);
    ?>
    <div class="nav-bar">
        <a class="left-arrow" href="<?= htmlText($previous) ?>">
            <img src="src/left-arrow.svg" alt="Попередній тиждень" class="nav-bar-arrow" />
        </a>
        <button type="button" class="mid-section" id="range-toggle" aria-controls="range-form" aria-expanded="false">
            <?= htmlText($range->title()) ?>
        </button>
        <a class="right-arrow" href="<?= htmlText($next) ?>">
            <img src="src/right-arrow.svg" alt="Наступний тиждень" class="nav-bar-arrow" />
        </a>
    </div>
    <form method="get" class="income-range-form" id="range-form" hidden>
        <?php foreach ($parameters as $name => $value): ?>
            <input type="hidden" name="<?= htmlText($name) ?>" value="<?= htmlText($value) ?>" />
        <?php endforeach; ?>
        <label>Від <input type="date" name="start" value="<?= htmlText($dates['start']) ?>" required /></label>
        <label>До <input type="date" name="end" value="<?= htmlText($dates['end']) ?>" required /></label>
        <button type="submit">Показати</button>
    </form>
    <?php if ($report): ?>
        <div class="report-actions">
            <a class="report-button" href="?<?= htmlText(http_build_query($parameters + $dates + ['report' => 'pdf'])) ?>">Звіт PDF</a>
        </div>
    <?php endif; ?>
    <script src="scripts/date-range.js" defer></script>
    <?php
}
