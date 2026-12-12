<?php

declare(strict_types=1);

namespace App\Services\AccountPayable;

use App\Exceptions\Api\BusinessException;
use App\Models\Account;
use App\Models\AccountPayable\ApPayment;
use App\Models\AccountPayable\ApPaymentAllocation;
use App\Models\CashBankAccount;
use App\Models\Vendor;
use App\Repositories\AccountPayable\Contracts\ApPaymentRepositoryInterface;
use App\Services\AccountPayable\Contracts\ApPaymentServiceInterface;
use App\Services\CashManagement\Contracts\CashBankTransactionServiceInterface;
use App\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ApPaymentService implements ApPaymentServiceInterface
{
    public function __construct(
        private readonly ApPaymentRepositoryInterface $repository,
        private readonly CashBankTransactionServiceInterface $cashBankTransactionService,
    ) {}

    /**
     * Menampilkan daftar pembayaran supplier.
     */
    public function paginate(
        int $perPage = 15,
        array $filters = []
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        return $this->repository->paginate([
            ...$filters,
            'per_page' => $perPage,
        ]);
    }

    /**
     * Membuat pembayaran supplier berstatus draft.
     */
    public function create(array $data): ApPayment
    {
        return DB::transaction(function () use ($data) {
            $vendor = $this->findValidVendor(
                (int) $data['vendor_id']
            );

            $amount = $this->normalizeAmount($data['amount']);

            $data = [
                'vendor_id' => $vendor->id,
                'payment_number' => trim($data['payment_number']),
                'payment_date' => $data['payment_date'],
                'amount' => $amount,
                'cash_bank_account_id' => (int) $data['cash_bank_account_id'],
                'payment_method' => $data['payment_method'] ?? null,
                'reference_number' => $data['reference_number'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'draft',
                'created_by' => (int) auth('api')->id(),
            ];

            return $this->repository->create($data);
        }, 5);
    }

    /**
     * Menampilkan detail pembayaran.
     */
    public function findById(int $id): ?ApPayment
    {
        return $this->repository->findById($id);
    }

    /**
     * Memperbarui pembayaran yang masih draft.
     */
    public function update(
        ApPayment $payment,
        array $data
    ): ApPayment {
        return DB::transaction(function () use ($payment, $data) {
            $lockedPayment = $this->repository->findForUpdate(
                (int) $payment->id
            );

            if ($lockedPayment === null) {
                throw new BusinessException(
                    errorCode: 'AP_PAYMENT_NOT_FOUND',
                    status: 404,
                );
            }

            $this->ensureDraft($lockedPayment);

            // Vendor hanya boleh diganti jika belum ada alokasi.
            if (isset($data['vendor_id'])) {
                $vendor = $this->findValidVendor(
                    (int) $data['vendor_id']
                );

                if (
                    (int) $vendor->id !== (int) $lockedPayment->vendor_id &&
                    $lockedPayment->allocations()->exists()
                ) {
                    throw new BusinessException(
                        errorCode: 'AP_PAYMENT_VENDOR_MISMATCH',
                        status: 422,
                    );
                }

                $data['vendor_id'] = (int) $vendor->id;
            }

            // Nomor pembayaran tidak boleh berubah.
            unset($data['payment_number']);

            // Nominal pembayaran tidak boleh lebih kecil
            // daripada total alokasi yang sudah dibuat.
            if (isset($data['amount'])) {
                $amount = $this->normalizeAmount($data['amount']);

                $allocatedTotal = $this->getPaymentAllocatedTotal(
                    (int) $lockedPayment->id
                );

                if (bccomp($amount, $allocatedTotal, 2) < 0) {
                    throw new BusinessException(
                        errorCode: 'AP_PAYMENT_ALLOCATION_EXCEEDS_AMOUNT',
                        status: 422,
                    );
                }

                $data['amount'] = $amount;
            }

            if (isset($data['cash_bank_account_id'])) {
                $data['cash_bank_account_id'] = (int) $data['cash_bank_account_id'];
            }

            return $this->repository->update(
                $lockedPayment,
                $data
            );
        }, 5);
    }

    /**
     * Menghapus pembayaran draft.
     */
    public function delete(ApPayment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $lockedPayment = $this->repository->findForUpdate(
                (int) $payment->id
            );

            if ($lockedPayment === null) {
                throw new BusinessException(
                    errorCode: 'AP_PAYMENT_NOT_FOUND',
                    status: 404,
                );
            }

            $this->ensureDraft($lockedPayment);

            // Pembayaran yang sudah terhubung dengan
            // transaksi Cash Bank tidak boleh dihapus.
            if ($lockedPayment->cash_bank_transaction_id !== null) {
                throw new BusinessException(
                    errorCode: 'AP_PAYMENT_CASH_BANK_TRANSACTION_INVALID',
                    status: 422,
                );
            }

            // Alokasi harus dihapus terlebih dahulu.
            if ($lockedPayment->allocations()->exists()) {
                throw new BusinessException(
                    errorCode: 'AP_PAYMENT_ALLOCATION_INVALID',
                    status: 422,
                );
            }

            $this->repository->delete($lockedPayment);
        }, 5);
    }

    /**
     * Memposting pembayaran supplier.
     *
     * Jurnal dibentuk sepenuhnya oleh CashBankTransactionService.
     */
    public function post(
        int $id,
        int $userId
    ): ApPayment {
        return DB::transaction(function () use ($id, $userId) {
            // 1. Kunci pembayaran.
            $payment = $this->repository->findForUpdate($id);

            if ($payment === null) {
                throw new BusinessException(
                    errorCode: 'AP_PAYMENT_NOT_FOUND',
                    status: 404,
                );
            }

            $this->ensureDraft($payment);

            if ($payment->cash_bank_transaction_id !== null) {
                throw new BusinessException(
                    errorCode: 'AP_PAYMENT_CASH_BANK_TRANSACTION_INVALID',
                    status: 422,
                );
            }

            // 2. Ambil dan validasi vendor.
            $vendor = $this->findValidVendor(
                (int) $payment->vendor_id
            );

            // 3. Tentukan COA utang berdasarkan vendor_type.
            $payableAccount = $this->resolvePayableAccount(
                (string) $vendor->vendor_type
            );

            // 4. Kunci seluruh alokasi pembayaran.
            $allocations = ApPaymentAllocation::query()
                ->where('ap_payment_id', $payment->id)
                ->orderBy('ap_bill_id')
                ->lockForUpdate()
                ->get();

            if ($allocations->isEmpty()) {
                throw new BusinessException(
                    errorCode: 'AP_PAYMENT_ALLOCATION_TOTAL_INVALID',
                    status: 422,
                );
            }

            // 5. Ambil ID tagihan dari alokasi yang sudah dikunci.
            $billIds = $allocations
                ->pluck('ap_bill_id')
                ->map(fn ($billId) => (int) $billId)
                ->unique()
                ->sort()
                ->values()
                ->all();

            // 6. Kunci seluruh tagihan secara berurutan.
            $lockedBills = \App\Models\AccountPayable\ApBill::query()
                ->whereIn('id', $billIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // 6. Validasi semua tagihan.
            foreach ($allocations as $allocation) {
                $bill = $lockedBills->get(
                    (int) $allocation->ap_bill_id
                );

                if ($bill === null || $bill->status !== 'posted') {
                    throw new BusinessException(
                        errorCode: 'AP_PAYMENT_BILL_NOT_POSTED',
                        status: 422,
                    );
                }

                if ((int) $bill->vendor_id !== (int) $payment->vendor_id) {
                    throw new BusinessException(
                        errorCode: 'AP_PAYMENT_VENDOR_MISMATCH',
                        status: 422,
                    );
                }

                // Hitung alokasi pembayaran lain yang sudah posted.
                $otherPostedAllocations = ApPaymentAllocation::query()
                    ->where('ap_bill_id', $bill->id)
                    ->where('ap_payment_id', '!=', $payment->id)
                    ->whereHas('payment', function ($query) {
                        $query->where('status', 'posted');
                    })
                    ->sum('allocated_amount');

                $totalPosted = bcadd(
                    (string) $otherPostedAllocations,
                    (string) $allocation->allocated_amount,
                    2
                );

                if (
                    Money::compare(
                        $totalPosted,
                        (string) $bill->total_amount
                    ) > 0
                ) {
                    throw new BusinessException(
                        errorCode: 'AP_PAYMENT_ALLOCATION_EXCEEDS_OUTSTANDING',
                        status: 422,
                    );
                }
            }

            // 7. Total alokasi harus sama dengan nominal pembayaran.
            $allocatedTotal = '0.00';

            foreach ($allocations as $allocation) {
                $allocatedTotal = bcadd(
                    $allocatedTotal,
                    (string) $allocation->allocated_amount,
                    2
                );
            }

            $paymentAmount = $this->normalizeAmount(
                (string) $payment->amount
            );

            if (bccomp($allocatedTotal, $paymentAmount, 2) !== 0) {
                throw new BusinessException(
                    errorCode: 'AP_PAYMENT_ALLOCATION_TOTAL_INVALID',
                    status: 422,
                );
            }

            // 8. Tentukan jenis transaksi Cash atau Bank.
            $cashBankAccount = CashBankAccount::query()
                ->with('account')
                ->lockForUpdate()
                ->find((int) $payment->cash_bank_account_id);

            if ($cashBankAccount === null) {
                throw new BusinessException(
                    errorCode: 'AP_PAYMENT_CASH_BANK_TRANSACTION_INVALID',
                    status: 422,
                );
            }

            $transactionType = match ($cashBankAccount->account_category) {
                'cash' => 'cash_out',
                'bank' => 'bank_out',
                default => throw new BusinessException(
                    errorCode: 'AP_PAYMENT_CASH_BANK_TRANSACTION_INVALID',
                    status: 422,
                ),
            };

            // 9. Buat transaksi Cash Bank.
            $cashBankTransaction = $this->cashBankTransactionService->create([
                'transaction_type' => $transactionType,
                'transaction_date' => $payment->payment_date->format('Y-m-d'),
                'cash_bank_account_id' => (int) $payment->cash_bank_account_id,
                'contra_account_id' => (int) $payableAccount->id,
                'amount' => $paymentAmount,
                'reference_number' => $payment->reference_number,
                'description' => 'Pembayaran tagihan supplier '
                    . $payment->payment_number,
            ]);

            // 10. Posting transaksi Cash Bank.
            // Jurnal debit utang dan kredit kas/bank
            // dibuat oleh CashBankTransactionService.
            $postedTransaction = $this->cashBankTransactionService->post(
                (int) $cashBankTransaction->id
            );

            // 11. Hubungkan transaksi Cash Bank dengan AP Payment.
            // Assignment langsung karena FK tidak berada dalam fillable.
            $payment->cash_bank_transaction_id = $postedTransaction->id;
            $payment->status = 'posted';
            $payment->posted_by = $userId;
            $payment->posted_at = now();
            $payment->save();

            // 12. Kembalikan pembayaran beserta relasinya.
            return $this->repository->findById(
                (int) $payment->id
            );
        }, 5);
    }

    /**
     * Mengambil vendor aktif dan memvalidasi klasifikasinya.
     */
    private function findValidVendor(int $vendorId): Vendor
    {
        $vendor = Vendor::query()
            ->find($vendorId);

        if ($vendor === null || ! $vendor->is_active) {
            throw new BusinessException(
                errorCode: 'VENDOR_NOT_FOUND',
                status: 404,
                replacements: ['vendor_id' => $vendorId],
            );
        }

        if (! in_array($vendor->vendor_type, ['local', 'import'], true)) {
            throw new BusinessException(
                errorCode: 'AP_BILL_VENDOR_TYPE_INVALID',
                status: 422,
            );
        }

        return $vendor;
    }

    /**
     * Menentukan COA utang berdasarkan klasifikasi vendor.
     */
    private function resolvePayableAccount(string $vendorType): Account
    {
        $accountCode = match ($vendorType) {
            'local' => '2111',
            'import' => '2112',
            default => throw new BusinessException(
                errorCode: 'AP_BILL_VENDOR_TYPE_INVALID',
                status: 422,
            ),
        };

        $account = Account::query()
            ->where('code', $accountCode)
            ->where('is_active', true)
            ->first();

        if ($account === null) {
            throw new BusinessException(
                errorCode: 'AP_PAYMENT_CASH_BANK_TRANSACTION_INVALID',
                status: 422,
            );
        }

        return $account;
    }

    /**
     * Memastikan pembayaran masih draft.
     */
    private function ensureDraft(ApPayment $payment): void
    {
        if ($payment->status !== 'draft') {
            throw new BusinessException(
                errorCode: 'AP_DOCUMENT_NOT_DRAFT',
                status: 422,
            );
        }
    }

    /**
     * Menghitung total alokasi pembayaran.
     */
    private function getPaymentAllocatedTotal(int $paymentId): string
    {
        $total = ApPaymentAllocation::query()
            ->where('ap_payment_id', $paymentId)
            ->sum('allocated_amount');

        return bcadd((string) $total, '0.00', 2);
    }

    /**
     * Normalisasi nominal pembayaran.
     */
    private function normalizeAmount(mixed $amount): string
    {
        try {
            $normalized = Money::normalize((string) $amount);
        } catch (InvalidArgumentException) {
            throw new BusinessException(
                errorCode: 'AP_PAYMENT_AMOUNT_INVALID',
                status: 422,
            );
        }

        if (! Money::isPositive($normalized)) {
            throw new BusinessException(
                errorCode: 'AP_PAYMENT_AMOUNT_INVALID',
                status: 422,
            );
        }

        return $normalized;
    }
}
