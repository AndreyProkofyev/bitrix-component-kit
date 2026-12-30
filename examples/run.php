<?php

declare(strict_types=1);

#region examples/run.php
require __DIR__ . '/../vendor/autoload.php';
$nextLink = require __DIR__ . '/navigation.php';
$render = require __DIR__ . '/template.php';

# Витрина уже отобрала параметры фильтра, сортировки и двух списков.
$query = ['material' => 'glass', 'sort' => 'price', 'PAGEN_2' => '1', 'PAGEN_5' => '2'];
#endregion examples/run.php

#region local/templates/shop/components/bitrix/catalog.section/grid/result_modifier.php
$catalog = (object) ['NavNum' => 2, 'NavPageNomer' => 1, 'NavPageCount' => floor(num: 4)];
$catalogUrl = $nextLink(navResult: $catalog, query: $query);
if ($catalogUrl !== '?material=glass&sort=price&PAGEN_2=2&PAGEN_5=2') {
    throw new LogicException(message: 'При переходе по каталогу изменились фильтр, сортировка или страница новостей.');
}

echo "Следующая страница товаров $catalogUrl\n";
#endregion local/templates/shop/components/bitrix/catalog.section/grid/result_modifier.php

#region local/templates/shop/components/bitrix/news.list/feed/result_modifier.php
$news = (object) ['NavNum' => 5, 'NavPageNomer' => 2, 'NavPageCount' => 3];
$newsUrl = $nextLink(navResult: $news, query: $query);
if ($newsUrl !== '?material=glass&sort=price&PAGEN_2=1&PAGEN_5=3') {
    throw new LogicException(message: 'Ссылка новостей затронула выдачу каталога.');
}

echo "Следующая страница новостей $newsUrl\n";
$news->NavPageNomer = 3;
if ($nextLink(navResult: $news, query: $query) !== null || $nextLink(navResult: null, query: $query) !== null) {
    throw new LogicException(message: 'Лишняя ссылка в конце списка или без навигации.');
}

echo "На последней странице новостей ссылка исчезла.\n";
#endregion local/templates/shop/components/bitrix/news.list/feed/result_modifier.php

#region examples/run.php
$products = [
    ['code' => 'orbit', 'title' => 'Ваза "Орбита" & подставка <набор>'],
    ['code' => 'prism', 'title' => "Ваза 'Призма'"],
];
foreach (['Раздел каталога' => $catalogUrl, 'Подборка на главной' => null] as $title => $url) {
    $items = $url === null ? [$products[0]] : $products;
    $html = $render(products: $items, nextUrl: $url);

    # В браузере HTML-сущности раскрывает DOM, затем JSON.parse читает значение data-props.
    if (!preg_match(pattern: '/^<div class="product-list" data-props="([^"<>]*)"><\/div>$/D', subject: $html, matches: $matches)) {
        throw new LogicException(message: 'Данные вышли за границы атрибута.');
    }

    $props = json_decode(
        json: htmlspecialchars_decode(string: $matches[1], flags: ENT_QUOTES),
        associative: true,
        flags: JSON_THROW_ON_ERROR,
    );
    if ($props !== ['products' => $items, 'nextUrl' => $url]) {
        throw new LogicException(message: "При передаче в Vue изменились данные блока «{$title}».");
    }

    echo $title, ' — товаров в данных для Vue ', count(value: $items), PHP_EOL, $html, PHP_EOL;
}
#endregion examples/run.php
