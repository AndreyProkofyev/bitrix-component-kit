<?php

declare(strict_types=1);

#region local/catalog/controller.php
# Каталог показывает по 20 или 40 товаров. В ленте всегда шесть новостей.
return static function (array $query, array $catalogParams, array $newsParams): array {
    $size = ($query['size'] ?? null) === '40' ? 40 : 20;
    $sort = ($query['sort'] ?? null) === 'name' ? 'name' : 'default';
    $pager = [
        'DISPLAY_BOTTOM_PAGER' => 'Y',
        'PAGER_DESC_NUMBERING' => 'N',
        'PAGER_SHOW_ALL' => 'N',
    ];

    # У каталога старый параметр ELEMENT_COUNT и расчёт по рядам могут изменить размер.
    unset($catalogParams['ELEMENT_COUNT']);
    $catalog = [
        ...$catalogParams,
        ...$pager,
        'PREDICT_ELEMENT_COUNT' => 'N',
        'PAGE_ELEMENT_COUNT' => $size,
        'ELEMENT_SORT_FIELD' => $sort === 'name' ? 'NAME' : 'SORT',
        'ELEMENT_SORT_ORDER' => 'ASC',
        'ELEMENT_SORT_FIELD2' => 'ID',
        'ELEMENT_SORT_ORDER2' => 'ASC',
    ];

    # Фильтр по материалу настраивает магазин до вызова этой функции.
    # Для ссылок сохраняем только публичные параметры страницы.
    $public = [];
    if (in_array(needle: $query['material'] ?? null, haystack: ['glass', 'clay'], strict: true)) {
        $public['material'] = $query['material'];
    }

    $public['sort'] = $sort;
    $public['size'] = (string) $size;
    foreach ($query as $key => $value) {
        if (is_string(value: $key) && preg_match(pattern: '/^PAGEN_[1-9][0-9]*$/D', subject: $key)
            && is_string(value: $value) && (int) $value > 0 && (string) (int) $value === $value
        ) {
            $public[$key] = $value;
        }
    }

    return [
        'catalog' => $catalog,
        'news' => [...$newsParams, ...$pager, 'NEWS_COUNT' => 6],
        'query' => $public,
    ];
};
#endregion local/catalog/controller.php
