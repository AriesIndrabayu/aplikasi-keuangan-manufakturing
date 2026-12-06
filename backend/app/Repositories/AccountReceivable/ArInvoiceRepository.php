<?php

declare(strict_types=1);

namespace App\Repositories\AccountReceivable;

use App\Models\AccountReceivable\ArInvoice;
use App\Repositories\AccountReceivable\Contracts\ArInvoiceRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ArInvoiceRepository implements ArInvoiceRepositoryInterface
{
    public function paginate(array $filters): LengthAwarePaginator
    {
        return ArInvoice::query()
            ->with('customer')
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($customerQuery) use ($search) {
                            $customerQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) => $query->where('status', $status)
            )
            ->when(
                $filters['customer_id'] ?? null,
                fn ($query, $customerId) => $query->where('customer_id', $customerId)
            )
            ->when(
                $filters['date_from'] ?? null,
                fn ($query, $date) => $query->whereDate('invoice_date', '>=', $date)
            )
            ->when(
                $filters['date_to'] ?? null,
                fn ($query, $date) => $query->whereDate('invoice_date', '<=', $date)
            )
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15);
    }

    public function findById(int $id): ?ArInvoice
    {
        return ArInvoice::query()
            ->with(['customer', 'details'])
            ->find($id);
    }

    public function findForUpdate(int $id): ?ArInvoice
    {
        return ArInvoice::query()
            ->with('details')
            ->lockForUpdate()
            ->find($id);
    }

    public function create(array $data, array $details): ArInvoice
    {
        $invoice = ArInvoice::query()->create($data);
        $invoice->details()->createMany($details);

        return $invoice->refresh()->load(['customer', 'details']);
    }

    public function update(
        ArInvoice $invoice,
        array $data,
        array $details
    ): ArInvoice {
        $invoice->update($data);

        $invoice->details()->delete();
        $invoice->details()->createMany($details);

        return $invoice->refresh()->load(['customer', 'details']);
    }

    public function delete(ArInvoice $invoice): bool
    {
        return (bool) $invoice->delete();
    }
}
