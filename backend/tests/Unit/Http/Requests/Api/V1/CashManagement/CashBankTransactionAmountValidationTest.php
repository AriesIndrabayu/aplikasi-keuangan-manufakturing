<?php

namespace Tests\Unit\Http\Requests\Api\V1\CashManagement;

use App\Http\Requests\Api\V1\CashManagement\StoreCashBankTransactionRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CashBankTransactionAmountValidationTest extends TestCase
{
    private function validateAmount(mixed $amount): bool
    {
        $request = new StoreCashBankTransactionRequest;

        $rules = $request->rules();

        $validator = Validator::make(
            ['amount' => $amount],
            ['amount' => $rules['amount']]
        );

        return ! $validator->fails();
    }

    public function test_valid_integer_amount_is_accepted(): void
    {
        $this->assertTrue(
            $this->validateAmount('1500000')
        );
    }

    public function test_valid_decimal_amount_is_accepted(): void
    {
        $this->assertTrue(
            $this->validateAmount('1500000.75')
        );
    }

    public function test_valid_one_decimal_amount_is_accepted(): void
    {
        $this->assertTrue(
            $this->validateAmount('1500000.5')
        );
    }

    public function test_zero_amount_is_rejected(): void
    {
        $this->assertFalse(
            $this->validateAmount('0')
        );
    }

    public function test_zero_decimal_amount_is_rejected(): void
    {
        $this->assertFalse(
            $this->validateAmount('0.00')
        );
    }

    public function test_negative_amount_is_rejected(): void
    {
        $this->assertFalse(
            $this->validateAmount('-1000')
        );
    }

    public function test_more_than_two_decimal_places_is_rejected(): void
    {
        $this->assertFalse(
            $this->validateAmount('1000.123')
        );
    }

    public function test_amount_with_comma_separator_is_rejected(): void
    {
        $this->assertFalse(
            $this->validateAmount('1,500,000')
        );
    }

    public function test_amount_with_more_than_sixteen_integer_digits_is_rejected(): void
    {
        $this->assertFalse(
            $this->validateAmount('12345678901234567')
        );
    }

    public function test_float_amount_is_rejected(): void
    {
        $this->assertFalse(
            $this->validateAmount(1500000.75)
        );
    }

    public function test_scientific_notation_is_rejected(): void
    {
        $this->assertFalse(
            $this->validateAmount('1.5e6')
        );
    }
}
