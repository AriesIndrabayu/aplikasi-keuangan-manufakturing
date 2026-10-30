<?php

namespace Tests\Unit\Security;

use App\Support\Security\DeveloperTimestamp;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use Tests\TestCase;

class DeveloperTimestampTest extends TestCase
{
    private CarbonImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'developer.signature_ttl' => 300,
            'developer.clock_skew' => 30,
        ]);

        $this->now = CarbonImmutable::parse(
            '2026-08-28T23:30:00+07:00'
        );
    }

    public function test_accepts_current_timestamp(): void
    {
        $timestamp = '2026-08-28T23:30:00+07:00';

        $result = DeveloperTimestamp::validate(
            $timestamp,
            $this->now
        );

        $this->assertSame(
            $timestamp,
            $result->toIso8601String()
        );
    }

    public function test_accepts_timestamp_within_ttl(): void
    {
        $timestamp = '2026-08-28T23:25:00+07:00';

        $result = DeveloperTimestamp::validate(
            $timestamp,
            $this->now
        );

        $this->assertSame(
            $timestamp,
            $result->toIso8601String()
        );
    }

    public function test_rejects_expired_timestamp(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->expectExceptionMessage(
            'Developer request timestamp has expired.'
        );

        DeveloperTimestamp::validate(
            '2026-08-28T23:24:59+07:00',
            $this->now
        );
    }

    public function test_accepts_future_timestamp_within_clock_skew(): void
    {
        $timestamp = '2026-08-28T23:30:30+07:00';

        $result = DeveloperTimestamp::validate(
            $timestamp,
            $this->now
        );

        $this->assertSame(
            $timestamp,
            $result->toIso8601String()
        );
    }

    public function test_rejects_future_timestamp_beyond_clock_skew(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->expectExceptionMessage(
            'Developer request timestamp is from the future.'
        );

        DeveloperTimestamp::validate(
            '2026-08-28T23:30:31+07:00',
            $this->now
        );
    }

    public function test_rejects_empty_timestamp(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->expectExceptionMessage(
            'Developer request timestamp is required.'
        );

        DeveloperTimestamp::validate('', $this->now);
    }

    public function test_rejects_invalid_timestamp(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->expectExceptionMessage(
            'Developer request timestamp is invalid.'
        );

        DeveloperTimestamp::validate(
            'not-a-timestamp',
            $this->now
        );
    }
}
