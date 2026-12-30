# Bitrix Component Kit

В PHP-фреймворках вроде Symfony и Laravel шаблону обычно передают готовую ссылку на следующую страницу и данные для клиентского компонента. В 1С-Битрикс штатная навигация хорошо работает, пока устраивает готовая разметка. Для одной ссылки «Следующая страница» в разделе каталога приходится разбирать поля `NAV_RESULT`. А если товары выводит Vue, каждый шаблон ещё и собирает JSON для HTML-атрибута.

**Bitrix Component Kit** выносит обе операции в чистые статические функции. Например, для списка с `NavNum = 2` на первой из четырёх страниц достаточно одного вызова.

```php
#region local/templates/shop/components/bitrix/catalog.section/grid/result_modifier.php
use Proand\Bitrix\Components\Navigation;

$nav = $arResult['NAV_RESULT'] ?? null;
$arResult['NEXT'] = is_object(value: $nav) ? Navigation::next(result: $nav) : null;
# ['parameter' => 'PAGEN_2', 'page' => 2]
#endregion local/templates/shop/components/bitrix/catalog.section/grid/result_modifier.php
```

## Кейсы

### Следующая страница раздела с теми же фильтрами

В интернет-магазине товаров покупатель выбрал стеклянные вазы и отсортировал их по цене. Ссылка должна вести с `?material=glass&sort=price&PAGEN_2=1` на `?material=glass&sort=price&PAGEN_2=2`. При включённой постраничной навигации `bitrix:catalog.section` отдаёт разметку в `NAV_STRING` и объект в `NAV_RESULT`. Для своей ссылки требуется отдельно вычислить ключ и значение параметра страницы.

На штатных полях эта часть `result_modifier.php` обычно выглядит так.

```php
#region local/templates/shop/components/bitrix/catalog.section/grid/result_modifier.php
$nav = $arResult['NAV_RESULT'] ?? null;
$number = (int) ($nav->NavNum ?? 0);
$page = (int) ($nav->NavPageNomer ?? 0);
$total = (int) ($nav->NavPageCount ?? 0);

$arResult['NEXT'] = null;
if ($number > 0 && $page > 0 && $page < $total) {
    $arResult['NEXT'] = ['parameter' => 'PAGEN_' . $number, 'page' => $page + 1];
}
#endregion local/templates/shop/components/bitrix/catalog.section/grid/result_modifier.php
```

Если зафиксировать `PAGEN_1`, достаточно поставить перед каталогом другой список, чтобы ссылка начала листать его. Приведение к `int` тоже допускает ошибку — из `'2extra'` получается номер `2`. `Navigation::next()` проверяет все три поля. Принимаются положительные целые и их десятичные записи без знака, пробелов и ведущих нулей. Для `NavPageCount` также принимается целочисленное значение `float`: Битрикс вычисляет число страниц через `floor()`. Функция рассчитана на прямую нумерацию страниц, обратная нумерация (`bDescPageNumbering`) не поддерживается. На последней странице и при некорректных полях функция возвращает `null`.

Витрина решает, какие параметры сохранить. В `$query` уже отобраны публичные фильтры, сортировка и номера страниц. [Общая функция приложения](examples/navigation.php) заменяет только один ключ и возвращает ссылку относительно текущего адреса.

```php
#region local/templates/shop/include/next_link.php
use Proand\Bitrix\Components\Navigation;

return static function (?object $navResult, array $query): ?string {
    $next = $navResult === null ? null : Navigation::next(result: $navResult);
    if ($next === null) {
        return null;
    }

    $query[$next['parameter']] = $next['page'];

    return '?' . http_build_query(data: $query, arg_separator: '&', encoding_type: PHP_QUERY_RFC3986);
};
#endregion local/templates/shop/include/next_link.php
```

### Новости и каталог на одной странице

Пусть `bitrix:news.list` уже на второй странице. Обе ссылки строятся из одной и той же исходной строки запроса. Для товаров меняется `PAGEN_2`, для новостей — `PAGEN_5`.

| Переход | Строка запроса |
|---|---|
| Текущая страница | `?material=glass&sort=price&PAGEN_2=1&PAGEN_5=2` |
| Следующая страница товаров | `?material=glass&sort=price&PAGEN_2=2&PAGEN_5=2` |
| Следующая страница новостей | `?material=glass&sort=price&PAGEN_2=1&PAGEN_5=3` |

Каждый шаблон передаёт в `$nextLink` свой объект навигации. Страница передаёт обоим компонентам массив `LINK_QUERY`. Для сборки URL берём исходные значения из `~LINK_QUERY`, чтобы в фильтр не попали HTML-сущности. Если ссылка попадает в кеш HTML, все влияющие на неё параметры должны входить в ключ кеша компонента.

```php
#region local/templates/shop/components/bitrix/news.list/feed/result_modifier.php
$nextLink = require __DIR__ . '/../../../../include/next_link.php';
$arResult['NEXT_URL'] = $nextLink(navResult: $arResult['NAV_RESULT'] ?? null, query: $arParams['~LINK_QUERY']);
#endregion local/templates/shop/components/bitrix/news.list/feed/result_modifier.php
```

