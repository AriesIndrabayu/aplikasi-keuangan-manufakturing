<?php

namespace Tests\Unit\Logging;

use App\Support\Logging\ApplicationLogger;
use Illuminate\Log\LogManager;
use Illuminate\Support\Facades\Log;
use Mockery;
use Mockery\MockInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Tests\TestCase;

class ApplicationLoggerTest extends TestCase
{
    private MockInterface $logger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logger = Mockery::mock(LoggerInterface::class);

        $logManager = Mockery::mock(LogManager::class);

        $logManager
            ->shouldReceive('channel')
            ->with('api')
            ->andReturn($this->logger);

        Log::swap($logManager);
    }

    protected function tearDown(): void
    {
        // Log::clearResolvedInstances();

        parent::tearDown();
    }

    public function test_info_logs_to_api_channel(): void
    {
        $this->logger
            ->shouldReceive('info')
            ->once()
            ->with(
                'Production process started.',
                [
                    'work_order_id' => 1001,
                ],
            );

        ApplicationLogger::info(
            'Production process started.',
            [
                'work_order_id' => 1001,
            ],
        );
    }

    public function test_warning_logs_to_api_channel(): void
    {
        $this->logger
            ->shouldReceive('warning')
            ->once()
            ->with(
                'Production target is approaching limit.',
                [
                    'target_id' => 10,
                ],
            );

        ApplicationLogger::warning(
            'Production target is approaching limit.',
            [
                'target_id' => 10,
            ],
        );
    }

    public function test_error_logs_to_api_channel(): void
    {
        $this->logger
            ->shouldReceive('error')
            ->once()
            ->with(
                'Production process failed.',
                [
                    'work_order_id' => 1001,
                ],
            );

        ApplicationLogger::error(
            'Production process failed.',
            [
                'work_order_id' => 1001,
            ],
        );
    }

    public function test_exception_logs_exception_context(): void
    {
        $exception = new RuntimeException(
            'Production service failed.'
        );

        $this->logger
            ->shouldReceive('error')
            ->once()
            ->withArgs(function (
                string $message,
                array $context,
            ) use ($exception): bool {
                return $message === $exception->getMessage()
                    && $context['exception'] === RuntimeException::class
                    && isset($context['trace'])
                    && $context['work_order_id'] === 1001;
            });

        ApplicationLogger::exception(
            $exception,
            [
                'work_order_id' => 1001,
            ],
        );
    }
}
