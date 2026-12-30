<?php

declare(strict_types=1);

namespace SP\Tests\Services\Account;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use SP\Services\Account\AccountSearchService;

/**
 * Tests for the search text and the filters that the account search finds in the text of the user.
 */
#[Group('unit')]
class AccountSearchQueryTest extends TestCase
{
    /**
     * @return array<string, array{string, ?string, bool}>
     */
    public static function queryProvider(): array
    {
        return [
            'url' => ['https://example.com/path', 'https://example.com/path', false],
            'url with port' => ['http://10.0.0.5:8080', 'http://10.0.0.5:8080', false],
            'host' => ['example.com', 'example.com', false],
            'unknown word with colon' => ['note: server', 'note: server', false],
            'text and url' => ['server01 https://x.de', 'server01 https://x.de', false],
            'filter only' => ['is:expired', null, true],
            'text before filter' => ['https://x.de is:expired', 'https://x.de', true],
            'filter in a word' => ['this:expired', 'this:expired', false],
            'wildcards removed' => ['50%*', '50', false],
            'empty' => ['', null, false],
        ];
    }

    #[DataProvider('queryProvider')]
    public function testAnalyzeQueryFilters(string $query, ?string $search, bool $hasFilters): void
    {
        // The constructor needs the container. This function does not use it for these filters.
        $service = (new ReflectionClass(AccountSearchService::class))->newInstanceWithoutConstructor();

        $condition = $service->analyzeQueryFilters($query);

        $this->assertSame($search, $service->getCleanString());
        $this->assertSame($hasFilters, $condition->hasFilters());
    }
}
