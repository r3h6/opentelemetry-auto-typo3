<?php

declare(strict_types=1);

namespace R3H6\Opentelemetry\Tests\Unit\Hooks;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

class ContentObjectHookTest extends AbstractTestCase
{
    #[Test]
    public function cObjGetSingleIsInstrumented(): void
    {
        $expected = [
            'cObj.type' => 'TEXT',
            'cObj.key' => '__',
            'cObj.content' => 'content',
        ];
        $subject = self::createStub(ContentObjectRenderer::class);
        $subject->method('cObjGetSingle')->willReturn('content');
        $subject->cObjGetSingle('TEXT', ['value' => 'content']);
        $span = $this->storage->offsetGet(0);
        self::assertSame(get_class($subject) . '::cObjGetSingle', $span->getName());
        $this->assertAttributeSubset($expected, $span->getAttributes()->toArray());
    }

    #[Test]
    public function typoScriptKeyIsRecorded(): void
    {
        $subject = self::createStub(ContentObjectRenderer::class);
        $subject->cObjGetSingle('TEXT', [], 'lib.example');
        $span = $this->storage->offsetGet(0);
        $this->assertAttributeSubset(['cObj.key' => 'lib.example'], $span->getAttributes()->toArray());
    }
}
