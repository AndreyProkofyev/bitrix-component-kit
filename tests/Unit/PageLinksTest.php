<?php

declare(strict_types=1);

namespace Proand\Bitrix\Components\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Proand\Bitrix\Components\CanonicalUrlBuilder;
use Proand\Bitrix\Components\PageState;
use Proand\Bitrix\Components\PageUrlBuilder;

final class PageLinksTest extends TestCase
{
    public function testOnlyOwnParameterChanges(): void
    {
        $state = new PageState(parameter: 'PAGEN_2', current: 3, total: 8);
        $query = ['sort' => 'a b', 'size' => 40, 'color' => ['a&b'], 'PAGEN_5' => 2, 'PAGEN_2' => 3];
        $base = '/catalog/?sort=a%20b&size=40&color%5B0%5D=a%26b&PAGEN_5=2&PAGEN_2=';
        $data = $state->links(path: '/catalog/', query: $query, radius: 1)->toArray();
        $this->assertSame(expected: [
            'current' => 3, 'total' => 8, 'hasNext' => true,
            'pages' => [
                ['number' => 2, 'url' => $base . '2'],
                ['number' => 3, 'url' => $base . '3'],
                ['number' => 4, 'url' => $base . '4'],
            ],
            'prevUrl' => $base . '2', 'nextUrl' => $base . '4',
        ], actual: $data);
        $news = new PageState(parameter: 'PAGEN_5', current: 2, total: 3);
        $this->assertSame(expected: '/catalog/?sort=a%20b&size=40&color%5B0%5D=a%26b&PAGEN_5=3&PAGEN_2=3',
            actual: $news->links(path: '/catalog/', query: $query)->nextUrl);
    }

    public function testFirstAndLastWithSeoPolicy(): void
    {
        $builder = new class implements CanonicalUrlBuilder {
            public function url(PageState $state, int $page): string
            {
                return 'https://shop.example/' . ($page === 1 ? '' : 'page-' . $page . '/');
            }
        };
        $first = (new PageState(parameter: 'PAGEN_1', current: 1, total: 4))->links(path: '/', query: ['sort' => 'name']);
        $this->assertNull(actual: $first->prevUrl);
        $this->assertCount(expectedCount: 3, haystack: $first->pages);
        $this->assertSame(expected: [
            'canonical' => 'https://shop.example/', 'prev' => null, 'next' => 'https://shop.example/page-2/',
        ], actual: $first->seo(builder: $builder));
        $last = (new PageState(parameter: 'PAGEN_1', current: 3, total: 3))->links(path: '/');
        $this->assertNull(actual: $last->nextUrl);
        $this->assertSame(expected: [
            'canonical' => 'https://shop.example/page-3/', 'prev' => 'https://shop.example/page-2/', 'next' => null,
        ], actual: $last->seo(builder: $builder));
    }

    public function testCustomBuilderAndZeroRadius(): void
    {
        $builder = new class implements PageUrlBuilder {
            public function url(string $path, array $query, string $parameter, int $page): string
            {
                return $path . 'page-' . $page . '/?' . http_build_query(data: $query);
            }
        };
        $state = new PageState(parameter: 'PAGEN_2', current: 2, total: 3);
        $links = $state->links(path: '/shop/', query: ['PAGEN_2' => 2, 'PAGEN_5' => 4], radius: 0, builder: $builder);
        $this->assertSame(expected: [['number' => 2, 'url' => '/shop/page-2/?PAGEN_5=4']], actual: $links->pages);
        $this->assertSame(expected: '/shop/page-1/?PAGEN_5=4', actual: $links->prevUrl);
        $this->assertSame(expected: '/shop/page-3/?PAGEN_5=4', actual: $links->nextUrl);
    }

    public function testOnePage(): void
    {
        $links = (new PageState(parameter: 'PAGEN_2', current: 1, total: 1))->links(path: '/');
        $this->assertSame(expected: [['number' => 1, 'url' => '/?PAGEN_2=1']], actual: $links->pages);
        $this->assertNull(actual: $links->prevUrl);
        $this->assertNull(actual: $links->nextUrl);
    }

    public function testWindowDoesNotOverflow(): void
    {
        $links = (new PageState(parameter: 'PAGEN_2', current: PHP_INT_MAX, total: PHP_INT_MAX))->links(path: '/');
        $this->assertCount(expectedCount: 3, haystack: $links->pages);
        $this->assertSame(expected: PHP_INT_MAX, actual: $links->pages[2]['number']);
        $this->assertNull(actual: $links->nextUrl);
    }

    #[DataProvider(methodName: 'badLinks')]
    public function testRejectsInvalidPathsOrRadius(string $path, int $radius): void
    {
        $this->expectException(exception: InvalidArgumentException::class);
        (new PageState(parameter: 'PAGEN_1', current: 1, total: 2))->links(path: $path, radius: $radius);
    }

    /** @return iterable<array{string, int}> */
    public static function badLinks(): iterable
    {
        yield ['/', -1];
        yield ['/', PHP_INT_MAX];
        yield ['//external.example', 1];
        yield ['/\\external.example', 1];
        yield ['/?a=b', 1];
        yield ['/#fragment', 1];
        yield ["/\n", 1];
    }
}
