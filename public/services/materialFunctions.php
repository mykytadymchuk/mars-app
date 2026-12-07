<?php

function parseMaterialForm(array $input): array
{
    $name = trim($input['materialName'] ?? '');
    $type = $input['materialType'] ?? '';
    if ($name === '') return ['error' => 'empty_name'];
    if (!in_array($type, ['roll', 'sheet'], true)) return ['error' => 'invalid_type'];

    $parameters = [];
    $fieldValues = $input['customFieldValue'] ?? [];
    foreach ($input['customFieldName'] ?? [] as $index => $fieldName) {
        $fieldName = trim((string) $fieldName);
        $values = array_map(static fn ($value) => trim((string) $value), (array) ($fieldValues[$index] ?? []));
        $values = array_values(array_filter($values, static fn ($value) => $value !== ''));
        if ($fieldName === '' && $values === []) continue;
        if ($fieldName === '' || $values === []) return ['error' => 'invalid_parameter'];
        $parameters[] = ['name' => $fieldName, 'values' => $values];
    }

    return ['name' => $name, 'type' => $type, 'parameters' => $parameters];
}
