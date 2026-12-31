# Примеры

Интернет-магазин товаров. На странице каталога стоят сетка товаров и лента новостей, ниже рекламный блок, а под ним обе навигации. Покупатель выбрал стеклянные вазы, сортировку по названию, по 40 товаров на странице и вторую страницу новостей.

```sh
composer install --no-dev
php examples/run.php
```

Битрикс для запуска не нужен. `support/bitrix.php` заменяет `$APPLICATION`: каждый компонент выполняет `result_modifier.php` своего шаблона и возвращает результат странице. `run.php` открывает [catalog/index.php](catalog/index.php) и печатает проверки.

## Файлы

| Файл | Роль в проекте |
|---|---|
| [result_modifier.php](local/templates/shop/components/bitrix/catalog.section/grid/result_modifier.php) | Сохраняет состояние навигации компонента в `NAV_STATE` |
| [catalog/index.php](catalog/index.php) | Страница каталога: вызывает оба списка и строит ссылки после них |
| [template.php](local/templates/shop/components/bitrix/catalog.section/grid/template.php) | Шаблон списка товаров, передаёт товары и навигацию в Vue |
| [api/catalog/index.php](api/catalog/index.php) | Тот же список и навигация в JSON |

## Задача

После работы компонента странице нужны его данные навигации: текущая страница, число страниц и ссылки. Штатная навигация выводит их только внутри шаблона компонента.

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

## Кейс 2. Vue и API

[template.php](local/templates/shop/components/bitrix/catalog.section/grid/template.php) кладёт товары и навигацию каталога в атрибут для Vue:

```html
<div class="product-list" data-props="<?= htmlspecialchars(string: (string) $json, flags: ENT_QUOTES | ENT_SUBSTITUTE, encoding: 'UTF-8') ?>"></div>
```

[api/catalog/index.php](api/catalog/index.php) отдаёт те же данные как JSON. `run.php` проверяет, что оба варианта совпадают.
