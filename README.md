# Bitrix Component Kit

В Laravel и Symfony контроллер разбирает запрос, выборка возвращает страницу данных, а представление решает, где показать навигацию. Перенос строки страниц под рекламный блок или передача её в JSON не меняют саму выборку.

В 1С-Битрикс компонент, который выбирает список, строит постраничную навигацию внутри себя. Если по вёрстке кнопка «Ещё» или ссылка на следующую страницу должна стоять вне списка, в другом месте страницы, получить эту ссылку из компонента нельзя. Штатными средствами Битрикса нельзя и просто запросить нужную страницу из фронтенда, чтобы компонент отработал с теми же фильтрами и вернул её данные. У каждого списка свой номер `NavNum`, и если зашить в ссылку `PAGEN_1`, после добавления списка выше кнопка каталога может начать листать новости.

**Bitrix Component Kit** позволяет получить данные навигации после работы компонента. `result_modifier.php` сохраняет состояние навигации из `NAV_RESULT`, `setResultCacheKeys()` оставляет его в кеше компонента, а `IncludeComponent()` с `returnResult: true` возвращает его странице. Из этого состояния страница строит ссылки для любого места вёрстки, для Vue и для подгрузки следующей страницы через fetch или JSON API.

```php
#region result_modifier.php
$nav = $arResult['NAV_RESULT'] ?? null;
$arResult['NAV_STATE'] = is_object(value: $nav) ? Navigation::fromResult(result: $nav)?->toArray() : null;
$this->getComponent()->setResultCacheKeys(arResultCacheKeys: ['NAV_STATE']);
#endregion result_modifier.php
```

## Кейсы

### Навигация ниже списков товаров и новостей

В интернет-магазине товаров на странице каталога стоят сетка товаров и лента новостей. Дизайнер разместил обе навигации внизу, под рекламным блоком.

**Было.** Штатная навигация выводится внутри шаблона компонента. Чтобы показать её ниже, ссылку следующей страницы собирают вручную, а номер `PAGEN_n` подбирают по месту компонента на странице:

```php
#region Штатный код
$next = null;
if ($nav->NavPageNomer < $nav->NavPageCount) {
    $query = $publicQuery;
    $query['PAGEN_' . $nav->NavNum] = $nav->NavPageNomer + 1;
    $next = '/catalog/?' . http_build_query(data: $query, arg_separator: '&', encoding_type: PHP_QUERY_RFC3986);
}
#endregion Штатный код
```

**Стало.** В [result_modifier.php](examples/local/templates/shop/components/bitrix/catalog.section/grid/result_modifier.php) обоих шаблонов добавляется код из начала README. Страница [catalog/index.php](examples/catalog/index.php) получает результаты компонентов и строит ссылки после рекламного блока:

```php
#region catalog/index.php
$catalog = $APPLICATION->IncludeComponent(componentName: 'bitrix:catalog.section', componentTemplate: 'grid', arParams: $catalogParams, returnResult: true);
$news = $APPLICATION->IncludeComponent(componentName: 'bitrix:news.list', componentTemplate: 'feed', arParams: $newsParams, returnResult: true);

foreach (['catalog' => $catalog, 'news' => $news] as $list => $result) {
    $state = $result['NAV_STATE'] ?? null;
    $pagination[$list] = is_array(value: $state)
        ? PageState::fromArray(data: $state)->links(path: '/catalog/', query: $publicQuery)->toArray()
        : null;
}
#endregion catalog/index.php
```

Для запроса `?material=glass&sort=name&size=40&PAGEN_2=1&PAGEN_5=2` ссылка «Ещё» товаров ведёт на `/catalog/?material=glass&sort=name&size=40&PAGEN_2=2&PAGEN_5=2`: каталог открывает следующую страницу, новости остаются на своей. На последней странице `nextUrl` равен `null`.

`PageState::links()` возвращает объект `PageLinks` с публичными полями `pages` (список страниц с ключами `number` и `url`), `prevUrl` и `nextUrl`. Номер текущей страницы и общее число страниц доступны в `PageState` через `current` и `total`, а наличие следующей страницы возвращает `PageState::hasNext()`. Метод `PageLinks::toArray()` отдаёт массив с ключами `current`, `total`, `hasNext`, `pages`, `prevUrl` и `nextUrl` для шаблона или JSON.

### Vue и JSON API

Список товаров на той же странице показывает Vue, а «Показать ещё» подгружает следующую страницу через fetch. Шаблон компонента для этого не подходит: он выполняется внутри `IncludeComponent()`, до того как страница получит `NAV_STATE` и построит ссылки, а его HTML попадает в кеш компонента вместе с параметрами запроса на момент записи.

Поэтому [result_modifier.php](examples/local/templates/shop/components/bitrix/catalog.section/grid/result_modifier.php) сохраняет рядом с `NAV_STATE` публичную проекцию товаров `PRODUCTS` и добавляет оба ключа в `setResultCacheKeys()`. После шаблона ядро оставляет в результате `IncludeComponent()` только эти ключи, так что страница получает их и при попадании в кеш:

