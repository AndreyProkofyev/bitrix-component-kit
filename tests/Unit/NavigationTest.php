<?php

declare(strict_types=1);

namespace Proand\Bitrix\Components\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Proand\Bitrix\Components\Navigation;

final class NavigationTest extends TestCase
{
    public function testSeparatesPagersOnOnePage(): void
    {
        $grid = (object) ['NavNum' => 2, 'NavPageNomer' => 1, 'NavPageCount' => 3];
        $recommendations = (object) ['NavNum' => '5', 'NavPageNomer' => '2', 'NavPageCount' => '3'];

        $this->assertSame(expected: ['parameter' => 'PAGEN_2', 'page' => 2], actual: Navigation::next(result: $grid));
        $this->assertSame(expected: ['parameter' => 'PAGEN_5', 'page' => 3], actual: Navigation::next(result: $recommendations));
        $this->assertSame(expected: '2', actual: $recommendations->NavPageNomer);
    }

    public function testAcceptsPageCountCalculatedByBitrix(): void
    {
        $count = floor(num: 61 / 20);
        ++$count;
        $result = (object) ['NavNum' => 2, 'NavPageNomer' => 1, 'NavPageCount' => $count];

        $this->assertSame(expected: ['parameter' => 'PAGEN_2', 'page' => 2], actual: Navigation::next(result: $result));

        $result->NavPageNomer = 4;
        $this->assertNull(actual: Navigation::next(result: $result));
    }

    /** @param array<string, mixed> $fields */
    #[DataProvider(methodName: 'nonNavigableResults')]
    public function testHasNoNextPage(array $fields): void
    {
        $this->assertNull(actual: Navigation::next(result: (object) $fields));
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function nonNavigableResults(): iterable
    {
        yield 'no navigation' => [[]];
        yield 'one page' => [['NavNum' => 1, 'NavPageNomer' => 1, 'NavPageCount' => 1]];
        yield 'beyond the end' => [['NavNum' => 1, 'NavPageNomer' => 4, 'NavPageCount' => 3]];
        yield 'zero page' => [['NavNum' => 1, 'NavPageNomer' => '0', 'NavPageCount' => '3']];
        yield 'negative pager' => [['NavNum' => -2, 'NavPageNomer' => 1, 'NavPageCount' => 3]];
        yield 'non-canonical string' => [['NavNum' => '2extra', 'NavPageNomer' => 1, 'NavPageCount' => 3]];
        yield 'float' => [['NavNum' => 2.4, 'NavPageNomer' => 1, 'NavPageCount' => 3]];
        yield 'fractional page count' => [['NavNum' => 1, 'NavPageNomer' => 1, 'NavPageCount' => 3.5]];
        yield 'infinite page count' => [['NavNum' => 1, 'NavPageNomer' => 1, 'NavPageCount' => INF]];
        yield 'undefined page count' => [['NavNum' => 1, 'NavPageNomer' => 1, 'NavPageCount' => NAN]];
        yield 'page count beyond integer range' => [['NavNum' => 1, 'NavPageNomer' => 1, 'NavPageCount' => (float) PHP_INT_MAX]];
        yield 'boolean' => [['NavNum' => true, 'NavPageNomer' => 1, 'NavPageCount' => 3]];
        yield 'array' => [['NavNum' => [2], 'NavPageNomer' => 1, 'NavPageCount' => 3]];
        yield 'overflow' => [['NavNum' => 2, 'NavPageNomer' => 1, 'NavPageCount' => PHP_INT_MAX . '0']];
    }

    public function testLastRepresentablePageDoesNotOverflow(): void
    {
        $result = (object) ['NavNum' => 1, 'NavPageNomer' => PHP_INT_MAX - 1, 'NavPageCount' => PHP_INT_MAX];

        $this->assertSame(expected: ['parameter' => 'PAGEN_1', 'page' => PHP_INT_MAX], actual: Navigation::next(result: $result));
    }
}
