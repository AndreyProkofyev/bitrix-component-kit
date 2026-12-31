<?php

declare(strict_types=1);

# api/catalog/index.php — JSON API списка товаров для подгрузки следующей страницы через fetch.
# Запускает те же компоненты, что и catalog/index.php, с теми же фильтрами. Номер страницы компонент берёт из PAGEN_n адреса.

use Proand\Bitrix\Components\PageState;

/** @var CMain $APPLICATION */
/** @var array<string, mixed> $catalogParams */
/** @var array<string, string> $publicQuery */

#region Components without HTML
# Шаблон компонента выводит HTML, поэтому его вывод отбрасывается: в ответе остаётся только JSON.
ob_start();
try {
    $catalog = $APPLICATION->IncludeComponent(componentName: 'bitrix:catalog.section', componentTemplate: 'grid', arParams: $catalogParams, returnResult: true);
} finally {
    ob_end_clean();
}
#endregion Components without HTML

#region JSON response
$state = $catalog['NAV_STATE'] ?? null;
if (!headers_sent()) {
    header(header: 'Content-Type: application/json; charset=UTF-8');
}
echo json_encode(
    value: [
        'products' => $catalog['PRODUCTS'] ?? [],
        'pagination' => is_array(value: $state)
            ? PageState::fromArray(data: $state)->links(path: '/api/catalog/', query: $publicQuery)->toArray()
            : null,
    ],
    flags: JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
);
#endregion JSON response
