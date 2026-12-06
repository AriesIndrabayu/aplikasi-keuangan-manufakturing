<?php

namespace App\Repositories\AccountReceivable;

use App\Models\AccountReceivable\ArReceipt;
use App\Repositories\AccountReceivable\Contracts\ArReceiptRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ArReceiptRepository implements ArReceiptRepositoryInterface
{
    public function paginate(
        int $perPage,
        array $filters = []
    ): LengthAwarePaginator {
        return ArReceipt::query()
            ->with(['customer', 'cashBankAccount', 'creator', 'poster'])
            ->when(
                $filters['search'] ?? null,
                function ($query, string $search) {
                    $query->where(function ($query) use ($search) {
                        $query
                            ->where('receipt_number', 'like', "%{$search}%")
                            ->orWhere('reference_number', 'like', "%{$search}%")
                            ->orWhereHas('customer', function ($customerQuery) use ($search) {
                                $customerQuery->where('name', 'like', "%{$search}%");
                            });
                    });
                }
            )
            ->when(
                $filters['customer_id'] ?? null,
                fn ($query, $customerId) => $query->where('customer_id', $customerId)
            )
            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) => $query->where('status', $status)
            )
            ->when(
                $filters['date_from'] ?? null,
                fn ($query, $date) => $query->whereDate('receipt_date', '>=', $date)
            )
            ->when(
                $filters['date_to'] ?? null,
                fn ($query, $date) => $query->whereDate('receipt_date', '<=', $date)
            )
            ->latest('receipt_date')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findById(int $id): ?ArReceipt
    {
        return ArReceipt::query()
            ->with([
                'customer',
                'cashBankAccount',
                'creator',
                'poster',
                'allocations.invoice',
            ])
            ->find($id);
    }

    public function create(array $data): ArReceipt
    {
        return ArReceipt::create($data);
    }

    public function update(ArReceipt $receipt, array $data): ArReceipt
    {
        $receipt->update($data);

        return $receipt->refresh()->load([
            'customer',
            'cashBankAccount',
            'creator',
            'poster',
            'allocations.invoice',
        ]);
    }

    public function delete(ArReceipt $receipt): void
    {
        $receipt->delete();
    }
}
