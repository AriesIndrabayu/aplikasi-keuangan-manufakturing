<?php

declare(strict_types=1);

namespace App\Services\CashManagement;

use App\Exceptions\Api\BusinessException;
use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\CashBankAccount;
use App\Models\CashBankTransfer;
use App\Repositories\CashManagement\Contracts\CashBankTransferRepositoryInterface;
use App\Services\CashManagement\Contracts\CashBankTransferServiceInterface;
use App\Services\CashManagement\Contracts\DocumentSequenceServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CashBankTransferService implements CashBankTransferServiceInterface
{
    public function __construct(
        private readonly CashBankTransferRepositoryInterface $repository,
        private readonly DocumentSequenceServiceInterface $documentSequenceService,
    ) {}

    /**
     * Menampilkan daftar transfer aktif.
     */
    public function paginate(
        int $perPage = 15,
        ?string $search = null,
        ?string $status = null
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        return $this->repository->paginate(
            $perPage,
            $search,
            $status
        );
    }

    /**
     * Menampilkan daftar transfer yang sudah dihapus sementara.
     */
    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        return $this->repository->paginateTrashed(
            $perPage,
            $search
        );
    }

    /**
     * Menampilkan detail transfer.
     */
    public function findById(int $id): CashBankTransfer
    {
        $transfer = $this->repository->findById($id);

        abort_if($transfer === null, 404);

        return $transfer;
    }

    /**
     * Membuat transfer Kas/Bank dengan status draft.
     */
    public function create(array $data): CashBankTransfer
    {
        return DB::transaction(function () use ($data) {
            $data = $this->normalizeData($data);

            $this->validateDifferentAccounts(
                $data['source_account_id'],
                $data['destination_account_id']
            );

            $sourceAccount = $this->validateCashBankAccount(
                $data['source_account_id']
            );

            $destinationAccount = $this->validateCashBankAccount(
                $data['destination_account_id']
            );

            $this->validateLinkedAccounts(
                $sourceAccount,
                $destinationAccount
            );

            $period = $this->resolveAccountingPeriod(
                $data['transaction_date']
            );

            $data['document_number'] =
                $this->documentSequenceService->nextDocumentNumber(
                    'TR',
                    $data['transaction_date']
                );

            $data['accounting_period_id'] = $period->id;
            $data['status'] = 'draft';

            return $this->repository->create($data);
        }, 5);
    }

    /**
     * Memperbarui transfer yang masih berstatus draft.
     */
    public function update(
        int $id,
        array $data
    ): CashBankTransfer {
        return DB::transaction(function () use ($id, $data) {
            $transfer = $this->repository->findForUpdate($id);

            if ($transfer === null) {
                abort(404);
            }

            $this->ensureDraft($transfer);

            $data = $this->normalizeData($data);

            $this->validateDifferentAccounts(
                $data['source_account_id'],
                $data['destination_account_id']
            );

            $sourceAccount = $this->validateCashBankAccount(
                $data['source_account_id']
            );

            $destinationAccount = $this->validateCashBankAccount(
                $data['destination_account_id']
            );

            $this->validateLinkedAccounts(
                $sourceAccount,
                $destinationAccount
            );

            $period = $this->resolveAccountingPeriod(
                $data['transaction_date']
            );

            // Nomor dokumen tidak berubah ketika transfer diedit.
            unset($data['document_number']);

            // Periode ditentukan ulang berdasarkan tanggal transfer.
            $data['accounting_period_id'] = $period->id;

            return $this->repository->update(
                $transfer,
                $data
            );
        }, 5);
    }

    /**
     * Menghapus sementara transfer draft.
     */
    public function delete(int $id): void
    {
        DB::transaction(function () use ($id) {
            $transfer = $this->repository->findForUpdate($id);

            if ($transfer === null) {
                abort(404);
            }

            $this->ensureDraft($transfer);

            if ($transfer->journal_entry_id !== null) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSFER_HAS_JOURNAL',
                    status: 422,
                );
            }

            $this->repository->delete($transfer);
        }, 5);
    }

    /**
     * Posting transfer ke General Ledger.
     *
     * Debit  : COA akun tujuan.
     * Kredit : COA akun sumber.
     */
    public function post(int $id): CashBankTransfer
    {
        return DB::transaction(function () use ($id) {
            // 1. Ambil dan kunci transfer.
            $transfer = $this->repository->findForUpdate($id);

            if ($transfer === null) {
                abort(404);
            }

            // 2. Hanya draft yang boleh diposting.
            $this->ensureDraft($transfer);

            // 3. Pastikan transfer belum memiliki jurnal.
            if ($transfer->journal_entry_id !== null) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSFER_HAS_JOURNAL',
                    status: 422,
                );
            }

            // 4. Validasi nominal.
            if ((float) $transfer->amount <= 0) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSFER_AMOUNT_INVALID',
                    status: 422,
                );
            }

            // 5. Validasi kembali akun sumber dan tujuan.
            $this->validateDifferentAccounts(
                (int) $transfer->source_account_id,
                (int) $transfer->destination_account_id
            );

            $sourceAccount = $this->validateCashBankAccount(
                (int) $transfer->source_account_id
            );

            $destinationAccount = $this->validateCashBankAccount(
                (int) $transfer->destination_account_id
            );

            $this->validateLinkedAccounts(
                $sourceAccount,
                $destinationAccount
            );

            // 6. Pastikan periode akuntansi masih terbuka.
            $transactionDate = $transfer->transaction_date->format('Y-m-d');

            $period = $this->resolveAccountingPeriod($transactionDate);

            if (
                (int) $period->id !==
                (int) $transfer->accounting_period_id
            ) {
                throw new BusinessException(
                    errorCode: 'ACCOUNTING_PERIOD_NOT_OPEN',
                    status: 422,
                );
            }

            // 7. Tentukan COA sumber dan tujuan.
            $sourceCoaId = (int) $sourceAccount->account_id;
            $destinationCoaId = (int) $destinationAccount->account_id;

            $amount = number_format(
                (float) $transfer->amount,
                2,
                '.',
                ''
            );

            // 8. Buat nomor Journal Entry.
            $journalNumber =
                $this->documentSequenceService->nextDocumentNumber(
                    'JE',
                    $transactionDate
                );

            $postedBy = (int) auth('api')->id();

            // 9. Buat Journal Entry.
            $journalEntry = $this->repository->createJournalEntry([
                'journal_number' => $journalNumber,
                'journal_date' => $transactionDate,
                'accounting_period_id' => $period->id,
                'source_type' => 'cash_bank_transfer',
                'source_id' => $transfer->id,
                'description' => $transfer->description
                    ?: $transfer->document_number,
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => $postedBy,
            ]);

            // 10. Buat Journal Lines.
            $this->repository->createJournalLines(
                $journalEntry,
                [
                    [
                        'account_id' => $destinationCoaId,
                        'description' => $transfer->description
                            ?: $transfer->document_number,
                        'debit' => $amount,
                        'credit' => '0.00',
                    ],
                    [
                        'account_id' => $sourceCoaId,
                        'description' => $transfer->description
                            ?: $transfer->document_number,
                        'debit' => '0.00',
                        'credit' => $amount,
                    ],
                ]
            );

            // 11. Pastikan jurnal seimbang.
            $totalDebit = (float) $journalEntry->lines()->sum('debit');
            $totalCredit = (float) $journalEntry->lines()->sum('credit');

            if (round($totalDebit, 2) !== round($totalCredit, 2)) {
                throw new RuntimeException(
                    'Journal Entry transfer tidak seimbang. Posting dibatalkan.'
                );
            }

            // 12. Tandai transfer sebagai posted.
            return $this->repository->markAsPosted(
                $transfer,
                (int) $journalEntry->id,
                $postedBy
            );
        }, 5);
    }

    /**
     * Membalik transfer yang sudah diposting.
     */
    public function reverse(int $id): CashBankTransfer
    {
        return DB::transaction(function () use ($id) {
            // 1. Ambil dan kunci transfer.
            $transfer = $this->repository->findForUpdate($id);

            if ($transfer === null) {
                abort(404);
            }

            // 2. Transfer yang sudah reversed tidak boleh dibalik kembali.
            if ($transfer->status === 'reversed') {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSFER_ALREADY_REVERSED',
                    status: 422,
                );
            }

            // 3. Transfer harus sudah posted.
            if ($transfer->status !== 'posted') {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSFER_NOT_POSTED',
                    status: 422,
                );
            }

            // 3. Transfer harus memiliki jurnal.
            if ($transfer->journal_entry_id === null) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSFER_JOURNAL_INVALID',
                    status: 422,
                );
            }

            // 4. Ambil dan kunci jurnal asal.
            $originalJournal = $this->repository
                ->findJournalEntryForUpdate(
                    (int) $transfer->journal_entry_id
                );

            if (
                $originalJournal === null ||
                $originalJournal->status !== 'posted'
            ) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSFER_JOURNAL_INVALID',
                    status: 422,
                );
            }

            // 5. Pastikan jurnal memang milik transfer ini.
            if (
                $originalJournal->source_type !== 'cash_bank_transfer' ||
                (int) $originalJournal->source_id !== (int) $transfer->id
            ) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSFER_JOURNAL_INVALID',
                    status: 422,
                );
            }

            // 6. Pastikan jurnal belum pernah dibalik.
            if ($originalJournal->reversal !== null) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSFER_ALREADY_REVERSED',
                    status: 422,
                );
            }

            // 7. Validasi rekening dan COA transfer.
            $sourceAccountId = $transfer->sourceAccount?->account_id;
            $destinationAccountId = $transfer->destinationAccount?->account_id;

            if (
                $sourceAccountId === null ||
                $destinationAccountId === null ||
                (int) $sourceAccountId === (int) $destinationAccountId
            ) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSFER_JOURNAL_INVALID',
                    status: 422,
                );
            }

            // 8. Pastikan jurnal memiliki tepat dua baris.
            $originalLines = $originalJournal->lines;

            if ($originalLines->count() !== 2) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSFER_JOURNAL_INVALID',
                    status: 422,
                );
            }

            // 9. Validasi nominal dan struktur jurnal dengan BCMath.
            $transferAmount = bcadd(
                (string) $transfer->amount,
                '0',
                2
            );

            $totalOriginalDebit = '0.00';
            $totalOriginalCredit = '0.00';

            $hasDestinationDebit = false;
            $hasSourceCredit = false;

            foreach ($originalLines as $line) {
                $debit = bcadd((string) $line->debit, '0', 2);
                $credit = bcadd((string) $line->credit, '0', 2);

                // Debit dan kredit tidak boleh negatif.
                if (
                    bccomp($debit, '0.00', 2) < 0 ||
                    bccomp($credit, '0.00', 2) < 0
                ) {
                    throw new BusinessException(
                        errorCode: 'CASH_BANK_TRANSFER_JOURNAL_INVALID',
                        status: 422,
                    );
                }

                // Setiap baris harus memiliki debit XOR kredit.
                if (
                    (
                        bccomp($debit, '0.00', 2) > 0 &&
                        bccomp($credit, '0.00', 2) > 0
                    ) ||
                    (
                        bccomp($debit, '0.00', 2) === 0 &&
                        bccomp($credit, '0.00', 2) === 0
                    )
                ) {
                    throw new BusinessException(
                        errorCode: 'CASH_BANK_TRANSFER_JOURNAL_INVALID',
                        status: 422,
                    );
                }

                $accountId = (int) $line->account_id;

                // Debit harus ke COA rekening tujuan.
                if (
                    $accountId === (int) $destinationAccountId &&
                    bccomp($debit, $transferAmount, 2) === 0 &&
                    bccomp($credit, '0.00', 2) === 0
                ) {
                    $hasDestinationDebit = true;
                }

                // Kredit harus ke COA rekening sumber.
                if (
                    $accountId === (int) $sourceAccountId &&
                    bccomp($credit, $transferAmount, 2) === 0 &&
                    bccomp($debit, '0.00', 2) === 0
                ) {
                    $hasSourceCredit = true;
                }

                $totalOriginalDebit = bcadd(
                    $totalOriginalDebit,
                    $debit,
                    2
                );

                $totalOriginalCredit = bcadd(
                    $totalOriginalCredit,
                    $credit,
                    2
                );
            }

            // 10. Pastikan kedua baris jurnal sesuai dengan transfer.
            if (
                ! $hasDestinationDebit ||
                ! $hasSourceCredit ||
                bccomp($totalOriginalDebit, $transferAmount, 2) !== 0 ||
                bccomp($totalOriginalCredit, $transferAmount, 2) !== 0
            ) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSFER_JOURNAL_INVALID',
                    status: 422,
                );
            }

            // 11. Tanggal reversal menggunakan tanggal sistem.
            $reversalDate = now()->toDateString();

            $period = $this->resolveAccountingPeriod($reversalDate);

            // 12. Siapkan baris jurnal pembalik.
            // Debit dan kredit ditukar tanpa konversi float.
            $reversalLines = $originalLines
                ->map(function ($line) {
                    return [
                        'account_id' => (int) $line->account_id,
                        'description' => $line->description,
                        'debit' => bcadd(
                            (string) $line->credit,
                            '0',
                            2
                        ),
                        'credit' => bcadd(
                            (string) $line->debit,
                            '0',
                            2
                        ),
                    ];
                })
                ->values()
                ->all();

            // 13. Validasi keseimbangan jurnal pembalik.
            $totalReversalDebit = '0.00';
            $totalReversalCredit = '0.00';

            foreach ($reversalLines as $line) {
                $totalReversalDebit = bcadd(
                    $totalReversalDebit,
                    $line['debit'],
                    2
                );

                $totalReversalCredit = bcadd(
                    $totalReversalCredit,
                    $line['credit'],
                    2
                );
            }

            if (
                bccomp(
                    $totalReversalDebit,
                    $totalReversalCredit,
                    2
                ) !== 0 ||
                bccomp(
                    $totalReversalDebit,
                    $transferAmount,
                    2
                ) !== 0
            ) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSFER_JOURNAL_INVALID',
                    status: 422,
                );
            }

            // 14. Buat nomor jurnal pembalik.
            $journalNumber =
                $this->documentSequenceService->nextDocumentNumber(
                    'JE',
                    $reversalDate
                );

            $postedBy = (int) auth('api')->id();

            // 15. Buat Journal Entry pembalik.
            $reversalJournal = $this->repository->createJournalEntry([
                'journal_number' => $journalNumber,
                'journal_date' => $reversalDate,
                'accounting_period_id' => $period->id,
                'source_type' => 'cash_bank_transfer_reversal',
                'source_id' => $transfer->id,
                'description' => 'Reversal '.$originalJournal->journal_number,
                'status' => 'posted',
                'reversal_of_id' => $originalJournal->id,
                'posted_at' => now(),
                'posted_by' => $postedBy,
            ]);

            // 16. Simpan Journal Lines pembalik.
            $this->repository->createJournalLines(
                $reversalJournal,
                $reversalLines
            );

            // 17. Tandai jurnal asal dan transfer sebagai reversed.
            return $this->repository->markAsReversed(
                $transfer,
                $originalJournal
            );
        }, 5);
    }

    /**
     * Memulihkan transfer yang sudah di-soft-delete.
     */
    public function restore(int $id): CashBankTransfer
    {
        return DB::transaction(function () use ($id) {
            $transfer = $this->repository->findTrashedForUpdate($id);

            if ($transfer === null) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSFER_NOT_TRASHED',
                    status: 404,
                );
            }

            $this->ensureDraft($transfer);

            if ($transfer->journal_entry_id !== null) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSFER_HAS_JOURNAL',
                    status: 422,
                );
            }

            return $this->repository->restore($transfer);
        }, 5);
    }

    /**
     * Menghapus permanen transfer yang sudah di-soft-delete.
     */
    public function forceDelete(int $id): void
    {
        DB::transaction(function () use ($id) {
            $transfer = $this->repository->findTrashedForUpdate($id);

            if ($transfer === null) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSFER_NOT_TRASHED',
                    status: 404,
                );
            }

            $this->ensureDraft($transfer);

            if ($transfer->journal_entry_id !== null) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSFER_HAS_JOURNAL',
                    status: 422,
                );
            }

            $deleted = $this->repository->forceDelete($transfer);

            if (! $deleted) {
                throw new RuntimeException(
                    'Gagal menghapus permanen Cash Bank Transfer.'
                );
            }
        }, 5);
    }

    /**
     * Normalisasi data transfer.
     */
    private function normalizeData(array $data): array
    {
        $data['transaction_date'] = trim(
            (string) $data['transaction_date']
        );

        $data['source_account_id'] = (int) $data['source_account_id'];
        $data['destination_account_id'] = (int) $data['destination_account_id'];

        if (
            ! isset($data['amount']) ||
            ! is_numeric($data['amount']) ||
            ! is_finite((float) $data['amount'])
        ) {
            throw new BusinessException(
                errorCode: 'CASH_BANK_TRANSFER_AMOUNT_INVALID',
                status: 422,
            );
        }

        $data['amount'] = round((float) $data['amount'], 2);

        if ($data['amount'] <= 0) {
            throw new BusinessException(
                errorCode: 'CASH_BANK_TRANSFER_AMOUNT_INVALID',
                status: 422,
            );
        }

        if (isset($data['reference_number'])) {
            $data['reference_number'] = trim(
                (string) $data['reference_number']
            );
        }

        if (isset($data['description'])) {
            $data['description'] = trim(
                (string) $data['description']
            );
        }

        // Field berikut hanya boleh ditentukan oleh backend.
        unset(
            $data['document_number'],
            $data['accounting_period_id'],
            $data['status'],
            $data['journal_entry_id'],
            $data['posted_at'],
            $data['posted_by']
        );

        return $data;
    }

    /**
     * Memastikan akun sumber dan tujuan berbeda.
     */
    private function validateDifferentAccounts(
        int $sourceAccountId,
        int $destinationAccountId
    ): void {
        if ($sourceAccountId === $destinationAccountId) {
            throw new BusinessException(
                errorCode: 'CASH_BANK_TRANSFER_SAME_ACCOUNT',
                status: 422,
            );
        }
    }

    /**
     * Validasi akun Kas/Bank aktif beserta COA-nya.
     */
    private function validateCashBankAccount(
        int $cashBankAccountId
    ): CashBankAccount {
        $cashBankAccount = CashBankAccount::query()
            ->lockForUpdate()
            ->find($cashBankAccountId);

        if (
            $cashBankAccount === null ||
            ! $cashBankAccount->is_active ||
            $cashBankAccount->account_id === null
        ) {
            throw new BusinessException(
                errorCode: 'CASH_BANK_TRANSFER_ACCOUNT_INVALID',
                status: 422,
            );
        }

        $coa = Account::query()
            ->lockForUpdate()
            ->find((int) $cashBankAccount->account_id);

        if (
            $coa === null ||
            ! $coa->is_active ||
            Account::getAccountCodeLevel($coa->code) !== 4
        ) {
            throw new BusinessException(
                errorCode: 'CASH_BANK_TRANSFER_ACCOUNT_INVALID',
                status: 422,
            );
        }

        return $cashBankAccount;
    }

    /**
     * Memastikan COA sumber dan tujuan tidak sama.
     */
    private function validateLinkedAccounts(
        CashBankAccount $sourceAccount,
        CashBankAccount $destinationAccount
    ): void {
        if (
            (int) $sourceAccount->account_id ===
            (int) $destinationAccount->account_id
        ) {
            throw new BusinessException(
                errorCode: 'CASH_BANK_TRANSFER_SAME_ACCOUNT',
                status: 422,
            );
        }
    }

    /**
     * Menentukan periode akuntansi berdasarkan tanggal.
     */
    private function resolveAccountingPeriod(
        string $transactionDate
    ): AccountingPeriod {
        $periods = AccountingPeriod::query()
            ->whereDate('start_date', '<=', $transactionDate)
            ->whereDate('end_date', '>=', $transactionDate)
            ->lockForUpdate()
            ->get();

        if ($periods->count() > 1) {
            throw new BusinessException(
                errorCode: 'ACCOUNTING_PERIOD_OVERLAPPING',
                status: 422,
            );
        }

        $period = $periods->first();

        if ($period === null || $period->status !== 'open') {
            throw new BusinessException(
                errorCode: 'ACCOUNTING_PERIOD_NOT_OPEN',
                status: 422,
            );
        }

        return $period;
    }

    /**
     * Memastikan transfer hanya dapat diubah atau dihapus saat draft.
     */
    private function ensureDraft(CashBankTransfer $transfer): void
    {
        if ($transfer->status !== 'draft') {
            throw new BusinessException(
                errorCode: 'CASH_BANK_TRANSFER_NOT_DRAFT',
                status: 422,
            );
        }
    }
}
