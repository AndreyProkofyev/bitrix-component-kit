<?php

declare(strict_types=1);

# catalog/index.php — страница каталога интернет-магазина товаров.
# Сетка товаров и лента новостей, ниже рекламный блок, под ним обе навигации.

use Proand\Bitrix\Components\PageState;

/** @var CMain $APPLICATION */
/** @var array<string, mixed> $catalogParams */
/** @var array<string, mixed> $newsParams */
/** @var array<string, string> $publicQuery */

#region Components
# Параметры компонентов и ID инфоблоков задаёт проект. Компоненты возвращают результат вместе с NAV_STATE.
$catalog = $APPLICATION->IncludeComponent(componentName: 'bitrix:catalog.section', componentTemplate: 'grid', arParams: $catalogParams, returnResult: true);
$news = $APPLICATION->IncludeComponent(componentName: 'bitrix:news.list', componentTemplate: 'feed', arParams: $newsParams, returnResult: true);
#endregion Components

# Здесь выводится рекламный блок.

#region Links after components
# Здесь проект решает, какие параметры запроса попадают в ссылки.
foreach (['catalog' => $catalog, 'news' => $news] as $list => $result) {
    $state = $result['NAV_STATE'] ?? null;
    $pagination[$list] = is_array(value: $state)
        ? PageState::fromArray(data: $state)->links(path: '/catalog/', query: $publicQuery)->toArray()
        : null;
}
#endregion Links after components
