# Bitrix Component Kit

В приложениях на Laravel и Symfony контроллер разбирает запрос, выборка возвращает страницу данных, а представление решает, где вывести навигацию. Такое разделение особенно полезно на большой витрине. Когда покупатель выбирает 40 товаров на странице, размер выборки нужно передать базе до получения товаров. Перенос кнопки «Ещё» под рекламный блок не должен менять эту выборку.

В 1С-Битрикс каталог и новости уже умеют листаться независимо. Но как после обоих компонентов вывести две свои кнопки и передать те же переходы клиенту? У каждого списка свой `NavNum`. Если жёстко задать `PAGEN_1`, после добавления списка выше кнопка каталога может начать листать новости.

**Bitrix Component Kit** собирает строку страниц и адрес для «Ещё» из результата выборки. После работы компонента передайте в отдельный блок или JSON номера страниц и готовые URL.

```php
#region Контроллер витрины
use Proand\Bitrix\Components\Navigation;

$links = Navigation::fromResult(result: $nav)?->links(path: '/catalog/', query: $publicQuery);
$pagination = $links?->toArray();
$more = $links?->nextUrl;
#endregion Контроллер витрины
```

Здесь `$nav` — объект `NAV_RESULT`. При `NavNum = 2` и первой странице из четырёх переход ведёт на `/catalog/?sort=name&size=40&PAGEN_5=2&PAGEN_2=2`. Новости остаются на второй странице. На последней странице каталога `nextUrl` равен `null`, номера и переход назад остаются.

## Кейсы

### Строка страниц под двумя компонентами

В интернет-магазине товаров после сетки и новостей идёт рекламный блок. Под ним дизайнер разместил обе навигации. В [контроллере](examples/controller.php) магазин задаёт размер и сортировку до выборки. В шаблонах компонентов уберите повторный вывод `NAV_STRING` и сохраните состояние без адресов текущего запроса.

```php
#region result_modifier.php каждого списка
use Proand\Bitrix\Components\Navigation;

$nav = $arResult['NAV_RESULT'] ?? null;
$arResult['SHOP_PAGE'] = is_object(value: $nav) ? Navigation::fromResult(result: $nav)?->toArray() : null;
$this->getComponent()->setResultCacheKeys(arResultCacheKeys: ['SHOP_PAGE']);
#endregion result_modifier.php каждого списка
```

После `IncludeComponent` с `returnResult: true` восстановите состояние из результата. При попадании в кеш ссылки соберутся с актуальными фильтрами и страницей соседнего списка.

```php
#region catalog/index.php
use Proand\Bitrix\Components\PageState;

$data = $catalog['SHOP_PAGE'] ?? null;
$links = $data === null ? null : PageState::fromArray(data: $data)->links(
    path: '/catalog/', query: $input['query'], radius: 3,
);
$panel = require __DIR__ . '/../local/templates/shop/include/panel.php';
echo $panel(title: 'Товары', pagination: $links?->toArray());
#endregion catalog/index.php
```

[Полный пример](examples/README.md) проводит запрос через оба компонента. `pages` содержит пары `number` и `url` в пределах `radius` страниц слева и справа от текущей. При радиусе 3 видны все четыре страницы примера. По умолчанию радиус 2, допустимо от 0 до 100. Даже при нуле доступны `prevUrl` и `nextUrl`. Остальные поля `toArray()` — `current`, `total` и `hasNext`.

### Собственная кнопка «Ещё»

Штатный `CDBResult::GetPageNavStringEx()` и `bitrix:system.pagenavigation` уже учитывают запрос и выводят готовую навигацию. Для другой разметки, AJAX и API часто приходится собирать переход вручную. Даже для проверенных данных с прямой нумерацией нужен отдельный код.

```php
#region Один переход без пакета
$next = null;
if ($nav->NavPageNomer < $nav->NavPageCount) {
    $query = $publicQuery;
    $query['PAGEN_' . $nav->NavNum] = $nav->NavPageNomer + 1;
    $next = '/catalog/?' . http_build_query(data: $query, arg_separator: '&', encoding_type: PHP_QUERY_RFC3986);
}
#endregion Один переход без пакета
```

