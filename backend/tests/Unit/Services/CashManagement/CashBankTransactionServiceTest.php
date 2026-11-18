<?php

declare(strict_types=1);

namespace Tests\Unit\Services\CashManagement;

use App\Exceptions\Api\BusinessException;
use App\Models\CashBankTransaction;
use App\Repositories\CashManagement\Contracts\CashBankTransactionRepositoryInterface;
use App\Services\CashManagement\CashBankTransactionService;
use App\Services\CashManagement\Contracts\DocumentSequenceServiceInterface;
use App\Services\GeneralLedger\Contracts\JournalPostingServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class CashBankTransactionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_preserves_decimal_precision(): void
    {
        // 1. Siapkan COA Kas.
        $cashCoaId = DB::table('accounts')->insertGetId([
            'code' => '1100',
            'name' => 'Kas',
            'account_type' => 'asset',
            'normal_balance' => 'debit',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Siapkan COA lawan transaksi.
        $contraCoaId = DB::table('accounts')->insertGetId([
            'code' => '5111',
            'name' => 'Beban Operasional',
            'account_type' => 'expense',
            'normal_balance' => 'debit',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 3. Siapkan rekening Kas.
        $cashAccountId = DB::table('cash_bank_accounts')
            ->insertGetId([
                'account_id' => $cashCoaId,
                'code' => 'KAS-001',
                'name' => 'Kas Utama',
                'account_category' => 'cash',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        // 4. Siapkan tahun fiskal.
        $fiscalYearId = DB::table('fiscal_years')
            ->insertGetId([
                'code' => 'FY2026',
                'name' => 'Tahun Fiskal 2026',
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        // 5. Siapkan Accounting Period terbuka.
        $periodId = DB::table('accounting_periods')
            ->insertGetId([
                'fiscal_year_id' => $fiscalYearId,
                'period_number' => 11,
                'name' => 'November 2026',
                'start_date' => '2026-11-01',
                'end_date' => '2026-11-30',
                'status' => 'open',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        // 6. Mock Repository.
        $repository = Mockery::mock(
            CashBankTransactionRepositoryInterface::class
        );

        $repository
            ->shouldReceive('create')
            ->once()
            ->with(Mockery::on(function (array $data) use ($periodId) {
                $this->assertSame('1500000.75', $data['amount']);
                $this->assertSame('cash_in', $data['transaction_type']);
                $this->assertSame($periodId, $data['accounting_period_id']);
                $this->assertSame('draft', $data['status']);

                return true;
            }))
            ->andReturnUsing(function (array $data) {
                $transaction = new CashBankTransaction;
                $transaction->forceFill($data);

                return $transaction;
            });

        // 7. Mock Document Sequence.
        $documentSequence = Mockery::mock(
            DocumentSequenceServiceInterface::class
        );

        $documentSequence
            ->shouldReceive('nextDocumentNumber')
            ->once()
            ->with('CI', '2026-11-17')
            ->andReturn('CI-2026-000001');

        // 8. Buat Service.
        $service = new CashBankTransactionService(
            $repository,
            $documentSequence,
            Mockery::mock(
                JournalPostingServiceInterface::class
            )
        );

        // 9. Jalankan create.
        $result = $service->create([
            'transaction_type' => 'cash_in',
            'transaction_date' => '2026-11-17',
            'cash_bank_account_id' => $cashAccountId,
            'contra_account_id' => $contraCoaId,
            'amount' => '1500000.75',
            'description' => 'Pengujian presisi nominal',
        ]);

        // 10. Pastikan hasil tetap presisi.
        $this->assertInstanceOf(
            CashBankTransaction::class,
            $result
        );

        $this->assertSame(
            '1500000.75',
            $result->getAttributes()['amount']
        );
    }

    public function test_update_preserves_decimal_precision(): void
    {
        // 1. Siapkan COA Kas.
        $cashCoaId = DB::table('accounts')->insertGetId([
            'code' => '1100',
            'name' => 'Kas',
            'account_type' => 'asset',
            'normal_balance' => 'debit',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Siapkan COA lawan transaksi level 4.
        $contraCoaId = DB::table('accounts')->insertGetId([
            'code' => '5111',
            'name' => 'Beban Operasional',
            'account_type' => 'expense',
            'normal_balance' => 'debit',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 3. Siapkan rekening Kas.
        $cashAccountId = DB::table('cash_bank_accounts')
            ->insertGetId([
                'account_id' => $cashCoaId,
                'code' => 'KAS-001',
                'name' => 'Kas Utama',
                'account_category' => 'cash',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        // 4. Siapkan tahun fiskal.
        $fiscalYearId = DB::table('fiscal_years')
            ->insertGetId([
                'code' => 'FY2026',
                'name' => 'Tahun Fiskal 2026',
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        // 5. Siapkan Accounting Period.
        $periodId = DB::table('accounting_periods')
            ->insertGetId([
                'fiscal_year_id' => $fiscalYearId,
                'period_number' => 11,
                'name' => 'November 2026',
                'start_date' => '2026-11-01',
                'end_date' => '2026-11-30',
                'status' => 'open',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        // 6. Siapkan transaksi draft yang akan diperbarui.
        $transaction = new CashBankTransaction;

        $transaction->forceFill([
            'id' => 99,
            'status' => 'draft',
        ]);

        // 7. Mock Repository.
        $repository = Mockery::mock(
            CashBankTransactionRepositoryInterface::class
        );

        $repository
            ->shouldReceive('findForUpdate')
            ->once()
            ->with(99)
            ->andReturn($transaction);

        $repository
            ->shouldReceive('update')
            ->once()
            ->with(
                $transaction,
                Mockery::on(function (array $data) use ($periodId) {
                    $this->assertSame('1500000.75', $data['amount']);
                    $this->assertSame($periodId, $data['accounting_period_id']);

                    return true;
                })
            )
            ->andReturnUsing(function ($model, array $data) {
                $model->forceFill($data);

                return $model;
            });

        // 8. Buat Service.
        $service = new CashBankTransactionService(
            $repository,
            Mockery::mock(DocumentSequenceServiceInterface::class),
            Mockery::mock(
                JournalPostingServiceInterface::class
            )
        );

        // 9. Jalankan update.
        $result = $service->update($transaction, [
            'transaction_type' => 'cash_in',
            'transaction_date' => '2026-11-17',
            'cash_bank_account_id' => $cashAccountId,
            'contra_account_id' => $contraCoaId,
            'amount' => '1500000.75',
            'description' => 'Update pengujian presisi nominal',
        ]);

        // 10. Pastikan nominal tetap presisi.
        $this->assertSame(
            '1500000.75',
            $result->getAttributes()['amount']
        );
    }

    public function test_create_rejects_zero_amount(): void
    {
        $service = new CashBankTransactionService(
            Mockery::mock(
                CashBankTransactionRepositoryInterface::class
            ),
            Mockery::mock(
                DocumentSequenceServiceInterface::class
            ),
            Mockery::mock(
                JournalPostingServiceInterface::class
            )
        );

        $this->expectException(
            BusinessException::class
        );

        $service->create([
            'transaction_type' => 'cash_in',
            'transaction_date' => '2026-11-17',
            'cash_bank_account_id' => 1,
            'contra_account_id' => 2,
            'amount' => '0',
            'description' => 'Pengujian nominal nol',
        ]);
    }

    public function test_create_rejects_amount_with_more_than_two_decimal_places(): void
    {
        $service = new CashBankTransactionService(
            Mockery::mock(
                CashBankTransactionRepositoryInterface::class
            ),
            Mockery::mock(
                DocumentSequenceServiceInterface::class
            ),
            Mockery::mock(
                JournalPostingServiceInterface::class
            )
        );

        $this->expectException(
            BusinessException::class
        );

        $service->create([
            'transaction_type' => 'cash_in',
            'transaction_date' => '2026-11-17',
            'cash_bank_account_id' => 1,
            'contra_account_id' => 2,
            'amount' => '1500000.755',
            'description' => 'Pengujian desimal tidak valid',
        ]);
    }

    public function test_create_rejects_negative_amount(): void
    {
        $service = new CashBankTransactionService(
            Mockery::mock(
                CashBankTransactionRepositoryInterface::class
            ),
            Mockery::mock(
                DocumentSequenceServiceInterface::class
            ),
            Mockery::mock(
                JournalPostingServiceInterface::class
            )
        );

        $this->expectException(
            BusinessException::class
        );

        $service->create([
            'transaction_type' => 'cash_in',
            'transaction_date' => '2026-11-17',
            'cash_bank_account_id' => 1,
            'contra_account_id' => 2,
            'amount' => '-100',
            'description' => 'Pengujian nominal negatif',
        ]);
    }
}
