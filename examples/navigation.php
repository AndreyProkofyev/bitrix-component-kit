<?php

declare(strict_types=1);

use Proand\Bitrix\Components\PageUrlBuilder;

#region local/catalog/navigation.php
# На сайте маршрут /catalog/page-2/ уже передаёт номер страницы выборке каталога.
return new class implements PageUrlBuilder {
    public function url(string $path, array $query, string $parameter, int $page): string
    {
        $base = $page === 1 ? $path : $path . 'page-' . $page . '/';
        $suffix = http_build_query(data: $query, arg_separator: '&', encoding_type: PHP_QUERY_RFC3986);

        return $suffix === '' ? $base : $base . '?' . $suffix;
    }
};
#endregion local/catalog/navigation.php
