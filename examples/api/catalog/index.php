<?php

declare(strict_types=1);

# api/catalog/index.php — список товаров и навигация в JSON для фронтенда магазина.
# $products и $pagination страница получает так же, как catalog/index.php.

/** @var list<array<string, mixed>> $products */
/** @var array<string, array<string, mixed>|null> $pagination */

#region JSON response
echo json_encode(
    value: ['products' => $products, 'pagination' => $pagination['catalog']],
    flags: JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
);
#endregion JSON response
