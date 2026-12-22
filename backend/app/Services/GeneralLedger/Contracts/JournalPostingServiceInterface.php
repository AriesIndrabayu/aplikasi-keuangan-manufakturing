<?php

declare(strict_types=1);

namespace App\Services\GeneralLedger\Contracts;

use App\Models\JournalEntry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface JournalPostingServiceInterface
{
    /**
     * Menampilkan daftar jurnal.
     */
    public function paginate(array $filters): LengthAwarePaginator;

    /**
     * Menampilkan detail jurnal.
     */
    public function findById(int $id): JournalEntry;

    /**
     * Membuat Journal Entry baru dengan status draft.
     */
    public function createDraft(array $data): JournalEntry;

    public function updateDraft(int $id, array $data): JournalEntry;

    public function deleteDraft(int $id, int $version): void;

    /**
     * Menambahkan Journal Lines ke Journal Entry draft.
     */
    public function addLines(
        int $journalEntryId,
        array $lines
    ): JournalEntry;

    /**
     * Memvalidasi keseimbangan debit dan kredit jurnal.
     */
    public function validateBalance(
        int $journalEntryId
    ): bool;

    /**
     * Memposting Journal Entry draft.
     */
    public function post(
        int $journalEntryId,
        int $postedBy
    ): JournalEntry;

    /**
     * Membuat jurnal reversal dan membalik status jurnal asal.
     */
    public function reverse(
        int $journalEntryId,
        int $postedBy,
        ?string $reversalSourceType = null,
        ?int $reversalSourceId = null
    ): JournalEntry;
}