```php
#region local/templates/shop/components/bitrix/news.list/feed/template.php
if ($arResult['NEXT_URL'] !== null) {
    $href = htmlspecialchars(string: $arResult['NEXT_URL'], flags: ENT_QUOTES | ENT_SUBSTITUTE, encoding: 'UTF-8');
    echo '<a href="', $href, '">Следующая страница</a>';
}
#endregion local/templates/shop/components/bitrix/news.list/feed/template.php
```

На последней странице новостей ссылка исчезнет только у новостей. Номера списков назначает Битрикс. Пакет не читает запрос и не хранит состояние между вызовами.

### Данные товаров для Vue в разных шаблонах витрины

Раздел каталога передаёт Vue список товаров и ссылку для догрузки. У подборки на главной тот же формат, но `nextUrl` равен `null`. В `PRODUCTS` приложение оставляет только публичные поля, например код и исходное название товара. В `NEXT_URL` лежит обычный URL с `&` между параметрами.

В каждом шаблоне приходится согласовывать два формата. `json_encode()` экранирует кавычки для JSON, но обратная косая черта перед кавычкой не защищает границу HTML-атрибута. Если экранировать название до сборки JSON, Vue может получить текст `&amp;` вместо `&`.

```php
#region local/templates/shop/components/bitrix/catalog.section/grid/template.php
$props = ['products' => $arResult['PRODUCTS'], 'nextUrl' => $arResult['NEXT_URL']];
$json = json_encode(value: $props, flags: JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$attribute = htmlspecialchars(string: $json, flags: ENT_QUOTES | ENT_SUBSTITUTE, encoding: 'UTF-8');
echo '<div class="product-list" data-props="', $attribute, '"></div>';
#endregion local/templates/shop/components/bitrix/catalog.section/grid/template.php
```

В [общем шаблоне витрины](examples/template.php) достаточно передать исходные данные в `PropsAttribute::encode()`. Пакет задаёт порядок кодирования и флаги для всех мест вывода.

```php
#region local/templates/shop/include/product_list.php
use Proand\Bitrix\Components\PropsAttribute;

return static function (array $products, ?string $nextUrl): string {
    $props = ['products' => $products, 'nextUrl' => $nextUrl];

    return '<div class="product-list" data-props="' . PropsAttribute::encode(props: $props) . '"></div>';
};
#endregion local/templates/shop/include/product_list.php
```

В обоих шаблонах вызов одинаков. Для подборки без пагинации ключ `NEXT_URL` можно опустить.

```php
#region local/templates/shop/components/bitrix/catalog.section/grid/template.php
$render = require __DIR__ . '/../../../../include/product_list.php';
echo $render(products: $arResult['PRODUCTS'], nextUrl: $arResult['NEXT_URL'] ?? null);
#endregion local/templates/shop/components/bitrix/catalog.section/grid/template.php
```

Браузер раскрывает HTML-сущности при чтении атрибута. В точке монтирования Vue остаётся разобрать JSON.

```js
import { createApp } from 'vue';
import ProductList from './ProductList.vue';

for (const node of document.querySelectorAll('.product-list[data-props]')) {
    createApp(ProductList, JSON.parse(node.dataset.props)).mount(node);
}
```

Повторное HTML-экранирование испортит JSON. Ошибка кодирования, в том числе невалидный UTF-8, вызовет `JsonException`. [Пример для двух шаблонов](examples/README.md)

## Подключение

```sh
composer require proand/bitrix-component-kit
```

Классы принимают или возвращают данные без состояния и доступны через Composer. Подключите автозагрузчик до возврата конфигурации в `bitrix/.settings.php`. Если Composer установлен в `local/`, используйте путь ниже.

```php
#region bitrix/.settings.php
require_once __DIR__ . '/../local/vendor/autoload.php';
#endregion bitrix/.settings.php
```

## Совместимость

| Компонент | Диапазон |
|---|---|
| PHP | `^8.3`, CI на 8.3 и 8.4 с минимальными и актуальными зависимостями |
| Битрикс | Любой результат компонента с полями `NavNum`, `NavPageNomer` и `NavPageCount` |
| Сторонние runtime-зависимости | Нет |

## Безопасность

Передавайте только поля, которые можно раскрыть посетителю страницы. Вставляйте результат `PropsAttribute::encode()` непосредственно в HTML-атрибут в кавычках на странице UTF-8. Для HTTP-ответа JSON и других контекстов вывода применяются их собственные правила. Клиент разбирает значение через `JSON.parse` и применяет безопасные DOM-операции для своего контекста.

## Попробовать без Битрикса

```sh
composer install --no-dev
php examples/run.php
```

[Сценарий витрины](examples/README.md) проверяет независимые переходы в каталоге и новостях, сохранение фильтров и чтение данных для Vue из HTML двух шаблонов.
