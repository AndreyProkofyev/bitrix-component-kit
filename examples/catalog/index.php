<?php

declare(strict_types=1);

# catalog/index.php — страница каталога интернет-магазина товаров.
# Сетка товаров и лента новостей, ниже рекламный блок, под ним обе навигации.
# Начальные данные Vue страница выводит после компонентов: список товаров и ссылки на JSON API.

use Proand\Bitrix\Components\PageState;

/** @var CMain $APPLICATION */
/** @var array<string, mixed> $catalogParams */
/** @var array<string, mixed> $newsParams */
/** @var array<string, string> $publicQuery */

#region Components
# Параметры компонентов и ID инфоблоков задаёт проект. Компоненты возвращают NAV_STATE и публичный список PRODUCTS.
$catalog = $APPLICATION->IncludeComponent(componentName: 'bitrix:catalog.section', componentTemplate: 'grid', arParams: $catalogParams, returnResult: true);
$news = $APPLICATION->IncludeComponent(componentName: 'bitrix:news.list', componentTemplate: 'feed', arParams: $newsParams, returnResult: true);
#endregion Components

#region Links after components
# Здесь проект решает, какие параметры запроса попадают в ссылки.
foreach (['catalog' => $catalog, 'news' => $news] as $list => $result) {
    $state = $result['NAV_STATE'] ?? null;
    $pagination[$list] = is_array(value: $state)
        ? PageState::fromArray(data: $state)->links(path: '/catalog/', query: $publicQuery)->toArray()
        : null;
}

$catalogState = $catalog['NAV_STATE'] ?? null;
$apiPagination = is_array(value: $catalogState)
    ? PageState::fromArray(data: $catalogState)->links(path: '/api/catalog/', query: $publicQuery)->toArray()
    : null;
#endregion Links after components

#region Vue data
# Ссылки следующей страницы для Vue ведут на JSON API, а не на HTML-страницу каталога.
$vueProps = json_encode(
    value: ['products' => $catalog['PRODUCTS'] ?? [], 'pagination' => $apiPagination],
    flags: JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
);
?>
<script type="application/json" id="catalog-vue-props"><?= $vueProps ?></script>
<?php
#endregion Vue data

# Здесь выводится рекламный блок, а под ним навигация обоих списков из $pagination.
