<?php

declare(strict_types=1);

#region local/templates/shop/include/panel.php
return static function (string $title, ?array $pagination): string {
    if ($pagination === null || $pagination['total'] === 1) {
        return '';
    }

    $escape = static fn (string $value): string => htmlspecialchars(
        string: $value, flags: ENT_QUOTES | ENT_SUBSTITUTE, encoding: 'UTF-8',
    );
    $html = '<nav aria-label="' . $escape(value: $title) . '">';
    if ($pagination['prevUrl'] !== null) {
        $html .= '<a href="' . $escape(value: $pagination['prevUrl']) . '">Назад</a> ';
    }

    foreach ($pagination['pages'] as $item) {
        $html .= $item['number'] === $pagination['current']
            ? '<span aria-current="page">' . $item['number'] . '</span> '
            : '<a href="' . $escape(value: $item['url']) . '">' . $item['number'] . '</a> ';
    }

    if ($pagination['nextUrl'] !== null) {
        $html .= '<a class="more" href="' . $escape(value: $pagination['nextUrl']) . '">Ещё</a>';
    }

    return $html . '</nav>';
};
#endregion local/templates/shop/include/panel.php
