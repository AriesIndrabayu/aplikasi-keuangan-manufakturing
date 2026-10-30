<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

class CleanupApiLogs extends Command
{
    protected $signature = 'logs:cleanup-api';

    protected $description = 'Remove API log files older than 30 days';

    public function handle(): int
    {
        $directory = storage_path('logs');

        if (! File::isDirectory($directory)) {
            $this->info('Log directory does not exist.');

            return self::SUCCESS;
        }

        $cutoff = Carbon::now()
            ->subDays(30)
            ->startOfHour();

        $deleted = 0;

        foreach (File::files($directory) as $file) {
            $filename = $file->getFilename();

            if (! preg_match(
                '/^log_(\d{2})(\d{2})(\d{4})_(\d{2})\.log$/',
                $filename,
                $matches
            )) {
                continue;
            }

            $logTime = Carbon::create(
                year: (int) $matches[3],
                month: (int) $matches[2],
                day: (int) $matches[1],
                hour: (int) $matches[4],
                timezone: config('app.timezone', 'Asia/Jakarta'),
            );

            if ($logTime->lt($cutoff)) {
                File::delete($file->getPathname());

                $deleted++;
            }
        }

        $this->info(
            "Deleted {$deleted} API log file(s)."
        );

        return self::SUCCESS;
    }
}
