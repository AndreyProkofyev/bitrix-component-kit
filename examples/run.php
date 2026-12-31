<?php

declare(strict_types=1);

#region Bootstrap
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/support/bitrix.php';

define(constant_name: 'B_PROLOG_INCLUDED', value: true);
$APPLICATION = new CMain();

$check = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException(message: 'Не выполнено: ' . $message);
    }

    echo 'OK  ', $message, PHP_EOL;
};

# Данные компонента до result_modifier.php. Кроме публичных полей у товара есть служебные, они не должны попасть во фронтенд.
$component = static function (int $navNum, string $page, int $total, array $items): array {
    return [
        'NAV_RESULT' => (object) ['NavNum' => $navNum, 'NavPageNomer' => $page, 'NavPageCount' => $total],
        'ITEMS' => $items,
    ];
};

$catalogItems = static function (string $page): array {
    return [[
        'ID' => '10' . $page,
        'CODE' => 'orbit',
        'NAME' => 'Ваза "Орбита" & подставка <набор>, страница ' . $page,
        'DETAIL_PAGE_URL' => '/catalog/orbit/',
        'PREVIEW_PICTURE' => ['SRC' => '/upload/orbit.png'],
        'CATALOG_PURCHASING_PRICE' => '1200',
        'CREATED_BY' => '1',
        '~NAME' => 'internal',
    ]];
};

# Запрос покупателя: страница выбирает публичные параметры, sessid в ссылки не попадает.
$publicQueryOf = static function (array $query): array {
    return array_intersect_key($query, array_flip(array: ['material', 'sort', 'size', 'PAGEN_2', 'PAGEN_5']));
};

# 160 товаров по 40 на странице — 4 страницы, 18 новостей по 6 — 3 страницы.
$prepare = static function (array $query) use ($component, $catalogItems): void {
    global $componentData;

    $componentData = [
        'bitrix:catalog.section' => $component(navNum: 2, page: $query['PAGEN_2'] ?? '1', total: 4, items: $catalogItems(page: $query['PAGEN_2'] ?? '1')),
        'bitrix:news.list' => $component(navNum: 5, page: $query['PAGEN_5'] ?? '1', total: 3, items: []),
    ];
};

# Страница каталога: оба компонента вместе с их шаблонами, затем ссылки и данные Vue.
$page = static function (array $query) use ($APPLICATION, $prepare, $publicQueryOf): array {
    $prepare(query: $query);
    $catalogParams = [];
    $newsParams = [];
    $publicQuery = $publicQueryOf(query: $query);
    /** @var array<string, array<string, mixed>|null> $pagination */
    $pagination = [];
    ob_start();
    require __DIR__ . '/catalog/index.php';
    $html = (string) ob_get_clean();

    preg_match(pattern: '#<script type="application/json" id="catalog-vue-props">(.*?)</script>#s', subject: $html, matches: $matches);
    $vue = json_decode(json: $matches[1] ?? 'null', associative: true, flags: JSON_THROW_ON_ERROR);

    return ['pagination' => $pagination, 'html' => $html, 'vue' => $vue];
};

# JSON API: те же компоненты, HTML шаблона отбрасывается.
$api = static function (array $query) use ($APPLICATION, $prepare, $publicQueryOf): array {
    $prepare(query: $query);
    $catalogParams = [];
    $publicQuery = $publicQueryOf(query: $query);
    ob_start();
    require __DIR__ . '/api/catalog/index.php';
    $body = (string) ob_get_clean();

    return ['body' => $body, 'json' => json_decode(json: $body, associative: true, flags: JSON_THROW_ON_ERROR)];
};
#endregion Bootstrap

#region Navigation after components
$query = ['material' => 'glass', 'sort' => 'name', 'size' => '40', 'PAGEN_2' => '1', 'PAGEN_5' => '2', 'sessid' => 'secret'];
['pagination' => $pagination, 'html' => $html, 'vue' => $vue] = $page(query: $query);
$catalogLinks = $pagination['catalog'] ?? [];
$newsLinks = $pagination['news'] ?? [];
echo 'Товары: страница ', $catalogLinks['current'] ?? '', ' из ', $catalogLinks['total'] ?? '', ', ещё → ', $catalogLinks['nextUrl'] ?? '', PHP_EOL;
echo 'Новости: страница ', $newsLinks['current'] ?? '', ' из ', $newsLinks['total'] ?? '', ', ещё → ', $newsLinks['nextUrl'] ?? '', PHP_EOL;
$check(($catalogLinks['nextUrl'] ?? null) === '/catalog/?material=glass&sort=name&size=40&PAGEN_2=2&PAGEN_5=2', '«Ещё» товаров открывает вторую страницу каталога и сохраняет страницу новостей');
$check(($newsLinks['nextUrl'] ?? null) === '/catalog/?material=glass&sort=name&size=40&PAGEN_2=1&PAGEN_5=3', '«Ещё» новостей открывает третью страницу новостей и сохраняет страницу каталога');
$check(str_contains(haystack: $html, needle: 'product-card'), 'шаблон списка вывел карточки товаров');
$check(is_array(value: $vue) && $vue['pagination'] !== null, 'страница передала Vue навигацию после работы компонентов');
$check($vue['pagination']['nextUrl'] === '/api/catalog/?material=glass&sort=name&size=40&PAGEN_2=2&PAGEN_5=2', 'следующая страница для Vue ведёт на JSON API с теми же фильтрами');
#endregion Navigation after components

#region Last page of news
['pagination' => $last] = $page(query: ['material' => 'glass', 'sort' => 'name', 'size' => '40', 'PAGEN_2' => '1', 'PAGEN_5' => '3']);
$check(($last['news']['nextUrl'] ?? null) === null && ($last['news']['prevUrl'] ?? null) !== null, 'на последней странице новостей ссылки «Ещё» нет');
$check(($last['catalog']['nextUrl'] ?? null) === '/catalog/?material=glass&sort=name&size=40&PAGEN_2=2&PAGEN_5=3', '«Ещё» товаров сохраняет последнюю страницу новостей');
#endregion Last page of news

#region Vue and API
['body' => $body, 'json' => $second] = $api(query: ['material' => 'glass', 'sort' => 'name', 'size' => '40', 'PAGEN_2' => '2', 'PAGEN_5' => '2', 'sessid' => 'secret']);
$check(!str_contains(haystack: $body, needle: 'product-card') && str_starts_with(haystack: $body, needle: '{'), 'JSON API не выводит HTML шаблона');
$check($second['pagination']['current'] === 2 && $second['products'][0]['id'] === 102, 'JSON API вернул товары запрошенной страницы');
$check($second['pagination']['nextUrl'] === '/api/catalog/?material=glass&sort=name&size=40&PAGEN_2=3&PAGEN_5=2', 'pagination.nextUrl ведёт на следующую страницу JSON API');
$check(array_keys(array: $second['products'][0]) === ['id', 'code', 'name', 'url', 'picture'], 'фронтенд получил только публичные поля товара');
$check(!str_contains(haystack: $body, needle: 'secret') && !str_contains(haystack: $body, needle: 'PURCHASING') && !str_contains(haystack: json_encode(value: $vue, flags: JSON_THROW_ON_ERROR), needle: 'secret'), 'служебные поля товара и sessid не попали в данные Vue и JSON');

['json' => $lastApi] = $api(query: ['material' => 'glass', 'sort' => 'name', 'size' => '40', 'PAGEN_2' => '4', 'PAGEN_5' => '2']);
$check($lastApi['pagination']['nextUrl'] === null, 'на последней странице каталога pagination.nextUrl равен null');
#endregion Vue and API
