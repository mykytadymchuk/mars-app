<?php

const ORDER_SERVICE_CATEGORIES = [
    'printType' => 'Типи друку',
    'preparation' => 'Підготовка',
    'postwork' => 'Постобробка',
];

function orderServiceCatalog($collection): array
{
    // Keep original options available on existing installations until an override is saved.
    $catalog = [
        'printType' => ['УФ-друк', 'Сольвентний друк', 'Еко-сольвентний друк'],
        'preparation' => ['Різка на лазері', 'Різка на фрезері', 'Плотерна порізка'],
        'postwork' => ['Підвороти', 'Проклейка', 'Люверси', 'ОПК', 'Глянцева ламінація', 'Матова ламінація'],
    ];

    foreach ($collection->find([], ['sort' => ['name' => 1]]) as $service) {
        $category = $service['category'];
        $name = $service['name'];
        if ($service['active']) {
            if (!in_array($name, $catalog[$category], true)) $catalog[$category][] = $name;
        } else {
            $catalog[$category] = array_values(array_diff($catalog[$category], [$name]));
        }
    }
    return $catalog;
}

function setOrderServiceActive($collection, string $category, string $name, bool $active): void
{
    $collection->updateOne(
        ['_id' => hash('sha256', $category . "\0" . $name)],
        ['$set' => ['category' => $category, 'name' => $name, 'active' => $active]],
        ['upsert' => true]
    );
}
