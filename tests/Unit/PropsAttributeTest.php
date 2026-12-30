<?php

declare(strict_types=1);

namespace Proand\Bitrix\Components\Tests\Unit;

use JsonException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Proand\Bitrix\Components\PropsAttribute;

final class PropsAttributeTest extends TestCase
{
    public function testEscapesForOneAttributeAndPreservesProps(): void
    {
        $props = [
            'title' => "Стол &quot; <новинка> 'компактный' \"60 см\"",
            'next' => ['parameter' => 'PAGEN_3', 'page' => 2],
            'links' => ['/catalog/kitchen/'],
        ];

        $attribute = PropsAttribute::encode(props: $props);

        $this->assertFalse(condition: strpbrk(string: $attribute, characters: "<>\"'"));
        $this->assertStringContainsString(needle: '&amp;quot;', haystack: $attribute);
        $this->assertStringContainsString(needle: '/catalog/kitchen/', haystack: $attribute);
        $this->assertSame(expected: $props, actual: json_decode(
            json: htmlspecialchars_decode(string: $attribute, flags: ENT_QUOTES),
            associative: true,
            flags: JSON_THROW_ON_ERROR,
        ));
    }

    public function testKeepsEmptyArrayAsJsonArray(): void
    {
        $this->assertSame(expected: '[]', actual: PropsAttribute::encode(props: []));
    }

    #[DataProvider(methodName: 'invalidJsonValues')]
    public function testReportsInvalidJson(mixed $value): void
    {
        $this->expectException(exception: JsonException::class);

        PropsAttribute::encode(props: ['value' => $value]);
    }

    /** @return iterable<string, array{mixed}> */
    public static function invalidJsonValues(): iterable
    {
        yield 'invalid UTF-8' => ["\xFF"];
        yield 'non-finite number' => [INF];
    }
}
