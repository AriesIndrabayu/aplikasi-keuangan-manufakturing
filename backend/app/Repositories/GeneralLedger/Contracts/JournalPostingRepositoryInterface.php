<?php

declare(strict_types=1);

namespace App\Repositories\GeneralLedger\Contracts;

use App\Models\JournalEntry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface JournalPostingRepositoryInterface
{
    /**
     * Menampilkan daftar jurnal dengan pagination dan filter.
     */
    public function paginate(array $filters): LengthAwarePaginator;

    /**
     * Mengambil detail jurnal berdasarkan ID.
     */
    public function findById(int $id): ?JournalEntry;

    /**
     * Membuat Journal Entry dengan status draft.
     */
    public function createDraft(array $data): JournalEntry;

    /**
     * Menambahkan Journal Lines ke Journal Entry.
     */
    public function addLines(
        JournalEntry $journalEntry,
        array $lines
    ): void;

    /**
     * Mengambil Journal Entry beserta lines dan reversal
     * dengan mekanisme row locking.
     */
    public function findForUpdate(int $id): ?JournalEntry;

    /**
     * Mengubah status draft menjadi posted.
     */
    public function markAsPosted(
        JournalEntry $journalEntry,
        int $postedBy
    ): JournalEntry;

    /**
     * Mengubah status posted menjadi reversed.
     */
    public function markAsReversed(
        JournalEntry $journalEntry
    ): JournalEntry;
}