```php
#region result_modifier.php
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
$this->getComponent()->setResultCacheKeys(arResultCacheKeys: ['NAV_STATE', 'PRODUCTS']);
#endregion result_modifier.php
```

[template.php](examples/local/templates/shop/components/bitrix/catalog.section/grid/template.php) выводит только карточки товаров. Начальные данные Vue страница [catalog/index.php](examples/catalog/index.php) печатает после обоих компонентов, когда ссылки уже построены:

```php
#region catalog/index.php
$catalogState = $catalog['NAV_STATE'] ?? null;
$apiPagination = is_array(value: $catalogState)
    ? PageState::fromArray(data: $catalogState)->links(path: '/api/catalog/', query: $publicQuery)->toArray()
    : null;
$vueProps = json_encode(
    value: ['products' => $catalog['PRODUCTS'] ?? [], 'pagination' => $apiPagination],
    flags: JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
);
?>
<script type="application/json" id="catalog-vue-props"><?= $vueProps ?></script>
```

Ссылки для Vue строятся на `/api/catalog/`, поэтому `pagination.nextUrl` ведёт на JSON API, а не на HTML-страницу каталога. По нажатию «Показать ещё» фронтенд запрашивает этот адрес:

```js
const response = await fetch(pagination.nextUrl, { headers: { Accept: 'application/json' } });
const data = await response.json();
// Здесь фронтенд добавляет data.products к списку товаров.
pagination = data.pagination;
```

[api/catalog/index.php](examples/api/catalog/index.php) запускает тот же `bitrix:catalog.section` с теми же параметрами, компонент выбирает страницу по `PAGEN_n` из адреса. Вывод шаблона отбрасывается буфером, и ответ содержит только JSON:

```php
#region api/catalog/index.php
ob_start();
try {
    $catalog = $APPLICATION->IncludeComponent(componentName: 'bitrix:catalog.section', componentTemplate: 'grid', arParams: $catalogParams, returnResult: true);
} finally {
    ob_end_clean();
}

$state = $catalog['NAV_STATE'] ?? null;
echo json_encode(
    value: [
        'products' => $catalog['PRODUCTS'] ?? [],
        'pagination' => is_array(value: $state)
            ? PageState::fromArray(data: $state)->links(path: '/api/catalog/', query: $publicQuery)->toArray()
            : null,
    ],
    flags: JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
);
#endregion api/catalog/index.php
```

Vue и JSON API получают одну и ту же проекцию `PRODUCTS`: `id`, `code`, `name`, `url` и `picture`. Закупочная цена, служебные поля товара и `sessid` из запроса в неё не попадают. Новый `pagination.nextUrl` ведёт на следующую страницу с теми же фильтрами, а на последней странице равен `null`, и кнопка убирается.

### ЧПУ и canonical

По умолчанию ссылки содержат `PAGEN_n`. Для адресов вида `/catalog/page-2/` передайте в `links()` свой `PageUrlBuilder`, а для `canonical`, `prev` и `next` вызовите `seo()` со своим `CanonicalUrlBuilder`. Схему адресов задаёт проект, пакет ничего не выводит в документ сам.

## Подключение

```sh
composer require proand/bitrix-component-kit
```

Если Composer установлен в `local/`, подключите автозагрузчик в `bitrix/.settings.php` до `return`:

```php
#region bitrix/.settings.php
require_once __DIR__ . '/../local/vendor/autoload.php';
#endregion bitrix/.settings.php
```

Регистрировать сервисы не нужно.

## Совместимость

| Компонент | Версии и условия |
|---|---|
| PHP | `^8.3`, проверки на 8.3 и 8.4, зависимостей времени выполнения нет |
| Битрикс | Сверено с main 26.150.0 и iblock 25.300.0. Нужен `NAV_RESULT` с прямой нумерацией |
| Поля `NAV_RESULT` | `NavNum`, `NavPageNomer`, `NavPageCount` — положительные целые или их десятичная запись. `NavPageCount` может быть целым `float` |

Обратную нумерацию и режим «показать все» пакет не поддерживает: `Navigation::fromResult()` возвращает `null`. При прямом вызове `CDBResult::NavQuery()` передавайте `false` для отключения этих режимов: строку `'N'` ядро считает включённым режимом.

## Безопасность

Передавайте в `links()` путь сайта без query и фрагмента и только публичные параметры запроса, без токенов и идентификаторов сессии. Адреса в шаблоне экранируйте через `htmlspecialchars()`. [Политика безопасности](SECURITY.md)

## Попробовать без Битрикса

```sh
composer install --no-dev
php examples/run.php
```

Скрипт выполняет `result_modifier.php`, шаблоны компонентов, страницу каталога и JSON API из примера на заглушках ядра в том же порядке, что и Битрикс. Он проверяет ссылки обоих списков, последнюю страницу новостей, данные Vue, ответ JSON API и отсутствие служебных полей в данных для фронтенда. Подробнее — в [examples/README.md](examples/README.md).
