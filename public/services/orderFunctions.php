<?php

use MongoDB\BSON\UTCDateTime;

require_once __DIR__ . '/accessFunctions.php';
require_once __DIR__ . '/viewFunctions.php';

function orderIsManager($user): bool { return appCan($user, 'manageOrders'); }
function orderIsDesigner($user): bool { return appCan($user, 'designOrders'); }
function orderDesignerOwns($order, $user): bool { return isset($order['assignedDesignerId'], $user['_id']) && (string) $order['assignedDesignerId'] === (string) $user['_id']; }
function orderIsPrinter($user): bool { return appCan($user, 'printOrders'); }
function orderIsPostworker($user): bool { return appCan($user, 'postprocessOrders'); }
function orderVisibleStatuses($user): ?array
{
    if (orderIsManager($user) || appRole($user) === 'admin') return null;
    if (orderIsDesigner($user)) return ['Створено', 'Підготовка макету'];
    if (orderIsPrinter($user)) return ['Очікує виконання', 'В роботі', 'Очікування матеріалу'];
    if (orderIsPostworker($user)) return ['Очікує постобробки', 'Постобробка'];
    return [];
}
function orderVisibilityFilter($user): array
{
    $statuses = orderVisibleStatuses($user);
    return $statuses === null ? [] : ['status' => ['$in' => $statuses]];
}

function orderCanView($order, $user): bool
{
    $statuses = orderVisibleStatuses($user);
    return $statuses === null || in_array((string) ($order['status'] ?? 'Створено'), $statuses, true);
}
function orderIsResponsibleManager($order, $user): bool
{
    if (!orderIsManager($user)) return false;
    $responsibleId = $order['createdBy']['userId'] ?? null;
    if ($responsibleId !== null && isset($user['_id']) && (string) $responsibleId === (string) $user['_id']) return true;
    $responsibleUsername = (string) ($order['createdBy']['username'] ?? '');
    return $responsibleUsername !== '' && $responsibleUsername === (string) ($user['Логін'] ?? '');
}

function orderIsSizeParameter(string $name): bool
{
    $name = function_exists('mb_strtolower') ? mb_strtolower(trim($name), 'UTF-8') : strtolower(trim($name));
    foreach (['розмір', 'формат', 'ширина', 'довжина', 'намотка', 'size', 'format', 'width', 'length', 'габарит'] as $part) {
        if (function_exists('mb_strpos') ? mb_strpos($name, $part, 0, 'UTF-8') !== false : strpos($name, $part) !== false) return true;
    }
    return false;
}

function orderFormatDateTime($value): string
{
    if ($value instanceof UTCDateTime) return $value->toDateTime()->setTimezone(new DateTimeZone('Europe/Kyiv'))->format('d.m.Y H:i');
    return '';
}

function orderValues($values): array
{
    if (is_array($values)) return $values;
    return $values instanceof Traversable ? iterator_to_array($values, false) : [];
}

function orderCustomerName($customer): string
{
    if (!$customer) return 'Клієнта видалено';
    if (!empty($customer['Назва компанії'])) return (string) $customer['Назва компанії'];
    return trim(implode(' ', array_filter([
        (string) ($customer['Прізвище'] ?? ''),
        (string) ($customer['Імʼя'] ?? ''),
        (string) ($customer['По-батькові'] ?? '')
    ], static fn($part) => $part !== '')));
}

function orderHasPostworks($order): bool
{
    foreach (($order['items'] ?? []) as $item) if (count(orderValues($item['postworks'] ?? [])) > 0) return true;
    return false;
}

function orderLogEntry($user, string $message): array
{
    return [
        'userId' => $user['_id'],
        'username' => (string) ($user['Логін'] ?? ''),
        'role' => (string) ($user['Роль'] ?? ''),
        'message' => $message,
        'createdAt' => new UTCDateTime()
    ];
}

function orderPrintFile($item)
{
    if (!empty($item['designerFile']['storedName'])) return $item['designerFile'];
    if (!empty($item['managerFile']['storedName'])) return $item['managerFile'];
    return null;
}

function orderHasPrintFiles($items): bool
{
    foreach ($items as $item) {
        if (orderPrintFile($item) === null) return false;
    }
    return count($items) > 0;
}

