<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Models\TaxCode;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TaxCodeRepository
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return TaxCode::query()
            ->when($search, function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('tax_type', 'like', "%{$search}%");
                });
            })
            ->orderBy('code')
            ->paginate($perPage);
    }

    public function findById(int $id): ?TaxCode
    {
        return TaxCode::query()->find($id);
    }

    public function create(array $data): TaxCode
    {
        $taxCode = TaxCode::query()->create($data);

        return $taxCode->refresh();
    }

    public function update(TaxCode $taxCode, array $data): TaxCode
    {
        $taxCode->update($data);

        return $taxCode->refresh();
    }

    public function delete(TaxCode $taxCode): bool
    {
        return (bool) $taxCode->delete();
    }

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return TaxCode::onlyTrashed()
            ->when($search, function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('tax_type', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('deleted_at')
            ->paginate($perPage);
    }

    public function findTrashedById(int $id): ?TaxCode
    {
        return TaxCode::onlyTrashed()->find($id);
    }

    public function restore(TaxCode $taxCode): bool
    {
        return (bool) $taxCode->restore();
    }

    public function forceDelete(TaxCode $taxCode): bool
    {
        return (bool) $taxCode->forceDelete();
    }
}
