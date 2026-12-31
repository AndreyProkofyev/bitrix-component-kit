<?php

declare(strict_types=1);

namespace Proand\Bitrix\Components;

use InvalidArgumentException;

final readonly class PageState
{
    /** @var positive-int */
    public int $current;

    public function __construct(
        public string $parameter,
        int $current,
        public int $total,
    ) {
        if (!preg_match(pattern: '/^PAGEN_([1-9][0-9]*)$/D', subject: $parameter, matches: $matches)
            || (string) (int) $matches[1] !== $matches[1] || $current < 1 || $current > $total
        ) {
            throw new InvalidArgumentException(message: 'Invalid pagination state.');
        }
        $this->current = $current;
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): self
    {
        if (!is_string(value: $data['parameter'] ?? null)
            || !is_int(value: $data['current'] ?? null) || !is_int(value: $data['total'] ?? null)
        ) {
            throw new InvalidArgumentException(message: 'Incomplete or invalid pagination data.');
        }

        return new self(parameter: $data['parameter'], current: $data['current'], total: $data['total']);
    }

    /** @return array{parameter: string, current: int, total: int} */
    public function toArray(): array
    {
        return ['parameter' => $this->parameter, 'current' => $this->current, 'total' => $this->total];
    }

    public function previousPage(): ?int
    {
        return $this->current > 1 ? $this->current - 1 : null;
    }

    /** @return positive-int|null */
    public function nextPage(): ?int
    {
        return $this->hasNext() ? $this->current + 1 : null;
    }

    public function hasNext(): bool
    {
        return $this->current < $this->total;
    }

    /** @param array<array-key, mixed> $query */
    public function links(string $path, array $query = [], int $radius = 2, ?PageUrlBuilder $builder = null): PageLinks
    {
        return new PageLinks(state: $this, path: $path, query: $query, radius: $radius, builder: $builder);
    }
}