function orderPrintDimensionsMm($item, string $orderId): ?array
{
    $file = orderPrintFile($item);
    if ($file === null) return null;

    $name = basename((string) $file['storedName']);
    $mime = (string) ($file['mime'] ?? '');
    $rasterMimes = ['tif' => 'image/tiff', 'tiff' => 'image/tiff', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
    $rasterMime = in_array($mime, $rasterMimes, true) ? $mime : ($rasterMimes[orderFileExtension($name)] ?? null);
    if ($rasterMime !== null) {
        $path = __DIR__ . '/../src/orders/' . $orderId . '/' . $name;
        return orderFileDimensionsMm($path, $rasterMime);
    }
    return isset($file['dimensionsMm']) ? (array) $file['dimensionsMm'] : null;
}

function orderFileExtension(string $filename): string
{
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return preg_match('/^[a-z0-9]{1,10}$/', $extension) ? $extension : '';
}

function receiveOrderFile($upload, string $directory, string $prefix): array
{
    if (!$upload || $upload['error'] === UPLOAD_ERR_NO_FILE) return [];
    if ($upload['error'] === UPLOAD_ERR_INI_SIZE || $upload['error'] === UPLOAD_ERR_FORM_SIZE || $upload['size'] > 20 * 1024 * 1024) {
        throw new RuntimeException('file_too_large');
    }
    if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'])) throw new RuntimeException('file_upload_failed');
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) throw new RuntimeException('file_upload_failed');
    $extension = orderFileExtension((string) $upload['name']);
    $storedName = $prefix . '-' . bin2hex(random_bytes(10)) . ($extension !== '' ? '.' . $extension : '');
    if (!move_uploaded_file($upload['tmp_name'], $directory . $storedName)) throw new RuntimeException('file_upload_failed');
    $filePath = $directory . $storedName;
    $result = ['storedName' => $storedName, 'originalName' => basename((string) $upload['name']), 'mime' => (new finfo(FILEINFO_MIME_TYPE))->file($filePath) ?: 'application/octet-stream'];
    $dimensions = orderFileDimensionsMm($filePath, $result['mime']);
    if ($dimensions) $result['dimensionsMm'] = $dimensions;
    return $result;
}

function orderTiffDpi(string $path): ?array
{
    $stream = @fopen($path, 'rb');
    if ($stream === false) return null;

    try {
        return orderReadTiffDpi($stream);
    } finally {
        fclose($stream);
    }
}

function orderReadTiffDpi($stream): ?array
{
    // Read the primary TIFF image directory, which holds the layout's resolution.
    $header = fread($stream, 8);
    if ($header === false || strlen($header) !== 8) return null;
    $byteOrder = substr($header, 0, 2);
    if ($byteOrder !== 'II' && $byteOrder !== 'MM') return null;
    $short = $byteOrder === 'II' ? 'v' : 'n';
    $long = $byteOrder === 'II' ? 'V' : 'N';
    $directory = unpack("{$short}magic/{$long}offset", $header, 2);
    if ($directory['magic'] !== 42 || $directory['offset'] < 8 || fseek($stream, $directory['offset']) !== 0) return null;
    $countBytes = fread($stream, 2);
    if ($countBytes === false || strlen($countBytes) !== 2) return null;
    $count = unpack($short, $countBytes)[1];

    $unit = 2; // TIFF defaults to inches when ResolutionUnit is absent.
    $offsets = [];
    for ($index = 0; $index < $count; $index++) {
        $entry = fread($stream, 12);
        if ($entry === false || strlen($entry) !== 12) return null;
        $field = unpack("{$short}tag/{$short}type/{$long}count/{$long}offset", $entry);
        if ($field['count'] !== 1) continue;
        if ($field['tag'] === 296 && $field['type'] === 3) {
            $unit = unpack($short, $entry, 8)[1];
        }
        if (in_array($field['tag'], [282, 283], true) && $field['type'] === 5) {
            $offsets[$field['tag']] = $field['offset'];
        }
    }
    if (!in_array($unit, [2, 3], true) || !isset($offsets[282], $offsets[283])) return null;

    $dpi = [];
    foreach ([282, 283] as $tag) {
        if ($offsets[$tag] < 8 || fseek($stream, $offsets[$tag]) !== 0) return null;
        $value = fread($stream, 8);
        if ($value === false || strlen($value) !== 8) return null;
        $ratio = unpack("{$long}numerator/{$long}denominator", $value);
        if (!$ratio['numerator'] || !$ratio['denominator']) return null;
        $dpi[] = ($ratio['numerator'] / $ratio['denominator']) * ($unit === 3 ? 2.54 : 1);
    }
    return $dpi;
}

