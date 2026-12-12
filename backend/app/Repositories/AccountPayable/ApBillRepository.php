<?php

declare(strict_types=1);

namespace App\Repositories\AccountPayable;

use App\Models\AccountPayable\ApBill;
use App\Repositories\AccountPayable\Contracts\ApBillRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ApBillRepository implements ApBillRepositoryInterface
{
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        return ApBill::query()
            ->with('vendor')
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('bill_number', 'like', "%{$search}%")
                        ->orWhereHas('vendor', function ($vendorQuery) use ($search) {
                            $vendorQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) => $query->where('status', $status)
            )
            ->when(
                $filters['vendor_id'] ?? null,
                fn ($query, $vendorId) => $query->where('vendor_id', $vendorId)
            )
            ->when(
                $filters['date_from'] ?? null,
                fn ($query, $date) => $query->whereDate('bill_date', '>=', $date)
            )
            ->when(
                $filters['date_to'] ?? null,
                fn ($query, $date) => $query->whereDate('bill_date', '<=', $date)
            )
            ->orderByDesc('bill_date')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15);
    }

    public function findById(int $id): ?ApBill
    {
        return ApBill::query()
            ->with(['vendor', 'details.account'])
            ->find($id);
    }

    public function findForUpdate(int $id): ?ApBill
    {
        return ApBill::query()
            ->with('details.account')
            ->lockForUpdate()
            ->find($id);
    }

    public function create(array $data, array $details): ApBill
    {
        $bill = ApBill::query()->create($data);

        $bill->details()->createMany($details);

        return $bill->refresh()->load(['vendor', 'details.account']);
    }

    public function update(
        ApBill $bill,
        array $data,
        array $details
    ): ApBill {
        $bill->update($data);

        $bill->details()->delete();
        $bill->details()->createMany($details);

        return $bill->refresh()->load(['vendor', 'details.account']);
    }

    public function delete(ApBill $bill): bool
    {
        return (bool) $bill->delete();
    }
}
