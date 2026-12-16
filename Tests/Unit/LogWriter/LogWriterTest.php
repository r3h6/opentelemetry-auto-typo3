<?php

declare(strict_types=1);

namespace R3H6\Opentelemetry\Tests\Unit\LogWriter;

use OpenTelemetry\API\Logs\LoggerInterface;
use OpenTelemetry\API\Logs\LoggerProviderInterface;
use OpenTelemetry\API\Logs\Severity;
use OpenTelemetry\SDK\Logs\Exporter\InMemoryExporter;
use OpenTelemetry\SDK\Logs\LoggerProvider;
use OpenTelemetry\SDK\Logs\Processor\SimpleLogRecordProcessor;
use OpenTelemetry\SDK\Logs\ReadableLogRecord;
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

    #[Test]
    public function writeLogEmitsConvertedRecord(): void
    {
        /** @var \ArrayObject<int, ReadableLogRecord> $storage */
        $storage = new \ArrayObject();
        $provider = LoggerProvider::builder()
            ->addLogRecordProcessor(new SimpleLogRecordProcessor(new InMemoryExporter($storage)))
            ->build();
        GeneralUtility::addInstance(LoggerProviderInterface::class, $provider);

        $record = new LogRecord('system.core', LogLevel::WARNING, 'Something happened', ['solutionCode' => 42]);
        $record->setCreated(1700000000.5);
        (new OtelWriter())->writeLog($record);

        self::assertCount(1, $storage);
        $emitted = $storage->offsetGet(0) ?? self::fail('No log record was emitted');
        self::assertSame('system.core', $emitted->getInstrumentationScope()->getName());
        self::assertSame(Severity::WARN->value, $emitted->getSeverityNumber());
        self::assertSame(LogLevel::WARNING, $emitted->getSeverityText());
        self::assertSame('Something happened', $emitted->getBody());
        self::assertSame(1700000000500000000, $emitted->getTimestamp());
        self::assertSame(['solutionCode' => 42], $emitted->getAttributes()->toArray());
    }
}
