<?php

declare(strict_types=1);

namespace R3H6\Opentelemetry\Tests\Unit\Hooks;

use OpenTelemetry\API\Instrumentation\Configurator;
use OpenTelemetry\Context\ScopeInterface;
use OpenTelemetry\SDK\Trace\ImmutableSpan;
use OpenTelemetry\SDK\Trace\SpanExporter\InMemoryExporter;
use OpenTelemetry\SDK\Trace\SpanProcessor\SimpleSpanProcessor;
use OpenTelemetry\SDK\Trace\TracerProvider;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

abstract class AbstractTestCase extends UnitTestCase
{
    protected ScopeInterface $scope;
    /** @var \ArrayObject<int, ImmutableSpan> */
    protected \ArrayObject $storage;

    public function setUp(): void
    {
        $this->storage = new \ArrayObject();
        $tracerProvider = new TracerProvider(
            new SimpleSpanProcessor(
                new InMemoryExporter($this->storage)
            )
        );

        $this->scope = Configurator::create()
            ->withTracerProvider($tracerProvider)
            ->activate();
    }

    public function tearDown(): void
    {
        $this->scope->detach();
    }

    final protected function getRecordedSpan(): ImmutableSpan
    {
        self::assertCount(1, $this->storage);
        return $this->storage->offsetGet(0) ?? self::fail('No span was recorded');
    }

    /**
     * @param array<string, mixed> $expected
     * @param array<string, mixed> $actual
     */
    final protected function assertAttributeSubset(array $expected, array $actual): void
    {
        foreach ($expected as $key => $value) {
            self::assertArrayHasKey($key, $actual);
            self::assertSame($value, $actual[$key]);
        }
    }
}
