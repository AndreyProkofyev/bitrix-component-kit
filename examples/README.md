# Две строки навигации под списками товаров и новостей

В интернет-магазине товаров покупатель отфильтровал стеклянные вазы, отсортировал их по названию, выбрал по 40 товаров на странице и открыл вторую страницу новостей. Внизу страницы нужны два ряда страниц со ссылками «Ещё». Когда новости кончатся, «Ещё товары» должна сохранить последнюю страницу новостей.

## Как контроллер принимает запрос

Для запроса `?material=glass&sort=name&size=40&PAGEN_2=1&PAGEN_5=2` нужны 40 товаров по названию и вторая страница новостей. Если изменить размер в шаблоне через `array_slice()`, выборка уже выполнена. При штатном лимите в 20 товаров ещё 20 в результате просто нет.

Скопируйте файлы приложения. В составе API пакета их нет.

| Файл | Куда положить | Задача |
|---|---|---|
| [controller.php](controller.php) | `local/catalog/controller.php` | Задать размер, режим и сортировку до выборки. Отобрать публичные параметры для ссылок |
| [navigation.php](navigation.php) | `local/catalog/navigation.php` | Опционально включить ЧПУ каталога |
| [panel.php](panel.php) | `local/templates/shop/include/panel.php` | Отдельно вывести доступные ссылки и экранировать адреса |

В `$catalogParams` и `$newsParams` передайте настройки существующих компонентов. ID инфоблоков берите из конфигурации по кодам `catalog` и `news`. Предполагается, что магазин уже настроил фильтр по материалу. Пример сохраняет его публичное значение в ссылке.

```php
#region catalog/index.php
use Bitrix\Main\Context;

$prepare = require __DIR__ . '/../local/catalog/controller.php';
$input = $prepare(
    query: Context::getCurrent()->getRequest()->getQueryList()->toArray(),
    catalogParams: $catalogParams,
    newsParams: $newsParams,
);
#endregion catalog/index.php
```

Контроллер разрешает 20 или 40 товаров, для новостей задаёт 6 записей. Сортировка каталога идёт по `NAME` или `SORT`, при равенстве — по `ID`. Для `size=5000` сработает лимит 20. Функция убирает устаревший `ELEMENT_COUNT` и выключает вычисление количества по рядам. Пример рассчитан на обычную сетку без отложенной загрузки.

## Что оставить в компоненте

Для готовой разметки достаточно вывести `NAV_STRING`. Для собственной панели передайте три скалярных значения через `PageState::toArray()`.

Включите постраничную выборку в `bitrix:catalog.section` и `bitrix:news.list`. В своих шаблонах `grid` и `feed` уберите повторный вывод навигации. В каждый `result_modifier.php` добавьте этот фрагмент.

```php
#region local/templates/shop/components/bitrix/catalog.section/grid/result_modifier.php
use Proand\Bitrix\Components\Navigation;

$nav = $arResult['NAV_RESULT'] ?? null;
$arResult['SHOP_PAGE'] = is_object(value: $nav) ? Navigation::fromResult(result: $nav)?->toArray() : null;
$this->getComponent()->setResultCacheKeys(arResultCacheKeys: ['SHOP_PAGE']);
#endregion local/templates/shop/components/bitrix/catalog.section/grid/result_modifier.php
```

Без последней строки ключ может исчезнуть из результата после шаблона. Не передавайте наружу весь объект выборки. После добавления ключа очистите прежние записи кеша этих компонентов.

## Как вывести ссылки после обоих списков

Продолжите страницу после подготовки `$input`. Сохраняйте порядок вызовов компонентов между запросами. Активную страницу каждого списка ядро читает по своему `PAGEN_n`. Два произвольных параметра `PAGE` в `arParams` не управляют этой нумерацией.

```php
#region catalog/index.php
$catalog = $APPLICATION->IncludeComponent(
    componentName: 'bitrix:catalog.section',
    componentTemplate: 'grid',
    arParams: $input['catalog'],
    returnResult: true,
);
$news = $APPLICATION->IncludeComponent(
    componentName: 'bitrix:news.list',
    componentTemplate: 'feed',
    arParams: $input['news'],
    returnResult: true,
);

$panel = require __DIR__ . '/../local/templates/shop/include/panel.php';
$pagination = [];
foreach (['Товары' => $catalog, 'Новости' => $news] as $title => $result) {
    $data = $result['SHOP_PAGE'] ?? null;
    $state = $data === null ? null : \Proand\Bitrix\Components\PageState::fromArray(data: $data);
    $links = $state?->links(path: '/catalog/', query: $input['query'], radius: 3);
    $pagination[$title] = $links?->toArray();
    echo $panel(title: $title, pagination: $pagination[$title]);
}
#endregion catalog/index.php
```

Для каталога меняется только `PAGEN_2`. На третьей странице новостей останется переход назад, а «Ещё» каталога поведёт на `/catalog/?material=glass&sort=name&size=40&PAGEN_2=2&PAGEN_5=3`. Разбор запроса в `controller.php` влияет на параметры компонентов и на будущие ссылки. Он не меняет исходный запрос, из которого ядро получает номера страниц. Для собственной схемы `?page=3` или ЧПУ потребуется обработка входящего адреса на стороне приложения.

## Как отдать тот же переход клиенту

Если подходит готовая догрузка стандартного шаблона каталога, включите `LAZY_LOAD`. Для собственного запроса «Показать ещё» используйте `$pagination['Товары']['nextUrl'] ?? null`. Обработчик должен понимать этот номер навигации. Если отдельный обработчик запускает только один список, его `NavNum` может отличаться. После ответа клиент обновляет ссылку или убирает кнопку при `null`.

Для первого вывода Vue скопируйте [template.php](template.php) в `local/templates/shop/include/product_list.php`. Это вариант представления списка. В `$products` передайте только публичные данные из приложения. Для API и Vue здесь показаны две отдельные точки вывода. В обработчике API соберите `$pagination` из результатов выборки без вызова `$panel` и вывода HTML. Вызов компонента с `returnResult: true` по-прежнему выводит шаблон.

```php
#region local/templates/shop/include/mount.php
$render = require __DIR__ . '/product_list.php';
echo $render(payload: ['products' => $products, 'pagination' => $pagination['Товары']]);
#endregion local/templates/shop/include/mount.php
```

```php
#region api/catalog/index.php
$payload = ['products' => array_values(array: $products), 'pagination' => $pagination['Товары']];
header(header: 'Content-Type: application/json; charset=UTF-8');
echo json_encode(value: $payload, flags: JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
#endregion api/catalog/index.php
```

В [шаблоне](template.php) JSON проходит через `htmlspecialchars()` только при выводе в атрибут. В браузере читайте `JSON.parse(node.dataset.props)`. Пример [ЧПУ и canonical](run.php) показывает два независимых правила для адресов каталога.

## Запуск без Битрикса

Из корня пакета после установки зависимостей выполните одну команду.

```sh
php examples/run.php
```

[Прогон](run.php) проверяет выбор размера и сортировки, отбрасывание служебных параметров, затем на моделях результатов проверяет вывод панели, независимые переходы с `PAGEN_2` и `PAGEN_5`, повторное использование состояния каталога при изменении страницы новостей, отсутствие лишних кнопок и разбор атрибута с кавычками, `&` и угловыми скобками. PHP проверяет совпадение данных с JSON для каталога. Сам Битрикс, кеш, AJAX и Vue в прогоне не запускаются.
