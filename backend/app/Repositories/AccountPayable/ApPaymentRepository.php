<?php

declare(strict_types=1);

namespace App\Repositories\AccountPayable;

use App\Models\AccountPayable\ApPayment;
use App\Repositories\AccountPayable\Contracts\ApPaymentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ApPaymentRepository implements ApPaymentRepositoryInterface
{
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        return ApPayment::query()
            ->with(['vendor', 'cashBankAccount'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('payment_number', 'like', "%{$search}%")
                        ->orWhere('reference_number', 'like', "%{$search}%")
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
                fn ($query, $date) => $query->whereDate('payment_date', '>=', $date)
            )
            ->when(
                $filters['date_to'] ?? null,
                fn ($query, $date) => $query->whereDate('payment_date', '<=', $date)
            )
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15);
    }

    public function findById(int $id): ?ApPayment
    {
        return ApPayment::query()
            ->with([
                'vendor',
                'cashBankAccount',
                'cashBankTransaction',
                'allocations.bill',
            ])
            ->find($id);
    }

    public function findForUpdate(int $id): ?ApPayment
    {
        return ApPayment::query()
            ->with('allocations.bill')
            ->lockForUpdate()
            ->find($id);
    }

    public function create(array $data): ApPayment
    {
        $payment = ApPayment::query()->create($data);

        return $payment->refresh()->load([
            'vendor',
            'cashBankAccount',
            'cashBankTransaction',
            'allocations.bill',
        ]);
    }

    public function update(
        ApPayment $payment,
        array $data
    ): ApPayment {
        $payment->update($data);

        return $payment->refresh()->load([
            'vendor',
            'cashBankAccount',
            'cashBankTransaction',
            'allocations.bill',
        ]);
    }

    public function delete(ApPayment $payment): bool
    {
        return (bool) $payment->delete();
    }
}
