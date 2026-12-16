<?php

declare(strict_types=1);

namespace R3H6\Opentelemetry\Tests\Unit\Hooks;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;

class CacheHookTest extends AbstractTestCase
{
    /**
     * @return \Generator<string, array{string, list<mixed>, array<string, string>}>
     */
    public static function instrumentedMethods(): \Generator
    {
        yield 'set' => ['set', ['test-id', 'test-value', ['tag1', 'tag2'], 3600], ['cache.key' => 'test-id']];
        yield 'get' => ['get', ['test-id'], ['cache.key' => 'test-id']];
        yield 'has' => ['has', ['test-id'], ['cache.key' => 'test-id']];
        yield 'remove' => ['remove', ['test-id'], ['cache.key' => 'test-id']];
        yield 'flush' => ['flush', [], []];
        yield 'flushByTag' => ['flushByTag', ['tag1'], ['cache.tags' => 'tag1']];
        yield 'flushByTags' => ['flushByTags', [['tag1', 'tag2']], ['cache.tags' => 'tag1,tag2']];
        yield 'collectGarbage' => ['collectGarbage', [], []];
    }

    /**
     * @param list<mixed> $arguments
     * @param array<string, string> $expected
     */
    #[Test]
    #[DataProvider('instrumentedMethods')]
    public function methodIsInstrumented(string $method, array $arguments, array $expected): void
    {
        $subject = self::createStub(FrontendInterface::class);
        $subject->method('getIdentifier')->willReturn('test-cache');
        $subject->$method(...$arguments);

        self::assertCount(1, $this->storage);
        $span = $this->storage->offsetGet(0);
        self::assertSame('cache::' . $method, $span->getName());
        $this->assertAttributeSubset([
            'cache.identifier' => 'test-cache',
            'cache.operation' => $method,
            ...$expected,
        ], $span->getAttributes()->toArray());
    }
}
