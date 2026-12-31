<?php

declare(strict_types=1);

# Шаблон списка товаров. Выводит только разметку карточек.
# Навигацию и данные для Vue страница готовит после вызова компонентов: шаблон выполняется раньше,
# а ссылки зависят от параметров запроса, которые выбирает страница.

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    return;
}

/** @var array<string, mixed> $arResult */

#region Product cards
?>
<div class="product-list">
    <?php foreach (is_array(value: $arResult['ITEMS'] ?? null) ? $arResult['ITEMS'] : [] as $item) { ?>
        <?php if (!is_array(value: $item)) { continue; } ?>
        <article class="product-card">
            <a href="<?= htmlspecialchars(string: (string) ($item['DETAIL_PAGE_URL'] ?? ''), flags: ENT_QUOTES | ENT_SUBSTITUTE, encoding: 'UTF-8') ?>"><?= htmlspecialchars(string: (string) ($item['NAME'] ?? ''), flags: ENT_QUOTES | ENT_SUBSTITUTE, encoding: 'UTF-8') ?></a>
        </article>
    <?php } ?>
</div>
#endregion Product cards
