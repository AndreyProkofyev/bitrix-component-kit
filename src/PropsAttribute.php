<?php

declare(strict_types=1);

namespace Proand\Bitrix\Components;

use JsonException;

final class PropsAttribute
{
    /**
     * @param array<array-key, mixed> $props
     * @throws JsonException
     */
    public static function encode(array $props): string
    {
        return htmlspecialchars(
            string: json_encode(
                value: $props,
                flags: JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
            ),
            flags: ENT_QUOTES | ENT_SUBSTITUTE,
            encoding: 'UTF-8',
        );
    }
}
