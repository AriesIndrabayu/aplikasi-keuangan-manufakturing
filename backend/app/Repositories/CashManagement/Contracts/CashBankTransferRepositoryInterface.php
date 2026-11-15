<?php

declare(strict_types=1);

namespace App\Repositories\CashManagement\Contracts;

use App\Models\CashBankTransfer;
use App\Models\JournalEntry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CashBankTransferRepositoryInterface
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null,
        ?string $status = null
    ): LengthAwarePaginator;

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator;

    public function findById(int $id): ?CashBankTransfer;

    public function findForUpdate(int $id): ?CashBankTransfer;

    public function findTrashedForUpdate(int $id): ?CashBankTransfer;

    public function create(array $data): CashBankTransfer;

    public function update(
        CashBankTransfer $transfer,
        array $data
    ): CashBankTransfer;

    public function delete(CashBankTransfer $transfer): bool;

    public function restore(
        CashBankTransfer $transfer
    ): CashBankTransfer;

    public function forceDelete(CashBankTransfer $transfer): bool;

    public function createJournalEntry(array $data): JournalEntry;

    public function createJournalLines(
        JournalEntry $journalEntry,
        array $lines
    ): void;

    public function findJournalEntryForUpdate(int $id): ?JournalEntry;

    public function markAsPosted(
        CashBankTransfer $transfer,
        int $journalEntryId,
        int $postedBy
    ): CashBankTransfer;

    public function markAsReversed(
        CashBankTransfer $transfer,
        JournalEntry $originalJournal
    ): CashBankTransfer;
}
