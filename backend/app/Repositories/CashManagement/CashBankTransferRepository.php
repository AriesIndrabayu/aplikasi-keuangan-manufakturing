<?php

declare(strict_types=1);

namespace App\Repositories\CashManagement;

use App\Models\CashBankTransfer;
use App\Models\JournalEntry;
use App\Repositories\CashManagement\Contracts\CashBankTransferRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CashBankTransferRepository implements CashBankTransferRepositoryInterface
{
    /**
     * Relasi yang digunakan pada daftar dan detail transfer.
     */
    private function relations(): array
    {
        return [
            'sourceAccount.account',
            'destinationAccount.account',
            'accountingPeriod',
            'journalEntry.reversal',
            'postedBy',
        ];
    }

    /**
     * Menampilkan daftar transfer aktif dengan filter.
     */
    public function paginate(
        int $perPage = 15,
        ?string $search = null,
        ?string $status = null
    ): LengthAwarePaginator {
        return CashBankTransfer::query()
            ->with($this->relations())
            ->when($search, function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('document_number', 'like', "%{$search}%")
                        ->orWhere('reference_number', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('sourceAccount', function ($accountQuery) use ($search) {
                            $accountQuery
                                ->where('code', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('destinationAccount', function ($accountQuery) use ($search) {
                            $accountQuery
                                ->where('code', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when(
                $status,
                fn ($query) => $query->where('status', $status)
            )
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * Menampilkan daftar transfer yang sudah dihapus sementara.
     */
    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return CashBankTransfer::onlyTrashed()
            ->with($this->relations())
            ->when($search, function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('document_number', 'like', "%{$search}%")
                        ->orWhere('reference_number', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('sourceAccount', function ($accountQuery) use ($search) {
                            $accountQuery
                                ->where('code', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('destinationAccount', function ($accountQuery) use ($search) {
                            $accountQuery
                                ->where('code', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * Mencari transfer berdasarkan ID.
     */
    public function findById(int $id): ?CashBankTransfer
    {
        return CashBankTransfer::query()
            ->with($this->relations())
            ->find($id);
    }

    /**
     * Mengambil transfer dengan row lock.
     */
    public function findForUpdate(int $id): ?CashBankTransfer
    {
        return CashBankTransfer::query()
            ->with($this->relations())
            ->lockForUpdate()
            ->find($id);
    }

    /**
     * Mengambil transfer terhapus dengan row lock.
     */
    public function findTrashedForUpdate(int $id): ?CashBankTransfer
    {
        return CashBankTransfer::onlyTrashed()
            ->with($this->relations())
            ->lockForUpdate()
            ->find($id);
    }

    /**
     * Menyimpan transfer baru.
     */
    public function create(array $data): CashBankTransfer
    {
        $transfer = new CashBankTransfer;

        // Data sudah divalidasi dan dikendalikan oleh Service.
        // forceFill digunakan agar field server-controlled ikut tersimpan.
        $transfer->forceFill($data);

        $transfer->save();

        return $transfer->refresh()->load($this->relations());
    }

    /**
     * Memperbarui transfer.
     */
    public function update(
        CashBankTransfer $transfer,
        array $data
    ): CashBankTransfer {
        $transfer->update($data);

        return $transfer->refresh()->load($this->relations());
    }

    /**
     * Menghapus transfer secara soft delete.
     */
    public function delete(CashBankTransfer $transfer): bool
    {
        return (bool) $transfer->delete();
    }

    /**
     * Memulihkan transfer yang sudah dihapus.
     */
    public function restore(
        CashBankTransfer $transfer
    ): CashBankTransfer {
        $transfer->restore();

        return $transfer->refresh()->load($this->relations());
    }

    /**
     * Menghapus transfer secara permanen.
     */
    public function forceDelete(CashBankTransfer $transfer): bool
    {
        return (bool) $transfer->forceDelete();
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
     * Mengubah transfer menjadi posted dan menghubungkan jurnal.
     */
    public function markAsPosted(
        CashBankTransfer $transfer,
        int $journalEntryId,
        int $postedBy
    ): CashBankTransfer {
        $transfer->forceFill([
            'status' => 'posted',
            'journal_entry_id' => $journalEntryId,
            'posted_at' => now(),
            'posted_by' => $postedBy,
        ]);

        $transfer->save();

        return $transfer->refresh()->load($this->relations());
    }

    /**
     * Mengubah jurnal asal dan transfer menjadi reversed.
     */
    public function markAsReversed(
        CashBankTransfer $transfer,
        JournalEntry $originalJournal
    ): CashBankTransfer {
        $originalJournal->update([
            'status' => 'reversed',
        ]);

        $transfer->forceFill([
            'status' => 'reversed',
        ]);

        $transfer->save();

        return $transfer->refresh()->load($this->relations());
    }
}
