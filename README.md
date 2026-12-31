# Bitrix Component Kit

В Laravel и Symfony контроллер разбирает запрос, выборка возвращает страницу данных, а представление решает, где показать навигацию. Перенос строки страниц под рекламный блок или передача её в JSON не меняют саму выборку.

В 1С-Битрикс компоненты каталога и новостей уже листаются независимо, а штатная постраничная навигация выводит готовые ссылки внутри шаблона компонента. Сложности начинаются, когда навигация нужна в другом месте страницы или в JSON для фронтенда. У каждого списка свой номер `NavNum`, и если зашить в ссылку `PAGEN_1`, после добавления списка выше кнопка каталога может начать листать новости.

**Bitrix Component Kit** позволяет получить данные навигации после работы компонента. `result_modifier.php` сохраняет состояние навигации из `NAV_RESULT`, `setResultCacheKeys()` оставляет его в кеше компонента, а `IncludeComponent()` с `returnResult: true` возвращает его странице. Дальше страница строит из этого состояния ссылки и выводит их где угодно: ниже на странице, в шаблоне для Vue или в API.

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

`links()` возвращает объект с полями `current`, `total`, `hasNext`, `pages`, `prevUrl` и `nextUrl`, а `toArray()` отдаёт их массивом для шаблона или JSON.

### Vue и API

Тот же массив `$pagination` страница передаёт в шаблон списка для Vue ([template.php](examples/local/templates/shop/components/bitrix/catalog.section/grid/template.php)) или в JSON-ответ API ([api/catalog/index.php](examples/api/catalog/index.php)):

```php
#region api/catalog/index.php
echo json_encode(
    value: ['products' => $products, 'pagination' => $pagination['catalog']],
    flags: JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
);
#endregion api/catalog/index.php
```

Для кнопки «Показать ещё» фронтенд берёт `pagination.nextUrl` и убирает кнопку, когда там `null`.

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

Скрипт выполняет `result_modifier.php` и страницу каталога из примера на заглушках ядра и проверяет ссылки обоих списков, последнюю страницу новостей и совпадение данных для Vue и API. Подробнее — в [examples/README.md](examples/README.md).
