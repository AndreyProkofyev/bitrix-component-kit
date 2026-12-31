<?php

declare(strict_types=1);

use Proand\Bitrix\Components\CanonicalUrlBuilder;
use Proand\Bitrix\Components\Navigation;
use Proand\Bitrix\Components\PageLinks;
use Proand\Bitrix\Components\PageState;

#region examples/run.php
require __DIR__ . '/../vendor/autoload.php';
$prepare = require __DIR__ . '/controller.php';
$panel = require __DIR__ . '/panel.php';
$pretty = require __DIR__ . '/navigation.php';
$render = require __DIR__ . '/template.php';
#endregion examples/run.php

#region Контроллер витрины
$request = [
    'material' => 'glass', 'sort' => 'name', 'size' => '40',
    'PAGEN_2' => '1', 'PAGEN_5' => '2', 'clear_cache' => 'Y',
];
$input = $prepare(query: $request, catalogParams: ['ELEMENT_COUNT' => 10], newsParams: []);
$grid = $input['catalog'];
if ($grid['PAGE_ELEMENT_COUNT'] !== 40 || isset($grid['ELEMENT_COUNT']) || $grid['ELEMENT_SORT_FIELD'] !== 'NAME'
    || $input['news']['NEWS_COUNT'] !== 6 || isset($input['query']['clear_cache'])
) {
    throw new LogicException(message: 'Настройки сетки, ленты или публичных ссылок не совпали с выбором покупателя.');
}

$invalid = $prepare(query: ['size' => '5000', 'sort' => ['name'], 'PAGEN_2' => '2extra'], catalogParams: [], newsParams: []);
if ($invalid['query'] !== ['sort' => 'default', 'size' => '20']) {
    throw new LogicException(message: 'Недопустимый размер, сортировка или номер попали в ссылки.');
}

echo "Контроллер выбрал 40 товаров по названию и 6 новостей на страницу.\n";
#endregion Контроллер витрины

#region Два результата после работы компонентов
# В модификаторах сохраняем только состояние. Эти объекты заменяют выборки ядра.
$catalog = Navigation::fromResult(result: (object) [
    'NavNum' => 2, 'NavPageNomer' => $request['PAGEN_2'], 'NavPageCount' => ceil(num: 160 / $grid['PAGE_ELEMENT_COUNT']),
])?->toArray();
$news = Navigation::fromResult(result: (object) [
    'NavNum' => '5', 'NavPageNomer' => $request['PAGEN_5'], 'NavPageCount' => ceil(num: 18 / $input['news']['NEWS_COUNT']),
])?->toArray();
if ($catalog === null || $news === null) {
    throw new LogicException(message: 'Пропала навигация одного из списков.');
}

$query = $input['query'];
$state = PageState::fromArray(data: $catalog);
$goods = $state->links(path: '/catalog/', query: $query, radius: 3);
$feed = PageState::fromArray(data: $news)->links(path: '/catalog/', query: $query);
if ($goods->nextUrl !== '/catalog/?material=glass&sort=name&size=40&PAGEN_2=2&PAGEN_5=2'
    || $feed->nextUrl !== '/catalog/?material=glass&sort=name&size=40&PAGEN_2=1&PAGEN_5=3'
) {
    throw new LogicException(message: 'Переход изменил соседний список или настройки каталога.');
}

$html = $panel(title: 'Товары', pagination: $goods->toArray());
if (count(value: $goods->pages) !== 4 || !str_contains(haystack: $html, needle: '&amp;size=40')
    || !str_contains(haystack: $html, needle: '>Ещё</a>') || !str_contains(haystack: $html, needle: '>4</a>')
) {
    throw new LogicException(message: 'Ожидались четыре страницы и ссылка «Ещё».');
}

echo "Ещё товары → ", $goods->nextUrl, "\nЕщё новости → ", $feed->nextUrl, PHP_EOL, $html, PHP_EOL;
#endregion Два результата после работы компонентов

#region Последняя страница новостей и прежнее состояние каталога
$query['PAGEN_5'] = '3';
$last = Navigation::fromResult(result: (object) ['NavNum' => 5, 'NavPageNomer' => 3, 'NavPageCount' => 3]);
$end = $last?->links(path: '/catalog/', query: $query);
$newsHtml = $panel(title: 'Новости', pagination: $end?->toArray());
if (!$end instanceof PageLinks || $end->nextUrl !== null || !str_contains(haystack: $newsHtml, needle: '>Назад</a>')
    || str_contains(haystack: $newsHtml, needle: '>Ещё</a>')
    || $state->links(path: '/catalog/', query: $query)->nextUrl !== '/catalog/?material=glass&sort=name&size=40&PAGEN_2=2&PAGEN_5=3'
) {
    throw new LogicException(message: 'На последней странице новостей нужен только обратный переход и номера.');
}

echo "Новости на странице 3 из 3. Ссылка назад осталась, «Ещё» исчезла.\n";
#endregion Последняя страница новостей и прежнее состояние каталога

#region ЧПУ и политика основной выдачи
$links = $state->links(path: '/catalog/', query: $query, builder: $pretty);
$seo = $links->seo(builder: new class implements CanonicalUrlBuilder {
    public function url(PageState $state, int $page): string
    {
        return 'https://shop.example/catalog/' . ($page === 1 ? '' : 'page-' . $page . '/');
    }
});
if ($links->nextUrl !== '/catalog/page-2/?material=glass&sort=name&size=40&PAGEN_5=3'
    || $seo !== ['canonical' => 'https://shop.example/catalog/', 'prev' => null, 'next' => 'https://shop.example/catalog/page-2/']
) {
    throw new LogicException(message: 'Разошлись правила ссылок каталога.');
}

echo 'ЧПУ → ', $links->nextUrl, PHP_EOL, 'Canonical основной выдачи → ', $seo['canonical'], PHP_EOL;
#endregion ЧПУ и политика основной выдачи

#region Данные для API и Vue
$payload = [
    'products' => [['code' => 'orbit', 'title' => 'Ваза "Орбита" & подставка <набор>']],
    'pagination' => $goods->toArray(),
];
$json = json_encode(value: $payload, flags: JSON_THROW_ON_ERROR);
$html = $render(payload: $payload);
if (!preg_match(pattern: '/^<div class="product-list" data-props="([^"<>]*)"><\/div>$/D', subject: $html, matches: $matches)) {
    throw new LogicException(message: 'Данные вышли за границы атрибута.');
}

$decoded = htmlspecialchars_decode(string: $matches[1], flags: ENT_QUOTES);
if (json_decode(json: $decoded, associative: true, flags: JSON_THROW_ON_ERROR) !== $payload
    || json_decode(json: $json, associative: true, flags: JSON_THROW_ON_ERROR) !== $payload
) {
    throw new LogicException(message: 'Данные Vue и API расходятся.');
}

echo "Vue и API получили одинаковые товары и навигацию.\n";
#endregion Данные для API и Vue
