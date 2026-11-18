<?php

declare(strict_types=1);

namespace App\Services\CashManagement\Contracts;

use App\Models\CashBankTransfer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CashBankTransferServiceInterface
{
    /**
     * Get paginated active cash bank transfers.
     */
    public function paginate(
        int $perPage = 15,
        ?string $search = null,
        ?string $status = null
    ): LengthAwarePaginator;

    /**
     * Get paginated trashed cash bank transfers.
     */
    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator;

    /**
     * Find cash bank transfer by ID.
     */
    public function findById(int $id): CashBankTransfer;

    /**
     * Create a new cash bank transfer in draft status.
     */
    public function create(array $data): CashBankTransfer;

    /**
     * Update an existing draft cash bank transfer.
     */
    public function update(
        int $id,
        array $data
    ): CashBankTransfer;

    /**
     * Soft delete a draft cash bank transfer.
     */
    public function delete(int $id): void;

    /**
     * Restore a trashed cash bank transfer.
     */
    public function restore(int $id): CashBankTransfer;

    /**
     * Permanently delete a trashed cash bank transfer.
     */
    public function forceDelete(int $id): void;

    /**
     * Post cash bank transfer to General Ledger.
     */
    public function post(int $id): CashBankTransfer;

    /**
     * Reverse a posted cash bank transfer.
     */
    public function reverse(int $id): CashBankTransfer;
}
