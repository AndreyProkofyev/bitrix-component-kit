<?php

declare(strict_types=1);

namespace Proand\Bitrix\Components;

interface PageUrlBuilder
{
    /** @param array<array-key, mixed> $query */
    public function url(string $path, array $query, string $parameter, int $page): string;
}
