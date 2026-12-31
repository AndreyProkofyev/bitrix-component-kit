<?php

declare(strict_types=1);

#region local/templates/shop/include/product_list.php
return static function (array $payload): string {
    $json = json_encode(value: $payload, flags: JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $attribute = htmlspecialchars(string: $json, flags: ENT_QUOTES | ENT_SUBSTITUTE, encoding: 'UTF-8');

    return '<div class="product-list" data-props="' . $attribute . '"></div>';
};
#endregion local/templates/shop/include/product_list.php
