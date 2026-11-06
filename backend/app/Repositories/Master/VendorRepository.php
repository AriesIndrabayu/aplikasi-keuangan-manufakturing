<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Models\Vendor;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class VendorRepository
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return Vendor::query()
            ->with('taxCode')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('tax_number', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('taxCode', function ($taxCodeQuery) use ($search) {
                            $taxCodeQuery
                                ->where('code', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('code')
            ->paginate($perPage);
    }

    public function findById(int $id): ?Vendor
    {
        return Vendor::query()
            ->with('taxCode')
            ->find($id);
    }

    public function create(array $data): Vendor
    {
        $vendor = Vendor::query()->create($data);

        return $vendor->refresh()->load('taxCode');
    }

    public function update(Vendor $vendor, array $data): Vendor
    {
        $vendor->update($data);

        return $vendor->refresh()->load('taxCode');
    }

    public function delete(Vendor $vendor): bool
    {
        return (bool) $vendor->delete();
    }

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return Vendor::onlyTrashed()
            ->with('taxCode')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('tax_number', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('taxCode', function ($taxCodeQuery) use ($search) {
                            $taxCodeQuery
                                ->where('code', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('deleted_at')
            ->paginate($perPage);
    }

    public function findTrashedById(int $id): ?Vendor
    {
        return Vendor::onlyTrashed()
            ->with('taxCode')
            ->find($id);
    }

    public function restore(Vendor $vendor): bool
    {
        return (bool) $vendor->restore();
    }

    public function forceDelete(Vendor $vendor): bool
    {
        return (bool) $vendor->forceDelete();
    }
}
