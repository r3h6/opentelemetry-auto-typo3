<?php

declare(strict_types=1);

namespace R3H6\Opentelemetry\Tests\Unit\Hooks;

use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class MiddlewareHookTest extends AbstractTestCase
{
    #[Test]
    public function processIsInstrumented(): void
    {
        $subject = self::createStub(MiddlewareInterface::class);
        $subject->process(
            self::createStub(ServerRequestInterface::class),
            self::createStub(RequestHandlerInterface::class)
        );

        self::assertCount(1, $this->storage);
        $span = $this->storage->offsetGet(0);
        self::assertSame(get_class($subject) . '::process', $span->getName());
        $this->assertAttributeSubset([
            'code.function' => 'process',
            'code.namespace' => get_class($subject),
        ], $span->getAttributes()->toArray());
    }
}
