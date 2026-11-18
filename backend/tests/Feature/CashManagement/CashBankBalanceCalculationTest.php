<?php

declare(strict_types=1);

namespace Tests\Feature\CashManagement;

use App\Repositories\CashManagement\CashBankBalanceRepository;
use App\Services\CashManagement\CashBankBalanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CashBankBalanceCalculationTest extends TestCase
{
    use RefreshDatabase;

    private int $coaId;

    private int $cashBankAccountId;

    private int $periodId;

    private int $journalNumber = 1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createMasterData();
    }

    private function createMasterData(): void
    {
        $this->coaId = (int) DB::table('accounts')->insertGetId([
            'code' => '1111',
            'name' => 'Kas Operasional',
            'account_type' => 'asset',
            'normal_balance' => 'debit',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->cashBankAccountId = (int) DB::table(
            'cash_bank_accounts'
        )->insertGetId([
            'account_id' => $this->coaId,
            'code' => 'CASH-001',
            'name' => 'Kas Operasional',
            'account_category' => 'cash',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $fiscalYearId = (int) DB::table('fiscal_years')
            ->insertGetId([
                'code' => 'FY2026',
                'name' => 'Tahun Fiskal 2026',
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        $this->periodId = (int) DB::table('accounting_periods')
            ->insertGetId([
                'fiscal_year_id' => $fiscalYearId,
                'period_number' => 1,
                'name' => 'Tahun 2026',
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'status' => 'open',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
    }

    private function createJournal(
        string $date,
        string $status,
        string $debit,
        string $credit,
        ?int $reversalOfId = null
    ): int {
        $id = (int) DB::table('journal_entries')->insertGetId([
            'journal_number' => sprintf(
                'TEST-JE-%04d',
                $this->journalNumber++
            ),
            'journal_date' => $date,
            'accounting_period_id' => $this->periodId,
            'source_type' => 'manual_test',
            'source_id' => $this->journalNumber,
            'description' => 'Pengujian saldo kas bank',
            'status' => $status,
            'reversal_of_id' => $reversalOfId,
            'posted_at' => $status === 'draft' ? null : now(),
            'posted_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('journal_lines')->insert([
            'journal_entry_id' => $id,
            'account_id' => $this->coaId,
            'description' => 'Detail pengujian saldo',
            'debit' => $debit,
            'credit' => $credit,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    public function test_it_calculates_opening_period_and_closing_balance(): void
    {
        // 1. Jurnal sebelum periode:
        //    Debit 1.000.000 - Kredit 100.000.
        $this->createJournal(
            '2026-10-10',
            'posted',
            '1000000.00',
            '100000.00'
        );

        // 2. Jurnal asal yang kemudian dibalik.
        //    Tetap dihitung sebagai jurnal reversed.
        $originalReversedId = $this->createJournal(
            '2026-10-20',
            'reversed',
            '300000.00',
            '0.00'
        );

        // 3. Mutasi debit selama periode.
        $this->createJournal(
            '2026-11-05',
            'posted',
            '500000.00',
            '0.00'
        );

        // 4. Mutasi kredit selama periode.
        $this->createJournal(
            '2026-11-10',
            'posted',
            '0.00',
            '200000.00'
        );

        // 5. Jurnal reversal yang membatalkan jurnal asal.
        $this->createJournal(
            '2026-11-20',
            'posted',
            '0.00',
            '300000.00',
            $originalReversedId
        );

        // 6. Jurnal draft tidak boleh dihitung.
        $this->createJournal(
            '2026-11-15',
            'draft',
            '900000.00',
            '0.00'
        );

        // 7. Jurnal di luar periode tidak boleh dihitung.
        $this->createJournal(
            '2026-12-01',
            'posted',
            '1000000.00',
            '0.00'
        );

        $repository = new CashBankBalanceRepository;

        $service = new CashBankBalanceService($repository);

        $balances = $service->getBalances(
            '2026-11-01',
            '2026-11-30'
        );

        $this->assertCount(1, $balances);

        $balance = $balances->first();

        $this->assertSame(
            'CASH-001',
            $balance->account_code
        );

        $this->assertEqualsWithDelta(
            1200000.00,
            (float) $balance->opening_balance,
            0.001
        );

        $this->assertEqualsWithDelta(
            500000.00,
            (float) $balance->period_debit,
            0.001
        );

        $this->assertEqualsWithDelta(
            500000.00,
            (float) $balance->period_credit,
            0.001
        );

        $this->assertEqualsWithDelta(
            0.00,
            (float) $balance->net_movement,
            0.001
        );

        $this->assertEqualsWithDelta(
            1200000.00,
            (float) $balance->closing_balance,
            0.001
        );
    }
}
