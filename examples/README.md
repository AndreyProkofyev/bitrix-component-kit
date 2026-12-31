# Примеры

Интернет-магазин товаров. На странице каталога стоят сетка товаров и лента новостей, ниже рекламный блок, а под ним обе навигации. Покупатель выбрал стеклянные вазы, сортировку по названию, по 40 товаров на странице и вторую страницу новостей.

```sh
composer install --no-dev
php examples/run.php
```

Битрикс для запуска не нужен. `support/bitrix.php` заменяет `$APPLICATION`: каждый компонент выполняет `result_modifier.php` и `template.php` своего шаблона, а затем оставляет в результате только ключи из `setResultCacheKeys()`, как ядро Битрикса. `run.php` открывает [catalog/index.php](catalog/index.php) и печатает проверки.

## Файлы

| Файл | Роль в проекте |
|---|---|
| [result_modifier.php](local/templates/shop/components/bitrix/catalog.section/grid/result_modifier.php) | Сохраняет состояние навигации в `NAV_STATE` и публичную проекцию товаров в `PRODUCTS` |
| [catalog/index.php](catalog/index.php) | Страница каталога: вызывает оба списка и строит ссылки после них |
| [template.php](local/templates/shop/components/bitrix/catalog.section/grid/template.php) | Шаблон списка товаров, выводит только карточки |
| [api/catalog/index.php](api/catalog/index.php) | JSON API: товары страницы и навигация со ссылками на JSON API |

## Задача

Компонент Битрикса строит постраничную навигацию внутри себя. Если кнопка «Ещё» по вёрстке стоит вне списка, например под рекламным блоком, штатными средствами нельзя получить ссылку на следующую страницу или запросить эту страницу из фронтенда с теми же фильтрами. Пакет возвращает странице состояние навигации компонента, и страница строит ссылки, которые сохраняют фильтры и номер страницы.

## Кейс 1. Навигация ниже списков

### Как это пишут штатно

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

### С пакетом

1. В своих шаблонах `grid` и `feed` уберите вывод штатной навигации и добавьте в `result_modifier.php`:

```php
#region result_modifier.php
$nav = $arResult['NAV_RESULT'] ?? null;
$arResult['NAV_STATE'] = is_object(value: $nav) ? Navigation::fromResult(result: $nav)?->toArray() : null;
$this->getComponent()->setResultCacheKeys(arResultCacheKeys: ['NAV_STATE']);
#endregion result_modifier.php
```

2. В [catalog/index.php](catalog/index.php) вызовите компоненты с `returnResult: true` и постройте ссылки там, где нужна навигация:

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

Какие параметры запроса попадают в ссылки, решает проект. Разметку навигации страница выводит своим шаблоном из массива `$pagination`.

Результат: «Ещё» товаров ведёт на `PAGEN_2=2&PAGEN_5=2`, «Ещё» новостей — на `PAGEN_2=1&PAGEN_5=3`. На последней странице новостей `nextUrl` равен `null`.

## Кейс 2. Vue и JSON API

Шаблон компонента выполняется внутри `IncludeComponent()`, до того как страница построит ссылки, поэтому данные Vue готовит страница. `result_modifier.php` сохраняет `NAV_STATE` и `PRODUCTS` и добавляет их в `setResultCacheKeys()`. [template.php](local/templates/shop/components/bitrix/catalog.section/grid/template.php) выводит только карточки. После обоих компонентов [catalog/index.php](catalog/index.php) печатает `<script type="application/json" id="catalog-vue-props">` с `PRODUCTS` и навигацией, ссылки которой ведут на `/api/catalog/`.

По нажатию «Показать ещё» фронтенд запрашивает `pagination.nextUrl` через fetch. [api/catalog/index.php](api/catalog/index.php) запускает тот же компонент, отбрасывает HTML шаблона и отдаёт `products` и `pagination`. `run.php` проверяет, что JSON API возвращает запрошенную страницу без HTML, что `nextUrl` ведёт на следующую страницу API, а на последней равен `null`, и что служебные поля товара и `sessid` не попадают во фронтенд.
