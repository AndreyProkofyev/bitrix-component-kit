<?php

declare(strict_types=1);

use Proand\Bitrix\Components\Navigation;
use Proand\Bitrix\Components\PageState;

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

# Компонент выполняет result_modifier.php своего шаблона и возвращает результат странице.
$component = static function (int $navNum, string $page, int $total): array {
    $arResult = ['NAV_RESULT' => (object) ['NavNum' => $navNum, 'NavPageNomer' => $page, 'NavPageCount' => $total], 'ITEMS' => []];
    $template = new class {
        /** @var list<string> */
        public array $keys = [];

        public function getComponent(): object
        {
            return $this;
        }

        /** @param list<string> $arResultCacheKeys */
        public function setResultCacheKeys(array $arResultCacheKeys): void
        {
            $this->keys = $arResultCacheKeys;
        }
    };
    $modifier = Closure::bind(
        function () use (&$arResult): void {
            require __DIR__ . '/local/templates/shop/components/bitrix/catalog.section/grid/result_modifier.php';
        },
        $template,
    );
    $modifier();
    $arResult['CACHE_KEYS'] = $template->keys;

    return $arResult;
};

# Страница каталога: запрос покупателя, оба компонента, ссылки после них.
$page = static function (array $query) use ($APPLICATION, $component): array {
    global $componentResults;

    # 160 товаров по 40 на странице — 4 страницы, 18 новостей по 6 — 3 страницы.
    $componentResults = [
        'bitrix:catalog.section' => $component(navNum: 2, page: $query['PAGEN_2'] ?? '1', total: 4),
        'bitrix:news.list' => $component(navNum: 5, page: $query['PAGEN_5'] ?? '1', total: 3),
    ];
    $catalogParams = [];
    $newsParams = [];
    $publicQuery = $query;
    /** @var array<string, array<string, mixed>|null> $pagination */
    $pagination = [];
    require __DIR__ . '/catalog/index.php';

    /** @var array{pagination: array<string, array<string, mixed>>, results: array<string, array<string, mixed>>} $pageResult */
    $pageResult = ['pagination' => $pagination, 'results' => $componentResults];

    return $pageResult;
};
#endregion Bootstrap

#region Navigation after components
$query = ['material' => 'glass', 'sort' => 'name', 'size' => '40', 'PAGEN_2' => '1', 'PAGEN_5' => '2'];
['pagination' => $pagination, 'results' => $results] = $page(query: $query);
echo 'Товары: страница ', $pagination['catalog']['current'], ' из ', $pagination['catalog']['total'], ', ещё → ', $pagination['catalog']['nextUrl'], PHP_EOL;
echo 'Новости: страница ', $pagination['news']['current'], ' из ', $pagination['news']['total'], ', ещё → ', $pagination['news']['nextUrl'], PHP_EOL;
$check($results['bitrix:catalog.section']['CACHE_KEYS'] === ['NAV_STATE'], 'result_modifier.php сохранил NAV_STATE в кеш компонента');
$check($pagination['catalog']['nextUrl'] === '/catalog/?material=glass&sort=name&size=40&PAGEN_2=2&PAGEN_5=2', '«Ещё» товаров открывает вторую страницу каталога и сохраняет страницу новостей');
$check($pagination['news']['nextUrl'] === '/catalog/?material=glass&sort=name&size=40&PAGEN_2=1&PAGEN_5=3', '«Ещё» новостей открывает третью страницу новостей и сохраняет страницу каталога');
#endregion Navigation after components

#region Last page of news
['pagination' => $last] = $page(query: ['material' => 'glass', 'sort' => 'name', 'size' => '40', 'PAGEN_2' => '1', 'PAGEN_5' => '3']);
$check($last['news']['nextUrl'] === null && $last['news']['prevUrl'] !== null, 'на последней странице новостей ссылки «Ещё» нет');
$check($last['catalog']['nextUrl'] === '/catalog/?material=glass&sort=name&size=40&PAGEN_2=2&PAGEN_5=3', '«Ещё» товаров сохраняет последнюю страницу новостей');
#endregion Last page of news

#region Vue and API
$products = [['code' => 'orbit', 'name' => 'Ваза "Орбита" & подставка <набор>']];
$arResult = ['ITEMS' => $products];
ob_start();
include __DIR__ . '/local/templates/shop/components/bitrix/catalog.section/grid/template.php';
preg_match(pattern: '/data-props="([^"]*)"/', subject: (string) ob_get_clean(), matches: $matches);
$vue = json_decode(json: htmlspecialchars_decode(string: $matches[1] ?? '', flags: ENT_QUOTES), associative: true, flags: JSON_THROW_ON_ERROR);

ob_start();
require __DIR__ . '/api/catalog/index.php';
$api = json_decode(json: (string) ob_get_clean(), associative: true, flags: JSON_THROW_ON_ERROR);
$check($vue === $api && $vue['pagination'] === $pagination['catalog'], 'Vue и API получили одинаковые товары и навигацию');
#endregion Vue and API
