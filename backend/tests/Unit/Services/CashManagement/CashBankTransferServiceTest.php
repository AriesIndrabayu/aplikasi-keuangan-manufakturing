<?php

declare(strict_types=1);

namespace Tests\Unit\Services\CashManagement;

use App\Exceptions\Api\BusinessException;
use App\Models\CashBankAccount;
use App\Models\CashBankTransfer;
use App\Models\JournalEntry;
use App\Repositories\CashManagement\Contracts\CashBankTransferRepositoryInterface;
use App\Services\CashManagement\CashBankTransferService;
use App\Services\CashManagement\Contracts\DocumentSequenceServiceInterface;
use App\Services\GeneralLedger\Contracts\JournalPostingServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class CashBankTransferServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * =========================================================
     * FIXTURE
     * =========================================================
     */
    private function createCoa(string $code, string $name): int
    {
        return (int) DB::table('accounts')->insertGetId([
            'code' => $code,
            'name' => $name,
            'account_type' => 'asset',
            'normal_balance' => 'debit',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createCashBankAccount(
        int $coaId,
        string $code,
        string $name
    ): int {
        return (int) DB::table('cash_bank_accounts')->insertGetId([
            'account_id' => $coaId,
            'code' => $code,
            'name' => $name,
            'account_category' => 'cash',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createAccountingPeriod(
        string $status = 'open'
    ): int {
        $fiscalYearId = DB::table('fiscal_years')->insertGetId([
            'code' => 'FY2026',
            'name' => 'Tahun Fiskal 2026',
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return (int) DB::table('accounting_periods')->insertGetId([
            'fiscal_year_id' => $fiscalYearId,
            'period_number' => 11,
            'name' => 'November 2026',
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createTransferService(
        ?CashBankTransferRepositoryInterface $repository = null,
        ?DocumentSequenceServiceInterface $documentSequence = null,
        ?JournalPostingServiceInterface $journalPosting = null
    ): CashBankTransferService {
        return new CashBankTransferService(
            $repository ?? Mockery::mock(
                CashBankTransferRepositoryInterface::class
            ),
            $documentSequence ?? Mockery::mock(
                DocumentSequenceServiceInterface::class
            ),
            $journalPosting ?? Mockery::mock(
                JournalPostingServiceInterface::class
            )
        );
    }

    private function transferData(
        int $sourceAccountId,
        int $destinationAccountId,
        string $amount = '1500000.75'
    ): array {
        return [
            'transaction_date' => '2026-11-17',
            'source_account_id' => $sourceAccountId,
            'destination_account_id' => $destinationAccountId,
            'amount' => $amount,
            'reference_number' => 'REF-001',
            'description' => 'Transfer antar rekening',
        ];
    }

    private function createTransferModel(
        int $sourceAccountId,
        int $destinationAccountId,
        int $periodId,
        array $attributes = []
    ): CashBankTransfer {
        $transfer = new CashBankTransfer;

        $transfer->forceFill(array_merge([
            'id' => 99,
            'document_number' => 'TR-2026-000001',
            'transaction_date' => '2026-11-17',
            'source_account_id' => $sourceAccountId,
            'destination_account_id' => $destinationAccountId,
            'accounting_period_id' => $periodId,
            'amount' => '1500000.75',
            'description' => 'Transfer antar rekening',
            'status' => 'draft',
            'journal_entry_id' => null,
        ], $attributes));

        return $transfer;
    }

    private function createJournalLine(
        int $accountId,
        string $debit,
        string $credit
    ): object {
        return (object) [
            'account_id' => $accountId,
            'debit' => $debit,
            'credit' => $credit,
        ];
    }

    private function createOriginalJournal(
        int $sourceCoaId,
        int $destinationCoaId,
        int $transferId = 99
    ): JournalEntry {
        $journal = new JournalEntry;

        $journal->forceFill([
            'id' => 501,
            'status' => 'posted',
            'source_type' => 'cash_bank_transfer',
            'source_id' => $transferId,
        ]);

        $journal->setRelation(
            'lines',
            new Collection([
                $this->createJournalLine(
                    $destinationCoaId,
                    '1500000.75',
                    '0.00'
                ),
                $this->createJournalLine(
                    $sourceCoaId,
                    '0.00',
                    '1500000.75'
                ),
            ])
        );

        $journal->setRelation('reversal', null);

        return $journal;
    }

    /**
     * =========================================================
     * CREATE
     * =========================================================
     */
    public function test_create_preserves_decimal_precision(): void
    {
        $sourceCoaId = $this->createCoa('1111', 'Kas Utama');
        $destinationCoaId = $this->createCoa('1122', 'Kas Cabang');

        $sourceAccountId = $this->createCashBankAccount(
            $sourceCoaId,
            'KAS-001',
            'Kas Utama'
        );

        $destinationAccountId = $this->createCashBankAccount(
            $destinationCoaId,
            'KAS-002',
            'Kas Cabang'
        );

        $periodId = $this->createAccountingPeriod();

        $repository = Mockery::mock(
            CashBankTransferRepositoryInterface::class
        );

        $repository
            ->shouldReceive('create')
            ->once()
            ->with(Mockery::on(function (array $data) use ($periodId) {
                $this->assertSame('1500000.75', $data['amount']);
                $this->assertSame($periodId, $data['accounting_period_id']);
                $this->assertSame('draft', $data['status']);
                $this->assertSame(
                    'TR-2026-000001',
                    $data['document_number']
                );

                return true;
            }))
            ->andReturnUsing(function (array $data) {
                $transfer = new CashBankTransfer;
                $transfer->forceFill($data);

                return $transfer;
            });

        $documentSequence = Mockery::mock(
            DocumentSequenceServiceInterface::class
        );

        $documentSequence
            ->shouldReceive('nextDocumentNumber')
            ->once()
            ->with('TR', '2026-11-17')
            ->andReturn('TR-2026-000001');

        $service = $this->createTransferService(
            $repository,
            $documentSequence
        );

        $result = $service->create(
            $this->transferData(
                $sourceAccountId,
                $destinationAccountId
            )
        );

        $this->assertInstanceOf(
            CashBankTransfer::class,
            $result
        );

        $this->assertSame(
            '1500000.75',
            $result->getAttributes()['amount']
        );
    }

    public function test_create_rejects_same_cash_bank_account(): void
    {
        $service = $this->createTransferService();

        $this->expectException(BusinessException::class);

        $service->create(
            $this->transferData(1, 1)
        );
    }

    public function test_create_rejects_zero_amount(): void
    {
        $service = $this->createTransferService();

        $this->expectException(BusinessException::class);

        $service->create(
            $this->transferData(1, 2, '0')
        );
    }

    public function test_create_rejects_negative_amount(): void
    {
        $service = $this->createTransferService();

        $this->expectException(BusinessException::class);

        $service->create(
            $this->transferData(1, 2, '-100')
        );
    }

    public function test_create_rejects_amount_with_more_than_two_decimal_places(): void
    {
        $service = $this->createTransferService();

        $this->expectException(BusinessException::class);

        $service->create(
            $this->transferData(1, 2, '1500000.755')
        );
    }

    public function test_create_rejects_closed_accounting_period(): void
    {
        $sourceCoaId = $this->createCoa('1111', 'Kas Utama');
        $destinationCoaId = $this->createCoa('1122', 'Kas Cabang');

        $sourceAccountId = $this->createCashBankAccount(
            $sourceCoaId,
            'KAS-001',
            'Kas Utama'
        );

        $destinationAccountId = $this->createCashBankAccount(
            $destinationCoaId,
            'KAS-002',
            'Kas Cabang'
        );

        $this->createAccountingPeriod('closed');

        $service = $this->createTransferService();

        $this->expectException(BusinessException::class);

        $service->create(
            $this->transferData(
                $sourceAccountId,
                $destinationAccountId
            )
        );
    }

    /**
     * =========================================================
     * UPDATE
     * =========================================================
     */
    public function test_update_preserves_decimal_precision(): void
    {
        $sourceCoaId = $this->createCoa('1111', 'Kas Utama');
        $destinationCoaId = $this->createCoa('1122', 'Kas Cabang');

        $sourceAccountId = $this->createCashBankAccount(
            $sourceCoaId,
            'KAS-001',
            'Kas Utama'
        );

        $destinationAccountId = $this->createCashBankAccount(
            $destinationCoaId,
            'KAS-002',
            'Kas Cabang'
        );

        $periodId = $this->createAccountingPeriod();

        $transfer = $this->createTransferModel(
            $sourceAccountId,
            $destinationAccountId,
            $periodId
        );

        $repository = Mockery::mock(
            CashBankTransferRepositoryInterface::class
        );

        $repository
            ->shouldReceive('findForUpdate')
            ->once()
            ->with(99)
            ->andReturn($transfer);

        $repository
            ->shouldReceive('update')
            ->once()
            ->with(
                $transfer,
                Mockery::on(function (array $data) use ($periodId) {
                    $this->assertSame('1500000.75', $data['amount']);
                    $this->assertSame(
                        $periodId,
                        $data['accounting_period_id']
                    );

                    $this->assertArrayNotHasKey(
                        'document_number',
                        $data
                    );

                    return true;
                })
            )
            ->andReturnUsing(function ($model, array $data) {
                $model->forceFill($data);

                return $model;
            });

        $service = $this->createTransferService($repository);

        $result = $service->update(
            99,
            $this->transferData(
                $sourceAccountId,
                $destinationAccountId
            )
        );

        $this->assertSame(
            '1500000.75',
            $result->getAttributes()['amount']
        );
    }

    public function test_update_rejects_non_draft_transfer(): void
    {
        $periodId = $this->createAccountingPeriod();

        $transfer = $this->createTransferModel(
            1,
            2,
            $periodId,
            ['status' => 'posted']
        );

        $repository = Mockery::mock(
            CashBankTransferRepositoryInterface::class
        );

        $repository
            ->shouldReceive('findForUpdate')
            ->once()
            ->with(99)
            ->andReturn($transfer);

        $service = $this->createTransferService($repository);

        $this->expectException(BusinessException::class);

        $service->update(
            99,
            $this->transferData(1, 2)
        );
    }

    /**
     * =========================================================
     * POSTING
     * =========================================================
     */
    public function test_post_creates_balanced_transfer_journal(): void
    {
        $sourceCoaId = $this->createCoa('1111', 'Kas Utama');
        $destinationCoaId = $this->createCoa('1122', 'Kas Cabang');

        $sourceAccountId = $this->createCashBankAccount(
            $sourceCoaId,
            'KAS-001',
            'Kas Utama'
        );

        $destinationAccountId = $this->createCashBankAccount(
            $destinationCoaId,
            'KAS-002',
            'Kas Cabang'
        );

        $periodId = $this->createAccountingPeriod();

        $transfer = $this->createTransferModel(
            $sourceAccountId,
            $destinationAccountId,
            $periodId
        );

        $repository = Mockery::mock(
            CashBankTransferRepositoryInterface::class
        );

        $repository
            ->shouldReceive('findForUpdate')
            ->once()
            ->with(99)
            ->andReturn($transfer);

        $repository
            ->shouldReceive('markAsPosted')
            ->once()
            ->with(
                $transfer,
                501,
                Mockery::type('int')
            )
            ->andReturnUsing(function ($model, $journalId) {
                $model->journal_entry_id = $journalId;
                $model->status = 'posted';

                return $model;
            });

        $journalPosting = Mockery::mock(
            JournalPostingServiceInterface::class
        );

        $journalEntry = new JournalEntry;

        $journalEntry->forceFill([
            'id' => 501,
            'status' => 'draft',
        ]);

        $journalPosting
            ->shouldReceive('createDraft')
            ->once()
            ->with(Mockery::on(function (array $data) {
                $this->assertSame(
                    'cash_bank_transfer',
                    $data['source_type']
                );

                $this->assertSame(
                    '2026-11-17',
                    $data['journal_date']
                );

                return true;
            }))
            ->andReturn($journalEntry);

        $journalPosting
            ->shouldReceive('addLines')
            ->once()
            ->with(
                501,
                Mockery::on(function (array $lines) use (
                    $sourceCoaId,
                    $destinationCoaId
                ) {
                    $this->assertCount(2, $lines);

                    // Debit rekening tujuan.
                    $this->assertSame(
                        $destinationCoaId,
                        $lines[0]['account_id']
                    );

                    $this->assertSame(
                        '1500000.75',
                        $lines[0]['debit']
                    );

                    $this->assertSame(
                        '0.00',
                        $lines[0]['credit']
                    );

                    // Kredit rekening sumber.
                    $this->assertSame(
                        $sourceCoaId,
                        $lines[1]['account_id']
                    );

                    $this->assertSame(
                        '0.00',
                        $lines[1]['debit']
                    );

                    $this->assertSame(
                        '1500000.75',
                        $lines[1]['credit']
                    );

                    return true;
                })
            );

        $postedJournal = new JournalEntry;

        $postedJournal->forceFill([
            'id' => 501,
            'status' => 'posted',
        ]);

        $journalPosting
            ->shouldReceive('post')
            ->once()
            ->with(501, Mockery::type('int'))
            ->andReturn($postedJournal);

        $service = $this->createTransferService(
            $repository,
            null,
            $journalPosting
        );

        $result = $service->post(99);

        $this->assertSame('posted', $result->status);
        $this->assertSame(501, $result->journal_entry_id);
    }

    public function test_post_rejects_non_draft_transfer(): void
    {
        $periodId = $this->createAccountingPeriod();

        $transfer = $this->createTransferModel(
            1,
            2,
            $periodId,
            ['status' => 'posted']
        );

        $repository = Mockery::mock(
            CashBankTransferRepositoryInterface::class
        );

        $repository
            ->shouldReceive('findForUpdate')
            ->once()
            ->with(99)
            ->andReturn($transfer);

        $service = $this->createTransferService($repository);

        $this->expectException(BusinessException::class);

        $service->post(99);
    }

    public function test_post_rejects_invalid_accounting_period(): void
    {
        $sourceCoaId = $this->createCoa('1111', 'Kas Utama');
        $destinationCoaId = $this->createCoa('1122', 'Kas Cabang');

        $sourceAccountId = $this->createCashBankAccount(
            $sourceCoaId,
            'KAS-001',
            'Kas Utama'
        );

        $destinationAccountId = $this->createCashBankAccount(
            $destinationCoaId,
            'KAS-002',
            'Kas Cabang'
        );

        $periodId = $this->createAccountingPeriod('closed');

        $transfer = $this->createTransferModel(
            $sourceAccountId,
            $destinationAccountId,
            $periodId
        );

        $repository = Mockery::mock(
            CashBankTransferRepositoryInterface::class
        );

        $repository
            ->shouldReceive('findForUpdate')
            ->once()
            ->with(99)
            ->andReturn($transfer);

        $journalPosting = Mockery::mock(
            JournalPostingServiceInterface::class
        );

        $journalPosting->shouldNotReceive('createDraft');

        $service = $this->createTransferService(
            $repository,
            null,
            $journalPosting
        );

        $this->expectException(BusinessException::class);

        $service->post(99);
    }

    /**
     * =========================================================
     * REVERSAL
     * =========================================================
     */
    public function test_reverse_reverses_valid_posted_transfer(): void
    {
        $sourceCoaId = $this->createCoa('1111', 'Kas Utama');
        $destinationCoaId = $this->createCoa('1122', 'Kas Cabang');

        $sourceAccountId = $this->createCashBankAccount(
            $sourceCoaId,
            'KAS-001',
            'Kas Utama'
        );

        $destinationAccountId = $this->createCashBankAccount(
            $destinationCoaId,
            'KAS-002',
            'Kas Cabang'
        );

        $periodId = $this->createAccountingPeriod();

        $transfer = $this->createTransferModel(
            $sourceAccountId,
            $destinationAccountId,
            $periodId,
            [
                'status' => 'posted',
                'journal_entry_id' => 501,
            ]
        );

        $transfer->setRelation(
            'sourceAccount',
            CashBankAccount::findOrFail($sourceAccountId)
        );

        $transfer->setRelation(
            'destinationAccount',
            CashBankAccount::findOrFail($destinationAccountId)
        );

        $originalJournal = $this->createOriginalJournal(
            $sourceCoaId,
            $destinationCoaId
        );

        $repository = Mockery::mock(
            CashBankTransferRepositoryInterface::class
        );

        $repository
            ->shouldReceive('findForUpdate')
            ->once()
            ->with(99)
            ->andReturn($transfer);

        $repository
            ->shouldReceive('findJournalEntryForUpdate')
            ->once()
            ->with(501)
            ->andReturn($originalJournal);

        $repository
            ->shouldReceive('markAsReversed')
            ->once()
            ->with($transfer)
            ->andReturnUsing(function ($model) {
                $model->status = 'reversed';

                return $model;
            });

        $journalPosting = Mockery::mock(
            JournalPostingServiceInterface::class
        );

        $journalPosting
            ->shouldReceive('reverse')
            ->once()
            ->with(
                501,
                Mockery::type('int'),
                'cash_bank_transfer_reversal',
                99
            );

        $service = $this->createTransferService(
            $repository,
            null,
            $journalPosting
        );

        $result = $service->reverse(99);

        $this->assertSame('reversed', $result->status);
    }

    public function test_reverse_rejects_draft_transfer(): void
    {
        $periodId = $this->createAccountingPeriod();

        $transfer = $this->createTransferModel(
            1,
            2,
            $periodId,
            ['status' => 'draft']
        );

        $repository = Mockery::mock(
            CashBankTransferRepositoryInterface::class
        );

        $repository
            ->shouldReceive('findForUpdate')
            ->once()
            ->with(99)
            ->andReturn($transfer);

        $service = $this->createTransferService($repository);

        $this->expectException(BusinessException::class);

        $service->reverse(99);
    }

    public function test_reverse_rejects_already_reversed_transfer(): void
    {
        $periodId = $this->createAccountingPeriod();

        $transfer = $this->createTransferModel(
            1,
            2,
            $periodId,
            [
                'status' => 'reversed',
                'journal_entry_id' => 501,
            ]
        );

        $repository = Mockery::mock(
            CashBankTransferRepositoryInterface::class
        );

        $repository
            ->shouldReceive('findForUpdate')
            ->once()
            ->with(99)
            ->andReturn($transfer);

        $service = $this->createTransferService($repository);

        $this->expectException(BusinessException::class);

        $service->reverse(99);
    }

    public function test_reverse_rejects_missing_original_journal(): void
    {
        $periodId = $this->createAccountingPeriod();

        $transfer = $this->createTransferModel(
            1,
            2,
            $periodId,
            [
                'status' => 'posted',
                'journal_entry_id' => 501,
            ]
        );

        $repository = Mockery::mock(
            CashBankTransferRepositoryInterface::class
        );

        $repository
            ->shouldReceive('findForUpdate')
            ->once()
            ->with(99)
            ->andReturn($transfer);

        $repository
            ->shouldReceive('findJournalEntryForUpdate')
            ->once()
            ->with(501)
            ->andReturn(null);

        $service = $this->createTransferService($repository);

        $this->expectException(BusinessException::class);

        $service->reverse(99);
    }

    public function test_reverse_rejects_journal_with_invalid_structure(): void
    {
        $sourceCoaId = $this->createCoa('1111', 'Kas Utama');
        $destinationCoaId = $this->createCoa('1122', 'Kas Cabang');

        $sourceAccountId = $this->createCashBankAccount(
            $sourceCoaId,
            'KAS-001',
            'Kas Utama'
        );

        $destinationAccountId = $this->createCashBankAccount(
            $destinationCoaId,
            'KAS-002',
            'Kas Cabang'
        );

        $periodId = $this->createAccountingPeriod();

        $transfer = $this->createTransferModel(
            $sourceAccountId,
            $destinationAccountId,
            $periodId,
            [
                'status' => 'posted',
                'journal_entry_id' => 501,
            ]
        );

        $transfer->setRelation(
            'sourceAccount',
            CashBankAccount::findOrFail($sourceAccountId)
        );

        $transfer->setRelation(
            'destinationAccount',
            CashBankAccount::findOrFail($destinationAccountId)
        );

        $invalidJournal = $this->createOriginalJournal(
            $sourceCoaId,
            $destinationCoaId
        );

        // Nominal debit tidak sesuai dengan nominal transfer.
        $invalidJournal->setRelation(
            'lines',
            new Collection([
                $this->createJournalLine(
                    $destinationCoaId,
                    '1000000.00',
                    '0.00'
                ),
                $this->createJournalLine(
                    $sourceCoaId,
                    '0.00',
                    '1000000.00'
                ),
            ])
        );

        $repository = Mockery::mock(
            CashBankTransferRepositoryInterface::class
        );

        $repository
            ->shouldReceive('findForUpdate')
            ->once()
            ->with(99)
            ->andReturn($transfer);

        $repository
            ->shouldReceive('findJournalEntryForUpdate')
            ->once()
            ->with(501)
            ->andReturn($invalidJournal);

        $journalPosting = Mockery::mock(
            JournalPostingServiceInterface::class
        );

        $journalPosting->shouldNotReceive('reverse');

        $service = $this->createTransferService(
            $repository,
            null,
            $journalPosting
        );

        $this->expectException(BusinessException::class);

        $service->reverse(99);
    }

    public function test_reverse_rejects_journal_that_has_been_reversed(): void
    {
        $periodId = $this->createAccountingPeriod();

        $transfer = $this->createTransferModel(
            1,
            2,
            $periodId,
            [
                'status' => 'posted',
                'journal_entry_id' => 501,
            ]
        );

        $originalJournal = new JournalEntry;

        $originalJournal->forceFill([
            'id' => 501,
            'status' => 'posted',
            'source_type' => 'cash_bank_transfer',
            'source_id' => 99,
        ]);

        $originalJournal->setRelation(
            'reversal',
            new JournalEntry
        );

        $repository = Mockery::mock(
            CashBankTransferRepositoryInterface::class
        );

        $repository
            ->shouldReceive('findForUpdate')
            ->once()
            ->with(99)
            ->andReturn($transfer);

        $repository
            ->shouldReceive('findJournalEntryForUpdate')
            ->once()
            ->with(501)
            ->andReturn($originalJournal);

        $journalPosting = Mockery::mock(
            JournalPostingServiceInterface::class
        );

        $journalPosting->shouldNotReceive('reverse');

        $service = $this->createTransferService(
            $repository,
            null,
            $journalPosting
        );

        $this->expectException(BusinessException::class);

        $service->reverse(99);
    }
}
