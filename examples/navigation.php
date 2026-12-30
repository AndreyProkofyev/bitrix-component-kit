<?php

declare(strict_types=1);

use Proand\Bitrix\Components\Navigation;

#region local/templates/shop/include/next_link.php
# Адрес относительно текущей страницы. Набор публичных параметров задаёт витрина.
return static function (?object $navResult, array $query): ?string {
    $next = $navResult === null ? null : Navigation::next(result: $navResult);
    if ($next === null) {
        return null;
    }

    $query[$next['parameter']] = $next['page'];

    return '?' . http_build_query(data: $query, arg_separator: '&', encoding_type: PHP_QUERY_RFC3986);
};
#endregion local/templates/shop/include/next_link.php
