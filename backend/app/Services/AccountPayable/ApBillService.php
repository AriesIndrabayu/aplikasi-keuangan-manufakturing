<?php

declare(strict_types=1);

namespace App\Services\AccountPayable;

use App\Exceptions\Api\BusinessException;
use App\Models\Account;
use App\Models\AccountPayable\ApBill;
use App\Models\Vendor;
use App\Repositories\AccountPayable\Contracts\ApBillRepositoryInterface;
use App\Services\AccountPayable\Contracts\ApBillServiceInterface;
use App\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ApBillService implements ApBillServiceInterface
{
    public function __construct(
        private readonly ApBillRepositoryInterface $repository,
        private readonly ApPostingService $postingService,
    ) {}

    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $filters['per_page'] = max(
            1,
            min((int) ($filters['per_page'] ?? 15), 100)
        );

        return $this->repository->paginate($filters);
    }

    public function findById(int $id): ApBill
    {
        $bill = $this->repository->findById($id);

        abort_if($bill === null, 404);

        return $bill;
    }

    public function create(array $data, int $userId): ApBill
    {
        return DB::transaction(function () use ($data, $userId) {
            $this->ensureVendorExists((int) $data['vendor_id']);

            $details = $this->normalizeDetails($data['details']);
            $totals = $this->calculateTotals($details);

            unset($data['details']);

            $data = array_merge($data, $totals, [
                'status' => 'draft',
                'created_by' => $userId,
            ]);

            return $this->repository->create($data, $details);
        }, 5);
    }

    public function update(int $id, array $data): ApBill
    {
        return DB::transaction(function () use ($id, $data) {
            $bill = $this->repository->findForUpdate($id);

            abort_if($bill === null, 404);

            $this->ensureDraft($bill);
            $this->ensureVendorExists((int) $data['vendor_id']);

            $details = $this->normalizeDetails($data['details']);
            $totals = $this->calculateTotals($details);

            unset($data['details']);

            return $this->repository->update(
                $bill,
                array_merge($data, $totals),
                $details
            );
        }, 5);
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id) {
            $bill = $this->repository->findForUpdate($id);

            abort_if($bill === null, 404);

            $this->ensureDraft($bill);

            $this->repository->delete($bill);
        }, 5);
    }

    public function post(int $id, int $userId): ApBill
    {
        return $this->postingService->postBill($id, $userId);
    }

    private function normalizeDetails(array $details): array
    {
        if ($details === []) {
            throw new BusinessException(
                errorCode: 'AP_BILL_DETAILS_EMPTY',
                status: 422,
            );
        }

        return collect($details)
            ->values()
            ->map(function (array $detail, int $index) {
                $accountId = (int) $detail['account_id'];

                $this->ensureDetailAccountValid($accountId);

                try {
                    $quantity = $this->normalizeQuantity(
                        $detail['quantity']
                    );

                    $unitPrice = Money::normalize(
                        $detail['unit_price']
                    );

                    $discount = Money::normalize(
                        $detail['discount_amount'] ?? '0'
                    );

                    $tax = Money::normalize(
                        $detail['tax_amount'] ?? '0'
                    );

                    $grossAmount = Money::multiply(
                        $quantity,
                        $unitPrice
                    );

                    if (bccomp($discount, $grossAmount, 2) > 0) {
                        throw new InvalidArgumentException(
                            'Diskon tidak boleh melebihi nilai bruto.'
                        );
                    }

                    $lineTotal = bcadd(
                        bcsub($grossAmount, $discount, 2),
                        $tax,
                        2
                    );

                    if (bccomp($lineTotal, '0.00', 2) < 0) {
                        throw new InvalidArgumentException(
                            'Total detail tidak boleh negatif.'
                        );
                    }
                } catch (InvalidArgumentException $exception) {
                    throw new BusinessException(
                        errorCode: 'AP_BILL_TOTAL_INVALID',
                        status: 422,
                        previous: $exception,
                    );
                }

                return [
                    'account_id' => $accountId,
                    'line_number' => $index + 1,
                    'description' => trim($detail['description']),
                    'quantity' => $quantity,
                    'unit' => $detail['unit'] ?? null,
                    'unit_price' => $unitPrice,
                    'discount_amount' => $discount,
                    'tax_amount' => $tax,
                    'line_total' => $lineTotal,
                ];
            })
            ->all();
    }

    private function calculateTotals(array $details): array
    {
        $subtotal = '0.00';
        $discount = '0.00';
        $tax = '0.00';
        $total = '0.00';

        foreach ($details as $detail) {
            $subtotal = bcadd(
                $subtotal,
                Money::multiply(
                    $detail['quantity'],
                    $detail['unit_price']
                ),
                2
            );

            $discount = bcadd(
                $discount,
                $detail['discount_amount'],
                2
            );

            $tax = bcadd(
                $tax,
                $detail['tax_amount'],
                2
            );

            $total = bcadd(
                $total,
                $detail['line_total'],
                2
            );
        }

        return [
            'subtotal' => Money::normalize($subtotal),
            'discount_amount' => Money::normalize($discount),
            'tax_amount' => Money::normalize($tax),
            'total_amount' => Money::normalize($total),
        ];
    }

    private function normalizeQuantity(mixed $value): string
    {
        if (! is_string($value) && ! is_int($value)) {
            throw new InvalidArgumentException(
                'Format quantity harus berupa string decimal atau integer.'
            );
        }

        $value = trim((string) $value);

        if (! preg_match('/^\d{1,14}(?:\.\d{1,4})?$/', $value)) {
            throw new InvalidArgumentException(
                'Format quantity tidak valid.'
            );
        }

        if (bccomp($value, '0', 4) <= 0) {
            throw new InvalidArgumentException(
                'Quantity harus lebih besar dari nol.'
            );
        }

        return bcadd($value, '0', 4);
    }

    private function ensureVendorExists(int $vendorId): void
    {
        $vendor = Vendor::query()
            ->whereKey($vendorId)
            ->where('is_active', true)
            ->first();

        if ($vendor === null) {
            throw new BusinessException(
                errorCode: 'VENDOR_NOT_FOUND',
                status: 422,
                replacements: [
                    'vendor_id' => $vendorId,
                ],
            );
        }

        if (! in_array($vendor->vendor_type, ['local', 'import'], true)) {
            throw new BusinessException(
                errorCode: 'AP_BILL_VENDOR_TYPE_INVALID',
                status: 422,
            );
        }
    }

    private function ensureDetailAccountValid(int $accountId): void
    {
        $account = Account::query()
            ->whereKey($accountId)
            ->where('is_active', true)
            ->first();

        if (
            $account === null
            || Account::getAccountCodeLevel($account->code) !== 4
            || ! in_array($account->account_type, ['asset', 'expense'], true)
            || Account::getExpectedCodePrefix($account->account_type)
                !== substr($account->code, 0, 1)
        ) {
            throw new BusinessException(
                errorCode: 'AP_BILL_ACCOUNT_INVALID',
                status: 422,
            );
        }
    }

    private function ensureDraft(ApBill $bill): void
    {
        if ($bill->status !== 'draft') {
            throw new BusinessException(
                errorCode: 'AP_DOCUMENT_NOT_DRAFT',
                status: 422,
            );
        }
    }
}