С пакетом достаточно `$links?->nextUrl`. Если обработчик сам формирует запрос, `Navigation::next(result: $nav)` вернёт только `['parameter' => 'PAGEN_2', 'page' => 2]` либо `null`. Обновление сетки и маршрутизация остаются в приложении.

### ЧПУ и ссылки для поисковых систем

`PageState::links()` по умолчанию подставляет свой `PAGEN_n`, включая первую страницу. Для маршрута `/catalog/page-2/` передайте [PageUrlBuilder](examples/navigation.php). Его `url(string $path, array $query, string $parameter, int $page): string` получает запрос без параметра этого списка. Входящий маршрут должен передать номер выборке. Для собственной выборки с именованной навигацией есть также `Bitrix\Main\UI\PageNavigation` с другим контрактом.

```php
#region Основная выдача
$pretty = require __DIR__ . '/../local/catalog/navigation.php';
$links = $state->links(path: '/catalog/', query: $publicQuery, builder: $pretty);
$seo = $links->seo(builder: $canonicalBuilder);
#endregion Основная выдача
```

Приложение выбирает основной список и реализует `CanonicalUrlBuilder::url(PageState $state, int $page): string`. Метод `seo()` вызывает его для текущей и существующих соседних страниц. Ключи `canonical`, `prev` и `next` содержат адреса для шаблона, отсутствующие соседи дают `null`. [Пример политики магазина](examples/run.php) исключает сортировку и новости. Пакет сам ничего не назначает в документе.

### Одни данные для API и Vue

В API отправьте JSON. В [шаблоне](examples/template.php) экранируйте его для конкретного атрибута в момент вывода.

```php
#region Шаблон приложения
$payload = ['products' => $products, 'pagination' => $links?->toArray()];
$json = json_encode(value: $payload, flags: JSON_THROW_ON_ERROR);
echo '<div data-props="', htmlspecialchars(string: $json, flags: ENT_QUOTES | ENT_SUBSTITUTE, encoding: 'UTF-8'), '"></div>';
#endregion Шаблон приложения
```

## Подключение

Когда пакет доступен в Composer-репозитории приложения, установите его в каталоге проекта.

```sh
composer require proand/bitrix-component-kit
```

При установке Composer в `local/` подключите автозагрузчик до возврата конфигурации в `bitrix/.settings.php`. Для стандартных адресов регистрировать сервисы не требуется.

```php
#region bitrix/.settings.php
require_once __DIR__ . '/../local/vendor/autoload.php';
#endregion bitrix/.settings.php
```

## Совместимость

| Компонент | Версии и условия |
|---|---|
| PHP | `^8.3`, матрица 8.3 и 8.4, внешних зависимостей времени исполнения нет |
| Битрикс | Сверено с main 26.150.0 и iblock 25.300.0. Объект `NAV_RESULT` с прямой нумерацией. Обратную нумерацию и показ всех записей пакет отклоняет |
| Поля | `NavNum`, `NavPageNomer` и `NavPageCount` — положительные целые либо их десятичные записи без знака, пробелов и ведущих нулей. Для количества допустим также конечный целочисленный `float` от 1 до границы `PHP_INT_MAX` исключительно |

Штатные компоненты преобразуют настройки `Y` и `N` в логические значения. При прямом вызове `CDBResult::NavQuery()` передавайте `false` для отключения `bDescPageNumbering` и `NavShowAll`. Строка `'N'` в этих полях результата означает для ядра включённый режим.

При некорректных полях или неподдерживаемом режиме обе функции Navigation возвращают `null`. На последней странице `fromResult()` сохраняет состояние, `next()` возвращает `null`. Для собственного массива используйте формат `PageState::toArray()` с ключами `parameter`, `current` и `total`. Ошибка формата, пути или радиуса вызывает `InvalidArgumentException`.

## Безопасность

Передавайте путь сайта без query и фрагмента, публичные параметры по списку разрешённых полей и доверенные построители URL. Не включайте токены или идентификаторы сессии. Экранируйте ссылки в шаблоне. [Политика безопасности](SECURITY.md)

## Попробовать без Битрикса

```sh
composer install --no-dev
php examples/run.php
```

[Пример](examples/README.md) проверит строку страниц, ЧПУ, SEO, две независимые ссылки, исчезновение одной кнопки на последней странице и совпадение данных Vue с JSON-ответом.
