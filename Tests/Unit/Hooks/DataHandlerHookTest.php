<?php

declare(strict_types=1);

namespace R3H6\Opentelemetry\Tests\Unit\Hooks;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\DataHandling\DataHandler;

class DataHandlerHookTest extends AbstractTestCase
{
    /**
     * @return \Generator<string, array{string}>
     */
    public static function instrumentedMethods(): \Generator
    {
        yield 'datamap' => ['process_datamap'];
        yield 'cmdmap' => ['process_cmdmap'];
    }

    #[Test]
    #[DataProvider('instrumentedMethods')]
    public function methodIsInstrumented(string $method): void
    {
        $subject = self::createStub(DataHandler::class);
        $subject->$method();

        self::assertCount(1, $this->storage);
        $span = $this->storage->offsetGet(0);
        self::assertSame(get_class($subject) . '::' . $method, $span->getName());
        $this->assertAttributeSubset([
            'code.function' => $method,
            'code.namespace' => get_class($subject),
        ], $span->getAttributes()->toArray());
    }
}
