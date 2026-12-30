<?php

declare(strict_types=1);

namespace Proand\Bitrix\Components;

final class Navigation
{
    /** @return array{parameter: string, page: positive-int}|null */
    public static function next(object $result): ?array
    {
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
        if ($number === null || $page === null || $total === null || $page >= $total) {
            return null;
        }

        return ['parameter' => 'PAGEN_' . $number, 'page' => $page + 1];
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
