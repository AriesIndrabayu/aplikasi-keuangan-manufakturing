<?php

declare(strict_types=1);

namespace Tests\Unit\Services\CashManagement;

use App\Exceptions\Api\BusinessException;
use App\Repositories\CashManagement\Contracts\CashBankBalanceRepositoryInterface;
use App\Services\CashManagement\CashBankBalanceService;
use Illuminate\Support\Collection;
use Mockery;
use Tests\TestCase;

class CashBankBalanceServiceTest extends TestCase
{
    public function test_get_balances_passes_valid_date_range_to_repository(): void
    {
        $expected = collect([
            (object) [
                'account_code' => 'CASH-001',
                'opening_balance' => '1000000.00',
                'closing_balance' => '1500000.00',
            ],
        ]);

        $repository = Mockery::mock(
            CashBankBalanceRepositoryInterface::class
        );

        $repository
            ->shouldReceive('getBalances')
            ->once()
            ->with('2026-11-01', '2026-11-30')
            ->andReturn($expected);

        $service = new CashBankBalanceService($repository);

        $result = $service->getBalances(
            ' 2026-11-01 ',
            ' 2026-11-30 '
        );

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertSame($expected, $result);
    }

    public function test_get_balances_rejects_invalid_date(): void
    {
        $repository = Mockery::mock(
            CashBankBalanceRepositoryInterface::class
        );

        $repository->shouldNotReceive('getBalances');

        $service = new CashBankBalanceService($repository);

        $this->expectException(BusinessException::class);

        $service->getBalances(
            '2026-02-30',
            '2026-03-31'
        );
    }

    public function test_get_balances_rejects_invalid_date_range(): void
    {
        $repository = Mockery::mock(
            CashBankBalanceRepositoryInterface::class
        );

        $repository->shouldNotReceive('getBalances');

        $service = new CashBankBalanceService($repository);

        $this->expectException(BusinessException::class);

        $service->getBalances(
            '2026-11-30',
            '2026-11-01'
        );
    }
}