function orderJpegDpi(array $metadata): ?array
{
    $exif = $metadata['APP1'] ?? '';
    if (str_starts_with($exif, "Exif\0\0")) {
        // EXIF embeds a TIFF directory with offsets relative to its own header.
        $stream = fopen('php://memory', 'w+b');
        if ($stream !== false) {
            try {
                fwrite($stream, substr($exif, 6));
                rewind($stream);
                $dpi = orderReadTiffDpi($stream);
                if ($dpi !== null) return $dpi;
            } finally {
                fclose($stream);
            }
        }
    }

    $jfif = $metadata['APP0'] ?? '';
    if (!str_starts_with($jfif, "JFIF\0") || strlen($jfif) < 14) return null;
    $density = unpack('Cunit/nx/ny', $jfif, 7);
    if (!in_array($density['unit'], [1, 2], true) || !$density['x'] || !$density['y']) return null;
    $factor = $density['unit'] === 2 ? 2.54 : 1;
    return [$density['x'] * $factor, $density['y'] * $factor];
}

function orderPngDpi(string $path): ?array
{
    $stream = @fopen($path, 'rb');
    if ($stream === false) return null;

    try {
        if (fread($stream, 8) !== "\x89PNG\r\n\x1a\n") return null;
        // pHYs contains physical pixel density and must precede image data.
        while (true) {
            $header = fread($stream, 8);
            if ($header === false || strlen($header) !== 8) return null;
            $chunk = unpack('Nlength/a4type', $header);
            if (in_array($chunk['type'], ['IDAT', 'IEND'], true)) return null;
            if ($chunk['type'] === 'pHYs') {
                if ($chunk['length'] !== 9) return null;
                $data = fread($stream, 9);
                if ($data === false || strlen($data) !== 9) return null;
                $density = unpack('Nx/Ny/Cunit', $data);
                if ($density['unit'] !== 1 || !$density['x'] || !$density['y']) return null;
                return [$density['x'] * 0.0254, $density['y'] * 0.0254];
            }
            if (fseek($stream, $chunk['length'] + 4, SEEK_CUR) !== 0) return null;
        }
    } finally {
        fclose($stream);
    }
}

function orderFileDimensionsMm(string $path, string $mime): ?array
{
    $widthMm = $heightMm = null;
    $estimated = false;
    if ($mime === 'application/pdf') {
        $data = @file_get_contents($path, false, null, 0, 8 * 1024 * 1024);
        if (is_string($data) && preg_match('/\/(?:CropBox|MediaBox)\s*\[\s*(-?[\d.]+)\s+(-?[\d.]+)\s+(-?[\d.]+)\s+(-?[\d.]+)\s*\]/', $data, $match)) {
            $widthMm = abs((float) $match[3] - (float) $match[1]) * 25.4 / 72;
            $heightMm = abs((float) $match[4] - (float) $match[2]) * 25.4 / 72;
        }
    } elseif ($mime === 'image/svg+xml' || strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'svg') {
        $xml = @simplexml_load_file($path, 'SimpleXMLElement', LIBXML_NONET);
        if ($xml) {
            $attributes = $xml->attributes();
            $parse = static function ($value): ?float {
                if (preg_match('/^\s*([\d.]+)\s*(mm|cm|in|pt|px)?\s*$/i', (string) $value, $m)) {
                    $factor = ['mm' => 1, 'cm' => 10, 'in' => 25.4, 'pt' => 25.4 / 72, 'px' => 25.4 / 96, '' => 25.4 / 96];
                    return (float) $m[1] * $factor[strtolower($m[2] ?? '')];
                }
                return null;
            };
            $widthMm = $parse((string) ($attributes->width ?? ''));
            $heightMm = $parse((string) ($attributes->height ?? ''));
            if ((!$widthMm || !$heightMm) && preg_match('/^\s*[\d.]+\s+[\d.]+\s+([\d.]+)\s+([\d.]+)\s*$/', (string) ($attributes->viewBox ?? ''), $m)) {
                $widthMm = (float) $m[1] * 25.4 / 96; $heightMm = (float) $m[2] * 25.4 / 96;
            $estimated = true;
            }
        }
    } elseif (str_starts_with($mime, 'image/')) {
        $image = @getimagesize($path, $metadata);
        if ($image) {
            $dpi = match ($image[2]) {
                IMAGETYPE_TIFF_II, IMAGETYPE_TIFF_MM => orderTiffDpi($path),
                IMAGETYPE_JPEG => orderJpegDpi($metadata),
                IMAGETYPE_PNG => orderPngDpi($path),
                default => null,
            };
            [$dpiX, $dpiY] = $dpi ?? [96, 96];
            $estimated = $dpi === null;
            $widthMm = (float) $image[0] * 25.4 / $dpiX;
            $heightMm = (float) $image[1] * 25.4 / $dpiY;
        }
    }
    if (!$widthMm || !$heightMm || $widthMm > 100000 || $heightMm > 100000) return null;
    return ['width' => round($widthMm, 2), 'height' => round($heightMm, 2), 'estimated' => $estimated];
}

