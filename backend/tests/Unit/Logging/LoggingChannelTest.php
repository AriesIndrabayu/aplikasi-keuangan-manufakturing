<?php

namespace Tests\Unit\Logging;

use App\Support\Logging\HourlyLogChannel;
use Tests\TestCase;

class LoggingChannelTest extends TestCase
{
    public function test_api_log_channel_is_configured_as_custom_channel(): void
    {
        $channel = config('logging.channels.api');

        $this->assertIsArray($channel);

        $this->assertSame(
            'custom',
            $channel['driver']
        );

        $this->assertSame(
            HourlyLogChannel::class,
            $channel['via']
        );

        $this->assertSame(
            'api',
            $channel['name']
        );
    }

    public function test_api_log_channel_has_debug_level_by_default(): void
    {
        $channel = config('logging.channels.api');

        $this->assertSame(
            env('LOG_LEVEL', 'debug'),
            $channel['level']
        );
    }

    public function test_api_log_channel_can_be_resolved(): void
    {
        $logger = app('log')->channel('api');

        $this->assertNotNull($logger);
    }
}
