<?php

declare(strict_types=1);

namespace App\Services\AccountReceivable;

use App\Exceptions\Api\BusinessException;
use App\Models\AccountReceivable\ArInvoice;
use App\Models\Customer;
use App\Repositories\AccountReceivable\Contracts\ArInvoiceRepositoryInterface;
use App\Services\AccountReceivable\Contracts\ArInvoiceServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ArInvoiceService implements ArInvoiceServiceInterface
{
    public function __construct(
        private readonly ArInvoiceRepositoryInterface $repository,
        private readonly ArPostingService $postingService,
    ) {}

    public function paginate(array $filters): LengthAwarePaginator
    {
        $filters['per_page'] = max(1, min((int) ($filters['per_page'] ?? 15), 100));

        return $this->repository->paginate($filters);
    }

    public function findById(int $id): ArInvoice
    {
        $invoice = $this->repository->findById($id);

        abort_if($invoice === null, 404);

        return $invoice;
    }

    public function create(array $data, int $userId): ArInvoice
    {
        return DB::transaction(function () use ($data, $userId) {
            $details = $this->normalizeDetails($data['details']);
            $totals = $this->calculateTotals($details);

            unset($data['details']);

            $data = array_merge($data, $totals, [
                'status' => 'draft',
                'created_by' => $userId,
            ]);

            $this->ensureCustomerExists((int) $data['customer_id']);

            return $this->repository->create($data, $details);
        }, 5);
    }

    public function update(int $id, array $data): ArInvoice
    {
        return DB::transaction(function () use ($id, $data) {
            $invoice = $this->repository->findForUpdate($id);

            abort_if($invoice === null, 404);
            $this->ensureDraft($invoice);

            $details = $this->normalizeDetails($data['details']);
            $totals = $this->calculateTotals($details);

            unset($data['details']);

            return $this->repository->update(
                $invoice,
                array_merge($data, $totals),
                $details
            );
        }, 5);
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $invoice = $this->repository->findForUpdate($id);

            abort_if($invoice === null, 404);
            $this->ensureDraft($invoice);

            return $this->repository->delete($invoice);
        }, 5);
    }

    public function post(int $id, int $userId): ArInvoice
    {
        return $this->postingService->postInvoice($id, $userId);
    }

    private function normalizeDetails(array $details): array
    {
        return collect($details)
            ->values()
            ->map(function (array $detail, int $index) {
                $quantity = (float) $detail['quantity'];
                $unitPrice = (float) $detail['unit_price'];
                $discount = (float) ($detail['discount_amount'] ?? 0);
                $tax = (float) ($detail['tax_amount'] ?? 0);

                return [
                    'line_number' => $index + 1,
                    'description' => trim($detail['description']),
                    'quantity' => $quantity,
                    'unit' => $detail['unit'] ?? null,
                    'unit_price' => $unitPrice,
                    'discount_amount' => $discount,
                    'tax_amount' => $tax,
                    'line_total' => round(($quantity * $unitPrice) - $discount + $tax, 2),
                ];
            })
            ->all();
    }

    private function calculateTotals(array $details): array
    {
        $subtotal = 0;
        $discount = 0;
        $tax = 0;
        $total = 0;

        foreach ($details as $detail) {
            $subtotal += $detail['quantity'] * $detail['unit_price'];
            $discount += $detail['discount_amount'];
            $tax += $detail['tax_amount'];
            $total += $detail['line_total'];
        }

        return [
            'subtotal' => round($subtotal, 2),
            'discount_amount' => round($discount, 2),
            'tax_amount' => round($tax, 2),
            'total_amount' => round($total, 2),
        ];
    }

    private function ensureDraft(ArInvoice $invoice): void
    {
        if ($invoice->status !== 'draft') {
            throw new BusinessException(
                errorCode: 'AR_DOCUMENT_NOT_DRAFT',
                status: 422,
            );
        }
    }

    private function ensureCustomerExists(int $customerId): void
    {
        if (! Customer::query()->whereKey($customerId)->exists()) {
            throw new BusinessException(
                errorCode: 'CUSTOMER_NOT_FOUND',
                status: 422,
                replacements: [
                    'customer_id' => $customerId,
                ],
            );
        }
    }
}
