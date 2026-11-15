<?php

declare(strict_types=1);

namespace App\Repositories\CashManagement;

use App\Models\CashBankTransaction;
use App\Models\CashBankTransactionAuditLog;
use App\Models\JournalEntry;
use App\Repositories\CashManagement\Contracts\CashBankTransactionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use RuntimeException;

class CashBankTransactionRepository implements CashBankTransactionRepositoryInterface
{
    /**
     * Relasi yang digunakan pada daftar dan detail transaksi.
     */
    private function relations(): array
    {
        return [
            'cashBankAccount.account',
            'contraAccount',
            'accountingPeriod',
            'journalEntry',
        ];
    }

    /**
     * Menampilkan daftar transaksi dengan filter.
     */
    public function paginate(
        int $perPage = 15,
        ?string $search = null,
        ?string $transactionType = null,
        ?string $status = null
    ): LengthAwarePaginator {
        return CashBankTransaction::query()
            ->with($this->relations())
            ->when($search, function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('document_number', 'like', "%{$search}%")
                        ->orWhere('reference_number', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('cashBankAccount', function ($accountQuery) use ($search) {
                            $accountQuery
                                ->where('code', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('contraAccount', function ($accountQuery) use ($search) {
                            $accountQuery
                                ->where('code', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when(
                $transactionType,
                fn ($query) => $query->where(
                    'transaction_type',
                    $transactionType
                )
            )
            ->when(
                $status,
                fn ($query) => $query->where('status', $status)
            )
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * Mencari transaksi berdasarkan ID.
     */
    public function findById(int $id): ?CashBankTransaction
    {
        return CashBankTransaction::query()
            ->with($this->relations())
            ->find($id);
    }

    /**
     * Mengambil transaksi dengan row lock.
     */
    public function findForUpdate(int $id): ?CashBankTransaction
    {
        return CashBankTransaction::query()
            ->with($this->relations())
            ->lockForUpdate()
            ->find($id);
    }

    /**
     * Menyimpan transaksi baru.
     */
    public function create(array $data): CashBankTransaction
    {
        $transaction = CashBankTransaction::query()->create($data);

        return $transaction->refresh()->load($this->relations());
    }

    /**
     * Memperbarui transaksi.
     */
    public function update(
        CashBankTransaction $transaction,
        array $data
    ): CashBankTransaction {
        $transaction->update($data);

        return $transaction->refresh()->load($this->relations());
    }

    /**
     * Menghapus transaksi draft.
     */
    public function delete(CashBankTransaction $transaction): bool
    {
        return (bool) $transaction->delete();
    }

    /**
     * Menampilkan daftar transaksi yang sudah di-soft-delete.
     */
    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null,
        ?string $transactionType = null
    ): LengthAwarePaginator {
        return CashBankTransaction::onlyTrashed()
            ->with($this->relations())
            ->when($search, function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('document_number', 'like', "%{$search}%")
                        ->orWhere('reference_number', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when(
                $transactionType,
                fn ($query) => $query->where(
                    'transaction_type',
                    $transactionType
                )
            )
            ->orderByDesc('deleted_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function findTrashedForUpdate(int $id): ?CashBankTransaction
    {
        return CashBankTransaction::withTrashed()
            ->onlyTrashed()
            ->with($this->relations())
            ->lockForUpdate()
            ->find($id);
    }

    public function restore(CashBankTransaction $transaction): CashBankTransaction
    {
        $transaction->restore();

        return $transaction->refresh()->load($this->relations());
    }

    public function forceDelete(CashBankTransaction $transaction): bool
    {
        return (bool) $transaction->forceDelete();
        // throw new RuntimeException(
        //     'SIMULASI: Penghapusan permanen gagal.'
        // );
    }

    public function createForceDeleteAuditLog(array $data): void
    {
        CashBankTransactionAuditLog::query()->create($data);
    }

    /**
     * Membuat Journal Entry.
     */
    public function createJournalEntry(array $data): JournalEntry
    {
        return JournalEntry::query()->create($data);
    }

    /**
     * Membuat Journal Lines untuk Journal Entry.
     */
    public function createJournalLines(
        JournalEntry $journalEntry,
        array $lines
    ): void {
        $journalEntry->lines()->createMany($lines);
    }

    /**
     * Mengambil Journal Entry beserta lines dan reversal
     * sekaligus mengunci record jurnal asal.
     */
    public function findJournalEntryForUpdate(int $id): ?JournalEntry
    {
        return JournalEntry::query()
            ->with(['lines', 'reversal'])
            ->lockForUpdate()
            ->find($id);
    }

    /**
     * Mengubah status transaksi dan jurnal asal menjadi reversed.
     */
    public function markAsReversed(
        CashBankTransaction $transaction,
        JournalEntry $originalJournal
    ): CashBankTransaction {
        $originalJournal->update([
            'status' => 'reversed',
        ]);

        $transaction->update([
            'status' => 'reversed',
        ]);

        return $transaction->refresh()->load($this->relations());
    }

    /**
     * Mengubah transaksi menjadi posted dan menghubungkannya
     * dengan Journal Entry yang terbentuk.
     */
    public function markAsPosted(
        CashBankTransaction $transaction,
        int $journalEntryId,
        int $postedBy
    ): CashBankTransaction {
        $transaction->update([
            'status' => 'posted',
            'journal_entry_id' => $journalEntryId,
            'posted_at' => now(),
            'posted_by' => $postedBy,
        ]);

        return $transaction->refresh()->load($this->relations());
    }
}
