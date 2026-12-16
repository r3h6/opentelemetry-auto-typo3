<?php

declare(strict_types=1);

namespace R3H6\Opentelemetry\Tests\Unit\Hooks;

use PHPUnit\Framework\Attributes\Test;
use R3H6\Opentelemetry\Hooks\LogHook;
use R3H6\Opentelemetry\Log\Writer\OtelWriter;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class LogHookTest extends UnitTestCase
{
    private mixed $originalConfVars;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalConfVars = $GLOBALS['TYPO3_CONF_VARS'] ?? null;
    }

    protected function tearDown(): void
    {
        if ($this->originalConfVars === null) {
            unset($GLOBALS['TYPO3_CONF_VARS']);
        } else {
            $GLOBALS['TYPO3_CONF_VARS'] = $this->originalConfVars;
        }
        parent::tearDown();
    }

    #[Test]
    public function autoAddsWriterToEveryConfiguredLevel(): void
    {
        $this->instrumentWithLogLevel('auto', [
            'writerConfiguration' => [
                'warning' => ['ExistingWriter' => ['option' => 'value']],
                'error' => [],
            ],
            'Vendor' => [
                'Package' => [
                    'writerConfiguration' => ['debug' => ['NestedWriter' => []]],
                ],
            ],
        ]);

        self::assertSame([
            'writerConfiguration' => [
                'warning' => ['ExistingWriter' => ['option' => 'value'], OtelWriter::class => []],
                'error' => [OtelWriter::class => []],
            ],
            'Vendor' => [
                'Package' => [
                    'writerConfiguration' => ['debug' => ['NestedWriter' => [], OtelWriter::class => []]],
                ],
            ],
        ], $GLOBALS['TYPO3_CONF_VARS']['LOG']);
    }

    #[Test]
    public function autoKeepsExistingOtelWriterConfiguration(): void
    {
        $configuration = [
            'writerConfiguration' => ['warning' => [OtelWriter::class => ['option' => 'value']]],
        ];

        $this->instrumentWithLogLevel('auto', $configuration);

        self::assertSame($configuration, $GLOBALS['TYPO3_CONF_VARS']['LOG']);
    }

    #[Test]
    public function fixedLevelAddsWriterToThatLevelOnly(): void
    {
        $this->instrumentWithLogLevel('error', [
            'writerConfiguration' => ['warning' => ['ExistingWriter' => []]],
        ]);

        self::assertSame([
            'writerConfiguration' => [
                'warning' => ['ExistingWriter' => []],
                'error' => [OtelWriter::class => []],
            ],
        ], $GLOBALS['TYPO3_CONF_VARS']['LOG']);
    }

    /**
     * @param array<string, mixed> $logConfiguration
     */
    private function instrumentWithLogLevel(string $logLevel, array $logConfiguration): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['LOG'] = $logConfiguration;
        $extensionConfiguration = self::createStub(ExtensionConfiguration::class);
        $extensionConfiguration->method('get')->willReturn($logLevel);
        GeneralUtility::addInstance(ExtensionConfiguration::class, $extensionConfiguration);

        LogHook::instrument();
    }
}
