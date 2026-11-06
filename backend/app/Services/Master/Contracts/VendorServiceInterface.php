<?php

declare(strict_types=1);

namespace App\Services\Master\Contracts;

use App\Models\Vendor;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface VendorServiceInterface
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator;

    public function findById(int $id): ?Vendor;

    public function create(array $data): Vendor;

    public function update(Vendor $vendor, array $data): Vendor;

    public function delete(Vendor $vendor): bool;

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator;

    public function findTrashedById(int $id): ?Vendor;

    public function restore(Vendor $vendor): bool;

    public function forceDelete(Vendor $vendor): bool;
}
