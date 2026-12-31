<?php

declare(strict_types=1);

namespace Proand\Bitrix\Components\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Proand\Bitrix\Components\Navigation;
use Proand\Bitrix\Components\PageState;

final class PageStateTest extends TestCase
{
    public function testNoViewHelper(): void
    {
        $this->assertFalse(condition: class_exists(class: 'Proand\\Bitrix\\Components\\PropsAttribute'));
    }

    public function testLastPageSurvivesCacheRoundTrip(): void
    {
        $state = Navigation::fromResult(result: (object) [
            'NavNum' => '5', 'NavPageNomer' => '3', 'NavPageCount' => 3.0, 'bShowAll' => true, 'NavShowAll' => false,
        ]);
        $this->assertInstanceOf(expected: PageState::class, actual: $state);
        $data = ['parameter' => 'PAGEN_5', 'current' => 3, 'total' => 3];
        $this->assertSame(expected: $data, actual: $state->toArray());
        $restored = PageState::fromArray(data: $data);
        $this->assertSame(expected: 2, actual: $restored->previousPage());
        $this->assertNull(actual: $restored->nextPage());
        $this->assertFalse(condition: $restored->hasNext());
    }

    /** @param array<string, mixed> $fields */
    #[DataProvider(methodName: 'invalidResults')]
    public function testRejectsUnsupportedResults(array $fields): void
    {
        $result = (object) ($fields + ['NavNum' => 2, 'NavPageNomer' => 1, 'NavPageCount' => 4]);
        $this->assertNull(actual: Navigation::fromResult(result: $result));
        $this->assertNull(actual: Navigation::next(result: $result));
    }

    /** @return iterable<array{array<string, mixed>}> */
    public static function invalidResults(): iterable
    {
        yield [['bDescPageNumbering' => true]];
        yield [['bDescPageNumbering' => 'N', 'NavPageCount' => 3.0]];
        yield [['NavShowAll' => true]];
        yield [['NavShowAll' => 'N', 'NavPageCount' => 1.0]];
        yield [['NavShowAll' => 'Y']];
        yield [['NavPageNomer' => 5]];
        yield [['NavPageNomer' => '01']];
        yield [['NavPageCount' => ' 4']];
        yield [['NavPageCount' => 0]];
        yield [['NavNum' => '+2']];
    }

    /** @param array<string, mixed> $data */
    #[DataProvider(methodName: 'invalidStates')]
    public function testRejectsInvalidCache(array $data): void
    {
        $this->expectException(exception: InvalidArgumentException::class);
        PageState::fromArray(data: $data);
    }

    /** @return iterable<array{array<string, mixed>}> */
    public static function invalidStates(): iterable
    {
        yield [[]];
        foreach (['PAGEN_0', 'PAGEN_01', 'PAGEN_2&sort', 'page', 'PAGEN_' . PHP_INT_MAX . '0'] as $parameter) {
            yield [['parameter' => $parameter, 'current' => 1, 'total' => 3]];
        }

        yield [['parameter' => 'PAGEN_1', 'current' => '1', 'total' => 1]];
        yield [['parameter' => 'PAGEN_1', 'current' => 0, 'total' => 1]];
        yield [['parameter' => 'PAGEN_1', 'current' => 4, 'total' => 3]];
    }
}
