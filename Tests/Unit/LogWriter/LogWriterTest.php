<?php

declare(strict_types=1);

namespace R3H6\Opentelemetry\Tests\Unit\LogWriter;

use OpenTelemetry\API\Logs\LoggerInterface;
use OpenTelemetry\API\Logs\LoggerProviderInterface;
use PHPUnit\Framework\Attributes\Test;
use Psr\Log\LogLevel;
use R3H6\Opentelemetry\Log\Writer\OtelWriter;
use TYPO3\CMS\Core\Log\LogRecord;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class LogWriterTest extends AbstractTestCase
{
    #[Test]
    public function writeLog_with_associative_array_as_data(): void
    {
        $writer = new OtelWriter();

        $level = LogLevel::INFO;
        $message = 'This is the solution to everything';
        $data = ['solutionCode' => 42];
        $record = new LogRecord('system.core', $level, $message, $data);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('emit');
        $provider = $this->createStub(LoggerProviderInterface::class);
        $provider->method('getLogger')->willReturn($logger);

        GeneralUtility::addInstance(LoggerProviderInterface::class, $provider);

        self::assertSame($writer, $writer->writeLog($record));
    }

    #[Test]
    public function writeLog_with_indexed_array_as_data(): void
    {
        $writer = new OtelWriter();

        $level = LogLevel::INFO;
        $message = 'This is the solution to everything';
        $data = [42];
        $record = new LogRecord('system.core', $level, $message, $data);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('emit');
        $provider = $this->createStub(LoggerProviderInterface::class);
        $provider->method('getLogger')->willReturn($logger);

        GeneralUtility::addInstance(LoggerProviderInterface::class, $provider);

        // failed with
        // TypeError: OpenTelemetry\API\Logs\LogRecord::setAttribute():
        // Argument #1 ($name) must be of type string, int given, called in /src/Classes/Log/Writer/OtelWriter.php on line 32
        // before casting $key to string in OtelWriter.php private function convertRecord
        self::assertSame($writer, $writer->writeLog($record));
    }
}
