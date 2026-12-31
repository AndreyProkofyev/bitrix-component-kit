<?php

declare(strict_types=1);

namespace Proand\Bitrix\Components;

final class Navigation
{
    /** @return array{parameter: string, page: positive-int}|null */
    public static function next(object $result): ?array
    {
        $state = self::fromResult(result: $result);
        $page = $state?->nextPage();

        return $page === null ? null : ['parameter' => $state->parameter, 'page' => $page];
    }

    public static function fromResult(object $result): ?PageState
    {
        foreach ([$result->bDescPageNumbering ?? false, $result->NavShowAll ?? false] as $flag) {
            # CDBResult::NavQuery treats the literal string 'N' as true.
            if (!in_array(needle: $flag, haystack: [false, 0, '0', ''], strict: true)) {
                return null;
            }
        }

        $number = self::positiveInteger(value: $result->NavNum ?? null);
        $page = self::positiveInteger(value: $result->NavPageNomer ?? null);
        $count = $result->NavPageCount ?? null;
        # Bitrix CDBResult calculates NavPageCount with floor(), which returns a float.
        if (is_float(value: $count)) {
            $count = is_finite(num: $count) && $count >= 1.0 && $count < PHP_INT_MAX && floor(num: $count) === $count
                ? (int) $count
                : null;
        }
        $total = self::positiveInteger(value: $count);
        if ($number === null || $page === null || $total === null || $page > $total) {
            return null;
        }

        return new PageState(parameter: 'PAGEN_' . $number, current: $page, total: $total);
    }

    /** @return positive-int|null */
    private static function positiveInteger(mixed $value): ?int
    {
        if (is_string(value: $value)) {
            $number = (int) $value;
            if ((string) $number !== $value) {
                return null;
            }

            $value = $number;
        }

        return is_int(value: $value) && $value > 0 ? $value : null;
    }
}
