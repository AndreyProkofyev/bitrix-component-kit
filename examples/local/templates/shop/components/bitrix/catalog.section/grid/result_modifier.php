<?php

declare(strict_types=1);

# local/templates/shop/components/bitrix/catalog.section/grid/result_modifier.php
# В шаблоне feed списка новостей тот же код для NAV_STATE.

use Proand\Bitrix\Components\Navigation;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    return;
}

/** @var array<string, mixed> $arResult */
/** @var CBitrixComponentTemplate $this */

#region Navigation state
# Состояние навигации сохраняется вместе с кешем компонента и доступно странице после его вызова.
$nav = $arResult['NAV_RESULT'] ?? null;
$arResult['NAV_STATE'] = is_object(value: $nav) ? Navigation::fromResult(result: $nav)?->toArray() : null;
#endregion Navigation state

#region Public products
# Фронтенд получает только поля карточки. Остальные данные товара, служебные поля и параметры компонента наружу не уходят.
$arResult['PRODUCTS'] = [];
foreach (is_array(value: $arResult['ITEMS'] ?? null) ? $arResult['ITEMS'] : [] as $item) {
    if (!is_array(value: $item)) {
        continue;
    }

    $picture = $item['PREVIEW_PICTURE'] ?? null;
    $arResult['PRODUCTS'][] = [
        'id' => (int) ($item['ID'] ?? 0),
        'code' => (string) ($item['CODE'] ?? ''),
        'name' => (string) ($item['NAME'] ?? ''),
        'url' => (string) ($item['DETAIL_PAGE_URL'] ?? ''),
        'picture' => is_array(value: $picture) && is_string(value: $picture['SRC'] ?? null) ? $picture['SRC'] : null,
    ];
}
#endregion Public products

# После шаблона ядро оставляет в результате IncludeComponent() с returnResult только ключи из этого списка.
$this->getComponent()->setResultCacheKeys(arResultCacheKeys: ['NAV_STATE', 'PRODUCTS']);
