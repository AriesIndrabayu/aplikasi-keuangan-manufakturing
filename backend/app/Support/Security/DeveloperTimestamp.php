<?php

namespace App\Support\Security;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

final class DeveloperTimestamp
{
    /**
     * Validate a developer request timestamp.
     *
     * Accepted format:
     * ISO-8601 / any timestamp format supported by Carbon.
     *
     * @throws InvalidArgumentException
     */
    public static function validate(
        string $timestamp,
        ?CarbonImmutable $now = null
    ): CarbonImmutable {
        $timestamp = trim($timestamp);

        if ($timestamp === '') {
            throw new InvalidArgumentException(
                'Developer request timestamp is required.'
            );
        }

        try {
            if (ctype_digit($timestamp)) {
                $requestTime = CarbonImmutable::createFromTimestamp(
                    (int) $timestamp
                );
            } else {
                $requestTime = CarbonImmutable::parse($timestamp);
            }
        } catch (\Throwable) {
            throw new InvalidArgumentException(
                'Developer request timestamp is invalid.'
            );
        }

        $currentTime = $now ?? CarbonImmutable::now();

        $ttl = DeveloperCredential::signatureTtl();
        $clockSkew = DeveloperCredential::clockSkew();

        $oldestAllowed = $currentTime->subSeconds($ttl);
        $newestAllowed = $currentTime->addSeconds($clockSkew);

        if ($requestTime->lt($oldestAllowed)) {
            throw new InvalidArgumentException(
                'Developer request timestamp has expired.'
            );
        }

        if ($requestTime->gt($newestAllowed)) {
            throw new InvalidArgumentException(
                'Developer request timestamp is from the future.'
            );
        }

        return $requestTime;
    }
}
