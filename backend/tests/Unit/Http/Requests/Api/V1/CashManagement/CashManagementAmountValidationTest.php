<?php

namespace Tests\Unit\Http\Requests\Api\V1\CashManagement;

use App\Http\Requests\Api\V1\CashManagement\StoreCashBankTransferRequest;
use App\Http\Requests\Api\V1\CashManagement\UpdateCashBankTransactionRequest;
use App\Http\Requests\Api\V1\CashManagement\UpdateCashBankTransferRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CashManagementAmountValidationTest extends TestCase
{
    private function validateAmount(
        string $requestClass,
        mixed $amount
    ): bool {
        $request = new $requestClass;

        $rules = $request->rules();

        $validator = Validator::make(
            ['amount' => $amount],
            ['amount' => $rules['amount']]
        );

        return ! $validator->fails();
    }

    public function test_all_cash_management_requests_validate_amount_consistently(): void
    {
        $requestClasses = [
            UpdateCashBankTransactionRequest::class,
            StoreCashBankTransferRequest::class,
            UpdateCashBankTransferRequest::class,
        ];

        $testCases = [
            'valid integer' => ['1500000', true],
            'valid decimal' => ['1500000.75', true],
            'valid one decimal' => ['1500000.5', true],
            'zero' => ['0', false],
            'zero decimal' => ['0.00', false],
            'negative amount' => ['-1000', false],
            'more than two decimal places' => ['1000.123', false],
            'comma separator' => ['1,500,000', false],
            'more than sixteen integer digits' => [
                '12345678901234567',
                false,
            ],
            'float amount' => [1500000.75, false],
            'scientific notation' => ['1.5e6', false],
        ];

        foreach ($requestClasses as $requestClass) {
            foreach ($testCases as $scenario => [$amount, $expected]) {
                $actual = $this->validateAmount(
                    $requestClass,
                    $amount
                );

                $this->assertSame(
                    $expected,
                    $actual,
                    $requestClass.' - '.$scenario
                );
            }
        }
    }
}
