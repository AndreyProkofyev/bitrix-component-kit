<?php

declare(strict_types=1);

use Proand\Bitrix\Components\PropsAttribute;

#region local/templates/shop/include/product_list.php
# Общая точка монтирования Vue для раздела каталога и подборки на главной.
return static function (array $products, ?string $nextUrl): string {
    $props = ['products' => $products, 'nextUrl' => $nextUrl];

    return '<div class="product-list" data-props="' . PropsAttribute::encode(props: $props) . '"></div>';
};
#endregion local/templates/shop/include/product_list.php
