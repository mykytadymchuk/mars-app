<?php

require_once __DIR__ . '/viewFunctions.php';

function orderReportRows(array $orders, string $customerName = ''): array
{
    $rows = [];
    foreach ($orders as $order) {
        $items = [];
        foreach ($order['items'] ?? [] as $item) {
            $items[] = implode(' · ', array_filter(
                [$item['printType'] ?? '', $item['materialName'] ?? ''],
                static fn ($value): bool => $value !== ''
            ));
        }
        $rows[] = [
            $order['createdDate'] ?? '',
            substr((string) $order['_id'], -6),
            $order['customerName'] ?? $customerName,
            $order['status'] ?? 'Створено',
            implode("\n", $items),
        ];
    }
    return $rows;
}

function incomeReportRows(array $incomes): array
{
    $rows = [];
    foreach ($incomes as $income) {
        $parameters = [];
        foreach ($income['parameters'] ?? [] as $parameter) {
            $name = $parameter['name'] ?? '';
            $parameters[] = ($name === '' ? '' : $name . ': ') . ($parameter['value'] ?? '');
        }
        $rows[] = [
            $income['incomeDate'] ?? '',
            $income['materialName'] ?? '',
            implode("\n", $parameters),
            $income['quantity'] ?? 0,
        ];
    }
    return $rows;
}

function downloadPdfReport(
    string $filename,
    string $title,
    string $subject,
    DateTimeImmutable $start,
    DateTimeImmutable $end,
    array $columns,
    array $rows,
    string $emptyMessage
): never {
    ob_start();
    ?>
<!doctype html>
<html lang="uk">
<head>
  <meta charset="UTF-8">
  <title><?= htmlText($title) ?> — <?= htmlText($subject) ?></title>
  <style>
    @page {
      size: A4;
      margin: 16mm;
      @bottom-right { content: counter(page) " / " counter(pages); }
    }
    body { font: 10pt "DejaVu Sans", sans-serif; color: #262626; }
    h1 { font-size: 19pt; color: #a5120a; margin-bottom: 4mm; }
    p { margin: 2mm 0; }
    table { width: 100%; margin-top: 5mm; border-collapse: collapse; table-layout: fixed; }
    th, td { text-align: left; vertical-align: top; border: 1px solid #ccc; padding: 2mm; overflow-wrap: break-word; }
    th { background: #f0f0f0; }
    td { white-space: pre-wrap; }
  </style>
</head>
<body>
  <h1><?= htmlText($title) ?></h1>
  <p><strong><?= htmlText($subject) ?></strong></p>
  <p><?= $start->format('d.m.Y') ?> – <?= $end->format('d.m.Y') ?></p>
  <p>Усього записів: <?= count($rows) ?></p>
  <?php if ($rows): ?>
    <table>
      <thead><tr><?php foreach ($columns as $column): ?><th scope="col"><?= htmlText($column) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
        <?php foreach ($rows as $row): ?>
          <tr><?php foreach ($row as $value): ?><td><?= htmlText($value) ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php else: ?>
    <p><?= htmlText($emptyMessage) ?></p>
  <?php endif; ?>
</body>
</html>
    <?php
    $html = ob_get_clean();
    $input = tmpfile();
    $output = tmpfile();
    if ($input && $output && fwrite($input, $html) === strlen($html) && rewind($input)) {
        $process = proc_open(['/usr/bin/weasyprint', '-', '-'], [0 => $input, 1 => $output], $pipes);
        if (is_resource($process) && proc_close($process) === 0 && rewind($output) && fread($output, 5) === '%PDF-') {
            rewind($output);
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: private, no-store');
            fpassthru($output);
            exit;
        }
    }
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Не вдалося створити PDF-звіт.');
}