function orderEntityDimensionsMm($entity): ?array
{
    $dimensions = [];
    $rollWidth = $rollLength = null;
    $toMm = static function (string $number, string $unit): float {
        $unit = function_exists('mb_strtolower') ? mb_strtolower(trim($unit), 'UTF-8') : strtolower(trim($unit));
        $factor = in_array($unit, ['см', 'cm'], true) ? 10 : (in_array($unit, ['м', 'm', 'метр', 'метра', 'метрів'], true) ? 1000 : 1);
        return (float) str_replace(',', '.', $number) * $factor;
    };
    $isRoll = (string) ($entity['type'] ?? '') === 'roll';
    foreach (($entity['parameters'] ?? []) as $parameter) {
        $name = (string) ($parameter['name'] ?? '');
        $value = (string) ($parameter['value'] ?? '');
        if (!preg_match_all('/(\d+(?:[.,]\d+)?)\s*(мм|см|cm|метр(?:а|ів)?|м|m)?/iu', $value, $matches, PREG_SET_ORDER)) continue;
        $namedUnit = '';
        if (preg_match('/(мм|см|cm|метр(?:а|ів)?|м|m)\s*\)?\s*$/iu', trim($name), $unitMatch)) $namedUnit = $unitMatch[1];
        if ($isRoll && count($matches) === 1) {
            $normalizedName = function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
            $unit = ($matches[0][2] ?? '') !== '' ? $matches[0][2] : $namedUnit;
            if (str_contains($normalizedName, 'ширина') || str_contains($normalizedName, 'width')) $rollWidth = $toMm($matches[0][1], $unit);
            if (str_contains($normalizedName, 'намотка') || str_contains($normalizedName, 'довжина') || str_contains($normalizedName, 'length')) $rollLength = $toMm($matches[0][1], $unit);
        }
        if (count($matches) >= 2) {
            $fallbackUnit = $namedUnit;
            foreach ($matches as $match) if (!empty($match[2])) $fallbackUnit = $match[2];
            $units = [];
            foreach (array_slice($matches, 0, 2) as $match) $units[] = $toMm($match[1], ($match[2] ?? '') !== '' ? $match[2] : $fallbackUnit);
            if ($units[0] > 0 && $units[1] > 0) {
                if ($isRoll) { $rollWidth ??= $units[0]; $rollLength ??= $units[1]; }
                else return ['width' => $units[0], 'height' => $units[1]];
            }
        } elseif (orderIsSizeParameter($name)) {
            $unit = ($matches[0][2] ?? '') !== '' ? $matches[0][2] : $namedUnit;
            $dimensions[] = $toMm($matches[0][1], $unit);
        }
    }
    if ($isRoll && $rollWidth > 0 && $rollLength > 0) return ['width' => $rollWidth, 'height' => $rollLength];
    return count($dimensions) >= 2 && $dimensions[0] > 0 && $dimensions[1] > 0 ? ['width' => $dimensions[0], 'height' => $dimensions[1]] : null;
}

function orderEntityLabel($entity): string
{
    $parts = [];
    foreach (($entity['parameters'] ?? []) as $parameter) $parts[] = (string) ($parameter['value'] ?? '');
    return implode(' · ', $parts) . ' — ' . rtrim(rtrim(number_format((float) ($entity['percentage'] ?? 0), 2, '.', ''), '0'), '.') . '%';
}
