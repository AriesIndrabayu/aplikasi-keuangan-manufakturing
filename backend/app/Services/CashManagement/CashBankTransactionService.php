<?php

declare(strict_types=1);

namespace App\Services\CashManagement;

use App\Exceptions\Api\BusinessException;
use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\CashBankAccount;
use App\Models\CashBankTransaction;
use App\Repositories\CashManagement\Contracts\CashBankTransactionRepositoryInterface;
use App\Services\CashManagement\Contracts\CashBankTransactionServiceInterface;
use App\Services\CashManagement\Contracts\DocumentSequenceServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CashBankTransactionService implements CashBankTransactionServiceInterface
{
    public function __construct(
        private readonly CashBankTransactionRepositoryInterface $repository,
        private readonly DocumentSequenceServiceInterface $documentSequenceService,
    ) {}

    /**
     * Menampilkan daftar transaksi.
     */
    public function paginate(
        int $perPage = 15,
        ?string $search = null,
        ?string $transactionType = null,
        ?string $status = null
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        return $this->repository->paginate(
            $perPage,
            $search,
            $transactionType,
            $status
        );
    }

    /**
     * Menampilkan detail transaksi.
     */
    public function findById(int $id): ?CashBankTransaction
    {
        return $this->repository->findById($id);
    }

    /**
     * Membuat transaksi Cash In, Cash Out, Bank In, atau Bank Out.
     */
    public function create(array $data): CashBankTransaction
    {
        return DB::transaction(function () use ($data) {
            $data = $this->normalizeData($data);

            $this->validateTransactionType($data['transaction_type']);

            $cashBankAccount = $this->validateCashBankAccount(
                (int) $data['cash_bank_account_id'],
                $data['transaction_type']
            );

            $this->validateContraAccount(
                (int) $data['contra_account_id'],
                (int) $cashBankAccount->account_id
            );

            $period = $this->resolveAccountingPeriod(
                $data['transaction_date']
            );

            $documentType = $this->resolveDocumentType(
                $data['transaction_type']
            );

            $documentNumber = $this->documentSequenceService
                ->nextDocumentNumber(
                    $documentType,
                    $data['transaction_date']
                );

            $data['document_number'] = $documentNumber;
            $data['accounting_period_id'] = $period->id;
            $data['status'] = 'draft';

            return $this->repository->create($data);
        }, 5);
    }

    /**
     * Memperbarui transaksi yang masih berstatus draft.
     */
    public function update(
        CashBankTransaction $transaction,
        array $data
    ): CashBankTransaction {
        return DB::transaction(function () use ($transaction, $data) {
            $lockedTransaction = $this->repository->findForUpdate(
                (int) $transaction->id
            );

            if ($lockedTransaction === null) {
                abort(404);
            }

            $this->ensureDraft($lockedTransaction);

            $data = $this->normalizeData($data);

            $this->validateTransactionType($data['transaction_type']);

            $cashBankAccount = $this->validateCashBankAccount(
                (int) $data['cash_bank_account_id'],
                $data['transaction_type']
            );

            $this->validateContraAccount(
                (int) $data['contra_account_id'],
                (int) $cashBankAccount->account_id
            );

            $period = $this->resolveAccountingPeriod(
                $data['transaction_date']
            );

            // Nomor dokumen tidak berubah ketika transaksi diedit.
            unset($data['document_number']);

            // Periode ditentukan ulang dari tanggal transaksi.
            $data['accounting_period_id'] = $period->id;

            return $this->repository->update(
                $lockedTransaction,
                $data
            );
        }, 5);
    }

    /**
     * Menghapus transaksi draft.
     */
    public function delete(CashBankTransaction $transaction): bool
    {
        return DB::transaction(function () use ($transaction) {
            $lockedTransaction = $this->repository->findForUpdate(
                (int) $transaction->id
            );

            if ($lockedTransaction === null) {
                abort(404);
            }

            $this->ensureDraft($lockedTransaction);

            return $this->repository->delete($lockedTransaction);
        }, 5);
    }

    /**
     * Menampilkan daftar transaksi yang sudah di-soft-delete.
     */
    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null,
        ?string $transactionType = null
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        return $this->repository->paginateTrashed(
            $perPage,
            $search,
            $transactionType
        );
    }

    /**
     * Posting transaksi Cash Bank dan membentuk Journal Entry
     * beserta Journal Lines secara atomik.
     */
    public function post(int $id): CashBankTransaction
    {
        return DB::transaction(function () use ($id) {
            // 1. Ambil transaksi aktif dan kunci record.
            $transaction = $this->repository->findForUpdate($id);

            if ($transaction === null) {
                abort(404);
            }

            // 2. Hanya transaksi draft yang boleh diposting.
            $this->ensureDraft($transaction);

            // 3. Pastikan transaksi belum memiliki jurnal.
            if ($transaction->journal_entry_id !== null) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSACTION_HAS_JOURNAL',
                    status: 422,
                );
            }

            // 4. Pastikan nominal valid.
            if ((float) $transaction->amount <= 0) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSACTION_AMOUNT_INVALID',
                    status: 422,
                );
            }

            // 5. Validasi kembali akun Kas/Bank.
            $cashBankAccount = $this->validateCashBankAccount(
                (int) $transaction->cash_bank_account_id,
                $transaction->transaction_type
            );

            // 6. Validasi kembali COA kontra.
            $contraAccount = $this->validateContraAccount(
                (int) $transaction->contra_account_id,
                (int) $cashBankAccount->account_id
            );

            // 7. Periksa Accounting Period berdasarkan tanggal transaksi.
            //    Periode harus masih terbuka saat proses posting.
            $transactionDate = $transaction->transaction_date->format('Y-m-d');

            $period = $this->resolveAccountingPeriod($transactionDate);

            if ((int) $period->id !== (int) $transaction->accounting_period_id) {
                throw new BusinessException(
                    errorCode: 'ACCOUNTING_PERIOD_NOT_OPEN',
                    status: 422,
                );
            }

            // 8. Tentukan COA debit dan kredit.
            $cashBankCoaId = (int) $cashBankAccount->account_id;
            $contraCoaId = (int) $contraAccount->id;

            [$debitAccountId, $creditAccountId] = match (
                $transaction->transaction_type
            ) {
                'cash_in', 'bank_in' => [
                    $cashBankCoaId,
                    $contraCoaId,
                ],

                'cash_out', 'bank_out' => [
                    $contraCoaId,
                    $cashBankCoaId,
                ],

                default => throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSACTION_TYPE_INVALID',
                    status: 422,
                ),
            };

            $amount = number_format(
                (float) $transaction->amount,
                2,
                '.',
                ''
            );

            // 9. Buat nomor Journal Entry.
            $journalNumber = $this->documentSequenceService
                ->nextDocumentNumber(
                    'JE',
                    $transactionDate
                );

            $postedBy = (int) auth('api')->id();

            // 10. Buat Journal Entry dengan status posted.
            $journalEntry = $this->repository->createJournalEntry([
                'journal_number' => $journalNumber,
                'journal_date' => $transactionDate,
                'accounting_period_id' => $period->id,
                'source_type' => 'cash_bank_transaction',
                'source_id' => $transaction->id,
                'description' => $transaction->description
                    ?: $transaction->document_number,
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => $postedBy,
            ]);

            // 11. Buat dua Journal Lines.
            $this->repository->createJournalLines(
                $journalEntry,
                [
                    [
                        'account_id' => $debitAccountId,
                        'description' => $transaction->description,
                        'debit' => $amount,
                        'credit' => '0.00',
                    ],
                    [
                        'account_id' => $creditAccountId,
                        'description' => $transaction->description,
                        'debit' => '0.00',
                        'credit' => $amount,
                    ],
                ]
            );

            // 12. Pastikan jurnal seimbang.
            $totalDebit = (float) $journalEntry->lines()->sum('debit');
            $totalCredit = (float) $journalEntry->lines()->sum('credit');

            if (round($totalDebit, 2) !== round($totalCredit, 2)) {
                throw new RuntimeException(
                    'Journal Entry tidak seimbang. Posting dibatalkan.'
                );
            }

            // 13. Ubah transaksi menjadi posted.
            return $this->repository->markAsPosted(
                $transaction,
                (int) $journalEntry->id,
                $postedBy
            );
        }, 5);
    }

    /**
     * Membalik transaksi yang sudah diposting.
     *
     * Tanggal reversal menggunakan tanggal sistem.
     * Jurnal pembalik dibuat dengan posisi debit dan kredit
     * yang berlawanan dari jurnal asal.
     */
    public function reverse(int $id): CashBankTransaction
    {
        return DB::transaction(function () use ($id) {

            // 1. Ambil transaksi dan kunci record.
            $transaction = $this->repository->findForUpdate($id);

            if ($transaction === null) {
                abort(404);
            }

            // 2. Transaksi harus sudah posted.
            if ($transaction->status !== 'posted') {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSACTION_NOT_POSTED',
                    status: 422,
                );
            }

            // 3. Transaksi harus memiliki jurnal asal.
            if ($transaction->journal_entry_id === null) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSACTION_JOURNAL_INVALID',
                    status: 422,
                );
            }

            // 4. Ambil dan kunci jurnal asal beserta detailnya.
            $originalJournal = $this->repository
                ->findJournalEntryForUpdate(
                    (int) $transaction->journal_entry_id
                );

            if (
                $originalJournal === null ||
                $originalJournal->status !== 'posted'
            ) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSACTION_JOURNAL_INVALID',
                    status: 422,
                );
            }

            // Ini penting agar sebuah transaksi tidak bisa membalik jurnal milik transaksi lain.
            if (
                $originalJournal->source_type !== 'cash_bank_transaction' ||
                (int) $originalJournal->source_id !== (int) $transaction->id
            ) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSACTION_JOURNAL_INVALID',
                    status: 422,
                );
            }

            // 5. Pastikan jurnal asal belum pernah dibalik.
            if ($originalJournal->reversal !== null) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSACTION_ALREADY_REVERSED',
                    status: 422,
                );
            }

            // 6. Pastikan jurnal asal memiliki detail.
            if ($originalJournal->lines->isEmpty()) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSACTION_JOURNAL_INVALID',
                    status: 422,
                );
            }

            // 7. Tanggal reversal mengikuti tanggal sistem aplikasi.
            $reversalDate = now()->toDateString();

            // 8. Tentukan Accounting Period berdasarkan tanggal reversal.
            $period = $this->resolveAccountingPeriod($reversalDate);

            // 9. Siapkan Journal Lines dengan posisi debit dan kredit
            //    yang dibalik dari jurnal asal.

            // memastikan jurnal asal mempunyai nilai debit dan kredit yang valid sebelum membuat jurnal pembalik.
            foreach ($originalJournal->lines as $line) {
                $debit = (float) $line->debit;
                $credit = (float) $line->credit;

                if (
                    $debit < 0 ||
                    $credit < 0 ||
                    ($debit > 0 && $credit > 0) ||
                    ($debit == 0 && $credit == 0)
                ) {
                    throw new BusinessException(
                        errorCode: 'CASH_BANK_TRANSACTION_JOURNAL_INVALID',
                        status: 422,
                    );
                }
            }

            // validasi keseimbangan jurnal asal
            $totalOriginalDebit = (float) $originalJournal->lines->sum('debit');
            $totalOriginalCredit = (float) $originalJournal->lines->sum('credit');

            if (
                round($totalOriginalDebit, 2) !==
                round($totalOriginalCredit, 2)
            ) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSACTION_JOURNAL_INVALID',
                    status: 422,
                );
            }

            $reversalLines = $originalJournal->lines
                ->map(function ($line) {
                    return [
                        'account_id' => (int) $line->account_id,
                        'description' => $line->description,
                        'debit' => number_format(
                            (float) $line->credit,
                            2,
                            '.',
                            ''
                        ),
                        'credit' => number_format(
                            (float) $line->debit,
                            2,
                            '.',
                            ''
                        ),
                    ];
                })
                ->values()
                ->all();

            // 10. Buat nomor jurnal pembalik.
            $journalNumber = $this->documentSequenceService
                ->nextDocumentNumber('JE', $reversalDate);

            $postedBy = (int) auth('api')->id();

            // 11. Buat Journal Entry pembalik.
            $reversalJournal = $this->repository->createJournalEntry([
                'journal_number' => $journalNumber,
                'journal_date' => $reversalDate,
                'accounting_period_id' => $period->id,
                'source_type' => 'cash_bank_transaction_reversal',
                'source_id' => $transaction->id,
                'description' => 'Reversal '.$originalJournal->journal_number,
                'status' => 'posted',
                'reversal_of_id' => $originalJournal->id,
                'posted_at' => now(),
                'posted_by' => $postedBy,
            ]);

            // 12. Simpan Journal Lines pembalik.
            $this->repository->createJournalLines(
                $reversalJournal,
                $reversalLines
            );

            // 13. Validasi keseimbangan jurnal pembalik.
            $totalDebit = (float) $reversalJournal->lines()->sum('debit');
            $totalCredit = (float) $reversalJournal->lines()->sum('credit');

            if (round($totalDebit, 2) !== round($totalCredit, 2)) {
                throw new RuntimeException(
                    'Journal Reversal tidak seimbang. Reversal dibatalkan.'
                );
            }

            // 14. Tandai jurnal asal dan transaksi sebagai reversed.
            return $this->repository->markAsReversed(
                $transaction,
                $originalJournal
            );
        }, 5);
    }

    /**
     * Normalisasi data transaksi.
     */
    private function normalizeData(array $data): array
    {
        $data['transaction_type'] = strtolower(
            trim($data['transaction_type'])
        );

        $data['transaction_date'] = trim(
            $data['transaction_date']
        );

        $data['cash_bank_account_id'] = (int) $data['cash_bank_account_id'];
        $data['contra_account_id'] = (int) $data['contra_account_id'];
        $data['amount'] = round((float) $data['amount'], 2);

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

        // Field berikut tidak boleh ditentukan oleh frontend.
        unset(
            $data['document_number'],
            $data['accounting_period_id'],
            $data['status'],
            $data['journal_entry_id'],
            $data['posted_at'],
            $data['posted_by']
        );

        if ($data['amount'] <= 0) {
            throw new BusinessException(
                errorCode: 'CASH_BANK_TRANSACTION_AMOUNT_INVALID',
                status: 422,
            );
        }

        return $data;
    }

    /**
     * Validasi jenis transaksi.
     */
    private function validateTransactionType(string $transactionType): void
    {
        if (! in_array($transactionType, [
            'cash_in',
            'cash_out',
            'bank_in',
            'bank_out',
        ], true)) {
            throw new BusinessException(
                errorCode: 'CASH_BANK_TRANSACTION_TYPE_INVALID',
                status: 422,
            );
        }
    }

    /**
     * Validasi akun kas/bank dan kesesuaian kategorinya.
     */
    private function validateCashBankAccount(
        int $cashBankAccountId,
        string $transactionType
    ): CashBankAccount {
        $account = CashBankAccount::query()
            ->with('account')
            ->lockForUpdate()
            ->find($cashBankAccountId);

        $expectedCategory = str_starts_with(
            $transactionType,
            'cash_'
        ) ? 'cash' : 'bank';

        if (
            $account === null ||
            ! $account->is_active ||
            $account->account === null ||
            ! $account->account->is_active ||
            $account->account_category !== $expectedCategory
        ) {
            throw new BusinessException(
                errorCode: 'CASH_BANK_TRANSACTION_ACCOUNT_INVALID',
                status: 422,
            );
        }

        return $account;
    }

    /**
     * Validasi akun lawan transaksi.
     * Hanya COA aktif level 4 yang boleh digunakan.
     */
    private function validateContraAccount(
        int $accountId,
        int $cashBankAccountAccountId
    ): Account {
        $account = Account::query()
            ->lockForUpdate()
            ->find($accountId);

        if (
            $account === null ||
            ! $account->is_active ||
            Account::getAccountCodeLevel($account->code) !== 4 ||
            $account->id === $cashBankAccountAccountId
        ) {
            throw new BusinessException(
                errorCode: 'CASH_BANK_TRANSACTION_CONTRA_ACCOUNT_INVALID',
                status: 422,
            );
        }

        return $account;
    }

    /**
     * Menentukan periode akuntansi berdasarkan tanggal transaksi.
     */
    private function resolveAccountingPeriod(
        string $transactionDate
    ): AccountingPeriod {
        $periods = AccountingPeriod::query()
            ->whereDate('start_date', '<=', $transactionDate)
            ->whereDate('end_date', '>=', $transactionDate)
            ->lockForUpdate()
            ->get();

        // Tidak boleh ada lebih dari satu periode yang mencakup tanggal ini.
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
     * Memetakan jenis transaksi ke prefix nomor dokumen.
     */
    private function resolveDocumentType(string $transactionType): string
    {
        return match ($transactionType) {
            'cash_in' => 'CI',
            'cash_out' => 'CO',
            'bank_in' => 'BI',
            'bank_out' => 'BO',
            default => throw new BusinessException(
                errorCode: 'CASH_BANK_TRANSACTION_TYPE_INVALID',
                status: 422,
            ),
        };
    }

    /**
     * Memastikan transaksi hanya dapat diubah atau dihapus saat draft.
     */
    private function ensureDraft(CashBankTransaction $transaction): void
    {
        if ($transaction->status !== 'draft') {
            throw new BusinessException(
                errorCode: 'CASH_BANK_TRANSACTION_NOT_DRAFT',
                status: 422,
            );
        }
    }

    public function restore(int $id): CashBankTransaction
    {
        return DB::transaction(function () use ($id) {
            $transaction = $this->repository->findTrashedForUpdate($id);

            if ($transaction === null) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSACTION_NOT_TRASHED',
                    status: 404,
                );
            }

            $this->ensureDraft($transaction);

            // Pastikan transaksi yang dipulihkan belum memiliki jurnal.
            if ($transaction->journal_entry_id !== null) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSACTION_HAS_JOURNAL',
                    status: 422,
                );
            }

            return $this->repository->restore($transaction);
        });
    }

    public function forceDelete(int $id): void
    {
        DB::transaction(function () use ($id) {
            // 1. Ambil transaksi yang sudah di-soft delete
            //    sekaligus mengunci record.
            $transaction = $this->repository->findTrashedForUpdate($id);

            if ($transaction === null) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSACTION_NOT_TRASHED',
                    status: 404,
                );
            }

            // 2. Pastikan transaksi masih draft.
            $this->ensureDraft($transaction);

            // 3. Transaksi yang memiliki jurnal tidak boleh dihapus permanen.
            if ($transaction->journal_entry_id !== null) {
                throw new BusinessException(
                    errorCode: 'CASH_BANK_TRANSACTION_HAS_JOURNAL',
                    status: 422,
                );
            }

            // 4. Ambil snapshot sebelum data transaksi dihapus.
            $snapshot = $transaction->getAttributes();

            // 5. Simpan audit log.
            $this->repository->createForceDeleteAuditLog([
                'cash_bank_transaction_id' => $transaction->id,
                'document_number' => $transaction->document_number,
                'action' => 'force_deleted',
                'actor_id' => auth('api')->id(),
                'before_data' => $snapshot,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'created_at' => now(),
            ]);

            // 6. Hapus transaksi secara permanen.
            $deleted = $this->repository->forceDelete($transaction);

            // 7. Pastikan penghapusan benar-benar berhasil.
            if (! $deleted) {
                throw new RuntimeException(
                    'Gagal menghapus permanen transaksi Cash Bank.'
                );
            }
        }, 5);
    }
}
