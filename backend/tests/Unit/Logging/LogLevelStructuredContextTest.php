<?php

namespace Tests\Unit\Logging;

use App\Support\Logging\ApplicationLogger;
use Illuminate\Log\LogManager;
use Illuminate\Support\Facades\Log;
use Mockery;
use Mockery\MockInterface;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

class LogLevelStructuredContextTest extends TestCase
{
    private MockInterface $logger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logger = Mockery::mock(
            LoggerInterface::class
        );

        $logManager = Mockery::mock(
            LogManager::class
        );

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

    public function test_info_uses_info_level(): void
    {
        $this->logger
            ->shouldReceive('info')
            ->once()
            ->with(
                'Production process started.',
                [
                    'module' => 'production',
                    'action' => 'start',
                ],
            );

        ApplicationLogger::info(
            'Production process started.',
            [
                'module' => 'production',
                'action' => 'start',
            ],
        );
    }

    public function test_warning_uses_warning_level(): void
    {
        $this->logger
            ->shouldReceive('warning')
            ->once()
            ->with(
                'Production target is approaching limit.',
                [
                    'module' => 'production',
                    'target_id' => 1001,
                ],
            );

        ApplicationLogger::warning(
            'Production target is approaching limit.',
            [
                'module' => 'production',
                'target_id' => 1001,
            ],
        );
    }

    public function test_error_uses_error_level(): void
    {
        $this->logger
            ->shouldReceive('error')
            ->once()
            ->with(
                'Production operation failed.',
                [
                    'module' => 'production',
                    'operation' => 'create-work-order',
                ],
            );

        ApplicationLogger::error(
            'Production operation failed.',
            [
                'module' => 'production',
                'operation' => 'create-work-order',
            ],
        );
    }

    public function test_structured_context_preserves_request_id(): void
    {
        $this->logger
            ->shouldReceive('error')
            ->once()
            ->withArgs(function (
                string $message,
                array $context,
            ): bool {
                return $message === 'Production request failed.'
                    && $context['module'] === 'production'
                    && $context['request_id'] === 'REQ-20260826-001'
                    && $context['operation'] === 'save-production';
            });

        ApplicationLogger::error(
            'Production request failed.',
            [
                'module' => 'production',
                'request_id' => 'REQ-20260826-001',
                'operation' => 'save-production',
            ],
        );
    }

    public function test_context_remains_array(): void
    {
        $this->logger
            ->shouldReceive('info')
            ->once()
            ->withArgs(function (
                string $message,
                array $context,
            ): bool {
                return $message === 'Structured context test.'
                    && is_array($context)
                    && $context['module'] === 'production'
                    && $context['work_order_id'] === 1001;
            });

        ApplicationLogger::info(
            'Structured context test.',
            [
                'module' => 'production',
                'work_order_id' => 1001,
            ],
        );
    }
}
