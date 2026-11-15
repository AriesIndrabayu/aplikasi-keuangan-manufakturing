<?php

declare(strict_types=1);

namespace App\Repositories\CashManagement\Contracts;

use App\Models\CashBankTransaction;
use App\Models\JournalEntry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CashBankTransactionRepositoryInterface
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null,
        ?string $transactionType = null,
        ?string $status = null
    ): LengthAwarePaginator;

    public function findById(int $id): ?CashBankTransaction;

    public function findForUpdate(int $id): ?CashBankTransaction;

    public function create(array $data): CashBankTransaction;

    public function update(
        CashBankTransaction $transaction,
        array $data
    ): CashBankTransaction;

    public function delete(CashBankTransaction $transaction): bool;

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null,
        ?string $transactionType = null
    ): LengthAwarePaginator;

    public function findTrashedForUpdate(int $id): ?CashBankTransaction;

    public function restore(CashBankTransaction $transaction): CashBankTransaction;

    public function forceDelete(CashBankTransaction $transaction): bool;

    public function createForceDeleteAuditLog(array $data): void;

    public function createJournalEntry(array $data): JournalEntry;

    public function createJournalLines(
        JournalEntry $journalEntry,
        array $lines
    ): void;

    public function findJournalEntryForUpdate(int $id): ?JournalEntry;

    public function markAsReversed(
        CashBankTransaction $transaction,
        JournalEntry $originalJournal
    ): CashBankTransaction;

    public function markAsPosted(
        CashBankTransaction $transaction,
        int $journalEntryId,
        int $postedBy
    ): CashBankTransaction;
}
