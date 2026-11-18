<?php

namespace Tests\Unit\Support;

use App\Support\Money;
use InvalidArgumentException;
use Tests\TestCase;

class MoneyTest extends TestCase
{
    public function test_normalize_integer_to_two_decimal_places(): void
    {
        $result = Money::normalize('1500000');

        $this->assertSame('1500000.00', $result);
    }

    public function test_normalize_one_decimal_place(): void
    {
        $result = Money::normalize('1500000.5');

        $this->assertSame('1500000.50', $result);
    }

    public function test_normalize_two_decimal_places(): void
    {
        $result = Money::normalize('1500000.75');

        $this->assertSame('1500000.75', $result);
    }

    public function test_normalize_integer_type(): void
    {
        $result = Money::normalize(1500000);

        $this->assertSame('1500000.00', $result);
    }

    public function test_compare_returns_positive_when_first_amount_is_greater(): void
    {
        $result = Money::compare('1500000.75', '1500000.70');

        $this->assertSame(1, $result);
    }

    public function test_compare_returns_negative_when_first_amount_is_smaller(): void
    {
        $result = Money::compare('1500000.70', '1500000.75');

        $this->assertSame(-1, $result);
    }

    public function test_compare_returns_zero_when_amounts_are_equal(): void
    {
        $result = Money::compare('1500000.75', '1500000.75');

        $this->assertSame(0, $result);
    }

    public function test_is_positive_returns_true_for_positive_amount(): void
    {
        $this->assertTrue(Money::isPositive('0.01'));
    }

    public function test_is_positive_returns_false_for_zero(): void
    {
        $this->assertFalse(Money::isPositive('0'));
    }

    public function test_normalize_rejects_negative_amount(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::normalize('-1000.00');
    }

    public function test_normalize_rejects_more_than_two_decimal_places(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::normalize('1000.123');
    }

    public function test_normalize_rejects_more_than_sixteen_integer_digits(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::normalize('12345678901234567');
    }

    public function test_normalize_rejects_float_type(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::normalize(1500000.75);
    }

    public function test_normalize_rejects_invalid_numeric_format(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::normalize('1,500,000.00');
    }

    public function test_normalize_rejects_scientific_notation(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::normalize('1.5e6');
    }
}
