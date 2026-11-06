<?php

declare(strict_types=1);

namespace App\Services\Master;

use App\Models\Vendor;
use App\Repositories\Master\VendorRepository;
use App\Services\Master\Contracts\VendorServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class VendorService implements VendorServiceInterface
{
    public function __construct(
        private readonly VendorRepository $repository,
    ) {}

    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        return $this->repository->paginate($perPage, $search);
    }

    public function findById(int $id): ?Vendor
    {
        return $this->repository->findById($id);
    }

    public function create(array $data): Vendor
    {
        return DB::transaction(function () use ($data) {
            return $this->repository->create(
                $this->normalizeData($data)
            );
        });
    }

    public function update(Vendor $vendor, array $data): Vendor
    {
        return DB::transaction(function () use ($vendor, $data) {
            $vendor = Vendor::query()
                ->lockForUpdate()
                ->findOrFail($vendor->id);

            return $this->repository->update(
                $vendor,
                $this->normalizeData($data)
            );
        });
    }

    /**
     * Normalize optional text fields to null when blank.
     */
    private function normalizeData(array $data): array
    {
        if (array_key_exists('code', $data)) {
            $data['code'] = strtoupper(trim($data['code']));
        }

        if (array_key_exists('name', $data)) {
            $data['name'] = trim($data['name']);
        }

        if (array_key_exists('email', $data)) {
            $email = trim((string) ($data['email'] ?? ''));
            $data['email'] = $email === '' ? null : strtolower($email);
        }

        foreach (['tax_number', 'address', 'phone'] as $field) {
            if (array_key_exists($field, $data)) {
                $value = trim((string) ($data[$field] ?? ''));
                $data[$field] = $value === '' ? null : $value;
            }
        }

        if (array_key_exists('tax_code_id', $data) && $data['tax_code_id'] !== null) {
            $data['tax_code_id'] = (int) $data['tax_code_id'];
        }

        return $data;
    }

    public function delete(Vendor $vendor): bool
    {
        return $this->repository->delete($vendor);
    }

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        return $this->repository->paginateTrashed($perPage, $search);
    }

    public function findTrashedById(int $id): ?Vendor
    {
        return $this->repository->findTrashedById($id);
    }

    public function restore(Vendor $vendor): bool
    {
        return DB::transaction(function () use ($vendor) {
            $vendor = Vendor::onlyTrashed()
                ->lockForUpdate()
                ->findOrFail($vendor->id);

            return $this->repository->restore($vendor);
        });
    }

    public function forceDelete(Vendor $vendor): bool
    {
        return $this->repository->forceDelete($vendor);
    }
}
