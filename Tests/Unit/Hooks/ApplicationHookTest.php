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
}
