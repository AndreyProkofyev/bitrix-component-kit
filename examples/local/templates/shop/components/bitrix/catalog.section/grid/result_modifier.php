<?php

declare(strict_types=1);

# local/templates/shop/components/bitrix/catalog.section/grid/result_modifier.php
# В шаблоне feed списка новостей тот же код.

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
$this->getComponent()->setResultCacheKeys(arResultCacheKeys: ['NAV_STATE']);
#endregion Navigation state
