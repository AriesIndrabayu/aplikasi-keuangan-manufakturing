<?php

declare(strict_types=1);

namespace App\Services\Master;

use App\Models\TaxCode;
use App\Repositories\Master\TaxCodeRepository;
use App\Services\Master\Contracts\TaxCodeServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaxCodeService implements TaxCodeServiceInterface
{
    public function __construct(
        private readonly TaxCodeRepository $repository,
    ) {}

    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        return $this->repository->paginate($perPage, $this->normalizeSearch($search));
    }

    public function findById(int $id): ?TaxCode
    {
        return $this->repository->findById($id);
    }

    public function create(array $data): TaxCode
    {
        return DB::transaction(function () use ($data) {
            return $this->repository->create($this->normalizeData($data));
        });
    }

    public function update(TaxCode $taxCode, array $data): TaxCode
    {
        return DB::transaction(function () use ($taxCode, $data) {
            $lockedTaxCode = TaxCode::query()
                ->lockForUpdate()
                ->findOrFail($taxCode->id);

            return $this->repository->update(
                $lockedTaxCode,
                $this->normalizeData($data)
            );
        });
    }

    private function normalizeData(array $data): array
    {
        $data['code'] = strtoupper(trim((string) $data['code']));
        $data['name'] = trim((string) $data['name']);
        $data['tax_type'] = trim((string) $data['tax_type']);

        if (array_key_exists('description', $data)) {
            $description = trim((string) ($data['description'] ?? ''));
            $data['description'] = $description !== '' ? $description : null;
        }

        // Keep rate as a decimal value; the model casts it to decimal:4.
        return $data;
    }

    private function normalizeSearch(?string $search): ?string
    {
        $search = trim((string) $search);

        return $search !== '' ? $search : null;
    }

    public function delete(TaxCode $taxCode): bool
    {
        return DB::transaction(function () use ($taxCode) {
            $lockedTaxCode = TaxCode::query()
                ->lockForUpdate()
                ->findOrFail($taxCode->id);

            // DB table checks intentionally include soft-deleted records too.
            $isUsedByVendor = DB::table('vendors')
                ->where('tax_code_id', $lockedTaxCode->id)
                ->exists();

            $isUsedByCustomer = DB::table('customers')
                ->where('tax_code_id', $lockedTaxCode->id)
                ->exists();

            if ($isUsedByVendor || $isUsedByCustomer) {
                throw ValidationException::withMessages([
                    'tax_code' => [
                        'Tax Code tidak dapat dihapus karena masih digunakan oleh Vendor atau Customer.',
                    ],
                ]);
            }

            return $this->repository->delete($lockedTaxCode);
        });
    }

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        return $this->repository->paginateTrashed(
            $perPage,
            $this->normalizeSearch($search)
        );
    }

    public function findTrashedById(int $id): ?TaxCode
    {
        return $this->repository->findTrashedById($id);
    }

    public function restore(TaxCode $taxCode): bool
    {
        return DB::transaction(function () use ($taxCode) {
            $lockedTaxCode = TaxCode::onlyTrashed()
                ->lockForUpdate()
                ->findOrFail($taxCode->id);

            return $this->repository->restore($lockedTaxCode);
        });
    }

    public function forceDelete(TaxCode $taxCode): bool
    {
        return DB::transaction(function () use ($taxCode) {
            $lockedTaxCode = TaxCode::onlyTrashed()
                ->lockForUpdate()
                ->findOrFail($taxCode->id);

            // FK vendors.tax_code_id and customers.tax_code_id must use
            // ON DELETE SET NULL, as defined in the supplied table schema.
            return $this->repository->forceDelete($lockedTaxCode);
        });
    }
}
