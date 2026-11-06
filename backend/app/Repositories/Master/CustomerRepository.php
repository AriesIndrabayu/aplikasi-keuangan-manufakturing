<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Models\Customer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CustomerRepository
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return Customer::query()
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

    public function findById(int $id): ?Customer
    {
        return Customer::query()
            ->with('taxCode')
            ->find($id);
    }

    public function create(array $data): Customer
    {
        $customer = Customer::query()->create($data);

        return $customer->refresh()->load('taxCode');
    }

    public function update(Customer $customer, array $data): Customer
    {
        $customer->update($data);

        return $customer->refresh()->load('taxCode');
    }

    public function delete(Customer $customer): bool
    {
        return (bool) $customer->delete();
    }

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return Customer::onlyTrashed()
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

    public function findTrashedById(int $id): ?Customer
    {
        return Customer::onlyTrashed()
            ->with('taxCode')
            ->find($id);
    }

    public function restore(Customer $customer): bool
    {
        return (bool) $customer->restore();
    }

    public function forceDelete(Customer $customer): bool
    {
        return (bool) $customer->forceDelete();
    }
}
