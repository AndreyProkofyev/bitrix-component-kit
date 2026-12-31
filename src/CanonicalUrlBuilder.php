<?php

declare(strict_types=1);

namespace Proand\Bitrix\Components;

interface CanonicalUrlBuilder
{
    public function url(PageState $state, int $page): string;
}
