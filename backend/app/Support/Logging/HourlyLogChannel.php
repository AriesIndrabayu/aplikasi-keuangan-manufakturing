<?php

namespace App\Support\Logging;

use Monolog\Logger;

class HourlyLogChannel
{
    public function __invoke(array $config): Logger
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');

        $now = now()->setTimezone($timezone);

        $filename = sprintf(
            'log_%s_%s.log',
            $now->format('dmY'),
            $now->format('H'),
        );

        $path = storage_path(
            'logs/'.$filename
        );

        $logger = new Logger(
            $config['name'] ?? 'api'
        );

        $logger->pushHandler(
            new HourlyLogHandler(
                path: $path,
                level: $config['level'] ?? 'debug',
            )
        );

        return $logger;
    }
}
