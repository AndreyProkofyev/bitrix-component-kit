<?php

declare(strict_types=1);

# Шаблон списка товаров. Навигацию он не выводит: страница показывает её ниже, после рекламного блока.
# Для Vue список и навигация уходят в data-props. Страница передаёт сюда $pagination['catalog'].

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    return;
}

/** @var array<string, mixed> $arResult */
/** @var array<string, mixed>|null $pagination */

#region Product list for Vue
$json = json_encode(
    value: ['products' => $arResult['ITEMS'] ?? [], 'pagination' => $pagination['catalog'] ?? null],
    flags: JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
);
?>
<div class="product-list" data-props="<?= htmlspecialchars(string: (string) $json, flags: ENT_QUOTES | ENT_SUBSTITUTE, encoding: 'UTF-8') ?>"></div>
<?php # Здесь выводятся карточки товаров. ?>
#endregion Product list for Vue
