<?php

function htmlText($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function containsText(string $value, string $search): bool
{
    return function_exists('mb_stripos')
        ? mb_stripos($value, $search, 0, 'UTF-8') !== false
        : stripos($value, $search) !== false;
}
