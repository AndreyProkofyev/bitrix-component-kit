<?php

declare(strict_types=1);

namespace Proand\Bitrix\Components;

use InvalidArgumentException;

final readonly class PageLinks
{
    /** @var list<array{number: int, url: string}> */
    public array $pages;
    public ?string $prevUrl;
    public ?string $nextUrl;

    /** @param array<array-key, mixed> $query */
    public function __construct(
        private PageState $state,
        string $path,
        array $query,
        int $radius,
        ?PageUrlBuilder $builder,
    ) {
        if ($radius < 0 || $radius > 100) {
            throw new InvalidArgumentException(message: 'Expected a page radius between 0 and 100.');
        }
        if (!preg_match(pattern: '~^/(?!/)[^?#\\\\\x00-\x20\x7f]*$~D', subject: $path)) {
            throw new InvalidArgumentException(message: 'Expected a site path without a query or fragment.');
        }

        $pages = [];
        $prev = null;
        $next = null;
        # Radius zero still needs the two neighbours. Bound offsets before adding to avoid overflow.
        $limit = $radius === 0 ? 1 : $radius;
        for ($offset = -$limit; $offset <= $limit; ++$offset) {
            if ($offset < 1 - $state->current || $offset > $state->total - $state->current) {
                continue;
            }

            $number = $state->current + $offset;
            if (!$builder instanceof PageUrlBuilder) {
                $query[$state->parameter] = $number;
                $url = $path . '?' . http_build_query(data: $query, arg_separator: '&', encoding_type: PHP_QUERY_RFC3986);
            } else {
                unset($query[$state->parameter]);
                $url = $builder->url(path: $path, query: $query, parameter: $state->parameter, page: $number);
            }

            if ($offset === -1) {
                $prev = $url;
            } elseif ($offset === 1) {
                $next = $url;
            }
            if (abs(num: $offset) <= $radius) {
                $pages[] = ['number' => $number, 'url' => $url];
            }
        }

        $this->pages = $pages;
        $this->prevUrl = $prev;
        $this->nextUrl = $next;
    }

    /** @return array{current: int, total: int, hasNext: bool, pages: list<array{number: int, url: string}>, prevUrl: ?string, nextUrl: ?string} */
    public function toArray(): array
    {
        return [
            'current' => $this->state->current,
            'total' => $this->state->total,
            'hasNext' => $this->state->hasNext(),
            'pages' => $this->pages,
            'prevUrl' => $this->prevUrl,
            'nextUrl' => $this->nextUrl,
        ];
    }

    /** @return array{canonical: string, prev: ?string, next: ?string} */
    public function seo(CanonicalUrlBuilder $builder): array
    {
        $prev = $this->state->previousPage();
        $next = $this->state->nextPage();

        return [
            'canonical' => $builder->url(state: $this->state, page: $this->state->current),
            'prev' => $prev === null ? null : $builder->url(state: $this->state, page: $prev),
            'next' => $next === null ? null : $builder->url(state: $this->state, page: $next),
        ];
    }
}
