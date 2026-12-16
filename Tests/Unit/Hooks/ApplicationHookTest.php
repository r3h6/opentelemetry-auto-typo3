<?php

declare(strict_types=1);

namespace R3H6\Opentelemetry\Tests\Unit\Hooks;

use OpenTelemetry\API\Trace\StatusCode;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Core\ApplicationInterface;

class ApplicationHookTest extends AbstractTestCase
{
    #[Test]
    public function runIsInstrumented(): void
    {
        $subject = self::createStub(ApplicationInterface::class);
        $subject->run();

        self::assertCount(1, $this->storage);
        $span = $this->storage->offsetGet(0);
        self::assertSame(get_class($subject) . '::run', $span->getName());
        self::assertSame(StatusCode::STATUS_UNSET, $span->getStatus()->getCode());
        $this->assertAttributeSubset([
            'code.function' => 'run',
            'code.namespace' => get_class($subject),
        ], $span->getAttributes()->toArray());
    }

    #[Test]
    public function exceptionIsRecordedAndRethrown(): void
    {
        $exception = new \RuntimeException('Application failed', 1765843200);
        $subject = self::createStub(ApplicationInterface::class);
        $subject->method('run')->willThrowException($exception);

        $caught = null;
        try {
            $subject->run();
        } catch (\RuntimeException $caught) {
        }

        self::assertSame($exception, $caught);
        self::assertCount(1, $this->storage);
        $span = $this->storage->offsetGet(0);
        self::assertSame(StatusCode::STATUS_ERROR, $span->getStatus()->getCode());
        self::assertSame('Application failed', $span->getStatus()->getDescription());
        self::assertCount(1, $span->getEvents());
        $event = $span->getEvents()[0];
        self::assertSame('exception', $event->getName());
        $this->assertAttributeSubset([
            'exception.type' => \RuntimeException::class,
            'exception.message' => 'Application failed',
        ], $event->getAttributes()->toArray());
    }
}
