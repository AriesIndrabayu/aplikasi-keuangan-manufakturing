<?php

namespace Tests\Unit\Logging;

use App\Support\Logging\ApplicationLogger;
use Illuminate\Log\LogManager;
use Illuminate\Support\Facades\Log;
use Mockery;
use Mockery\MockInterface;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

class OperationalErrorLoggingTest extends TestCase
{
    private MockInterface $logger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logger = Mockery::mock(
            LoggerInterface::class
        );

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

    public function test_operational_error_is_logged_with_context(): void
    {
        $this->logger
            ->shouldReceive('error')
            ->once()
            ->with(
                'Production service unavailable.',
                [
                    'service' => 'production-engine',
                    'operation' => 'create-work-order',
                    'work_order_id' => 1001,
                ],
            );

        ApplicationLogger::errorWithContext(
            'Production service unavailable.',
            [
                'service' => 'production-engine',
                'operation' => 'create-work-order',
                'work_order_id' => 1001,
            ],
        );
    }

    public function test_operational_error_does_not_change_standard_error_level(): void
    {
        $this->logger
            ->shouldReceive('error')
            ->once()
            ->with(
                'Production database operation failed.',
                [
                    'operation' => 'insert-production',
                ],
            );

        ApplicationLogger::errorWithContext(
            'Production database operation failed.',
            [
                'operation' => 'insert-production',
            ],
        );
    }
}
