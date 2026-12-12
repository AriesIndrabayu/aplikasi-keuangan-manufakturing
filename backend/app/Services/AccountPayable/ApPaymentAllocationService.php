<?php

declare(strict_types=1);

namespace App\Services\AccountPayable;

use App\Exceptions\Api\BusinessException;
use App\Models\AccountPayable\ApBill;
use App\Models\AccountPayable\ApPayment;
use App\Models\AccountPayable\ApPaymentAllocation;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ApPaymentAllocationService
{
    /**
     * Membuat alokasi pembayaran ke tagihan.
     */
    public function create(
        int $paymentId,
        int $billId,
        string $allocatedAmount,
        int $userId,
    ): ApPaymentAllocation {
        return DB::transaction(function () use (
            $paymentId,
            $billId,
            $allocatedAmount,
            $userId,
        ) {
            // 1. Kunci pembayaran.
            $payment = ApPayment::query()
                ->lockForUpdate()
                ->find($paymentId);

            if ($payment === null) {
                throw new BusinessException(
                    errorCode: 'AP_PAYMENT_NOT_FOUND',
                    status: 404,
                );
            }

            $this->ensurePaymentDraft($payment);

            // 2. Kunci tagihan.
            $bill = ApBill::query()
                ->lockForUpdate()
                ->find($billId);

            if ($bill === null) {
                throw new BusinessException(
                    errorCode: 'AP_PAYMENT_ALLOCATION_INVALID',
                    status: 422,
                );
            }

            $this->validateBill($payment, $bill);

            // 3. Normalisasi nominal.
            $amount = $this->normalizeAmount($allocatedAmount);

            // 4. Pastikan kombinasi pembayaran dan tagihan
            //    belum memiliki alokasi.
            $allocationExists = ApPaymentAllocation::query()
                ->where('ap_payment_id', $payment->id)
                ->where('ap_bill_id', $bill->id)
                ->exists();

            if ($allocationExists) {
                throw new BusinessException(
                    errorCode: 'AP_PAYMENT_ALLOCATION_INVALID',
                    status: 422,
                );
            }

            // 5. Validasi kapasitas pembayaran.
            $this->validatePaymentCapacity(
                $payment,
                $amount,
            );

            // 6. Validasi kapasitas tagihan.
            $this->validateBillCapacity(
                $bill,
                $amount,
            );

            // 7. Simpan alokasi.
            $allocation = $payment->allocations()->create([
                'ap_bill_id' => $bill->id,
                'allocated_amount' => $amount,
                'created_by' => $userId,
            ]);

            return $allocation->load([
                'payment',
                'bill',
            ]);
        }, 5);
    }

    /**
     * Mengubah nominal alokasi pembayaran.
     */
    public function update(
        int $allocationId,
        string $allocatedAmount,
        int $userId,
    ): ApPaymentAllocation {
        return DB::transaction(function () use (
            $allocationId,
            $allocatedAmount,
            $userId,
        ) {
            // 1. Baca relasi awal untuk mengetahui parent.
            $initialAllocation = ApPaymentAllocation::query()
                ->find($allocationId);

            if ($initialAllocation === null) {
                throw new BusinessException(
                    errorCode: 'AP_PAYMENT_ALLOCATION_NOT_FOUND',
                    status: 404,
                );
            }

            // 2. Kunci pembayaran.
            $payment = ApPayment::query()
                ->lockForUpdate()
                ->find($initialAllocation->ap_payment_id);

            if ($payment === null) {
                throw new BusinessException(
                    errorCode: 'AP_PAYMENT_NOT_FOUND',
                    status: 404,
                );
            }

            $this->ensurePaymentDraft($payment);

            // 3. Kunci tagihan.
            $bill = ApBill::query()
                ->lockForUpdate()
                ->find($initialAllocation->ap_bill_id);

            if ($bill === null) {
                throw new BusinessException(
                    errorCode: 'AP_PAYMENT_ALLOCATION_INVALID',
                    status: 422,
                );
            }

            // 4. Kunci ulang alokasi dan pastikan masih
            //    menjadi bagian dari pembayaran tersebut.
            $allocation = ApPaymentAllocation::query()
                ->where('ap_payment_id', $payment->id)
                ->lockForUpdate()
                ->find($allocationId);

            if ($allocation === null) {
                throw new BusinessException(
                    errorCode: 'AP_PAYMENT_ALLOCATION_NOT_FOUND',
                    status: 404,
                );
            }

            $this->validateBill($payment, $bill);

            $amount = $this->normalizeAmount($allocatedAmount);

            // 5. Validasi kapasitas pembayaran.
            //    Alokasi yang sedang diubah dikecualikan.
            $this->validatePaymentCapacity(
                $payment,
                $amount,
                (int) $allocation->id,
            );

            // 6. Validasi kapasitas tagihan.
            //    Alokasi yang sedang diubah dikecualikan.
            $this->validateBillCapacity(
                $bill,
                $amount,
                (int) $allocation->id,
            );

            // 7. Perbarui nominal alokasi.
            $allocation->update([
                'allocated_amount' => $amount,
            ]);

            // Parameter dipertahankan untuk kompatibilitas
            // dengan controller. Tabel belum memiliki updated_by.
            unset($userId);

            return $allocation->refresh()->load([
                'payment',
                'bill',
            ]);
        }, 5);
    }

    /**
     * Menghapus alokasi pembayaran.
     */
    public function delete(
        int $allocationId,
        int $userId,
    ): void {
        DB::transaction(function () use (
            $allocationId,
            $userId,
        ) {
            // 1. Baca relasi awal untuk mengetahui parent.
            $initialAllocation = ApPaymentAllocation::query()
                ->find($allocationId);

            if ($initialAllocation === null) {
                throw new BusinessException(
                    errorCode: 'AP_PAYMENT_ALLOCATION_NOT_FOUND',
                    status: 404,
                );
            }

            // 2. Kunci pembayaran.
            $payment = ApPayment::query()
                ->lockForUpdate()
                ->find($initialAllocation->ap_payment_id);

            if ($payment === null) {
                throw new BusinessException(
                    errorCode: 'AP_PAYMENT_NOT_FOUND',
                    status: 404,
                );
            }

            $this->ensurePaymentDraft($payment);

            // 3. Kunci tagihan.
            $bill = ApBill::query()
                ->lockForUpdate()
                ->find($initialAllocation->ap_bill_id);

            if ($bill === null) {
                throw new BusinessException(
                    errorCode: 'AP_PAYMENT_ALLOCATION_INVALID',
                    status: 422,
                );
            }

            // 4. Kunci ulang alokasi.
            $allocation = ApPaymentAllocation::query()
                ->where('ap_payment_id', $payment->id)
                ->lockForUpdate()
                ->find($allocationId);

            if ($allocation === null) {
                throw new BusinessException(
                    errorCode: 'AP_PAYMENT_ALLOCATION_NOT_FOUND',
                    status: 404,
                );
            }

            // 5. Hapus alokasi.
            $allocation->delete();

            // userId dipertahankan untuk kompatibilitas
            // controller. Penghapusan mengandalkan mekanisme
            // audit log aplikasi yang telah disepakati.
            unset($userId);
        }, 5);
    }

    /**
     * Memastikan pembayaran masih berstatus draft.
     */
    private function ensurePaymentDraft(
        ApPayment $payment,
    ): void {
        if ($payment->status !== 'draft') {
            throw new BusinessException(
                errorCode: 'AP_DOCUMENT_NOT_DRAFT',
                status: 422,
            );
        }
    }

    /**
     * Memvalidasi status tagihan dan kesesuaian vendor.
     */
    private function validateBill(
        ApPayment $payment,
        ApBill $bill,
    ): void {
        if ($bill->status !== 'posted') {
            throw new BusinessException(
                errorCode: 'AP_PAYMENT_BILL_NOT_POSTED',
                status: 422,
            );
        }

        if (
            (int) $payment->vendor_id !==
            (int) $bill->vendor_id
        ) {
            throw new BusinessException(
                errorCode: 'AP_PAYMENT_VENDOR_MISMATCH',
                status: 422,
            );
        }
    }

    /**
     * Normalisasi nominal alokasi.
     */
    private function normalizeAmount(string $amount): string
    {
        try {
            $normalized = Money::normalize($amount);
        } catch (InvalidArgumentException) {
            throw new BusinessException(
                errorCode: 'AP_PAYMENT_ALLOCATION_INVALID',
                status: 422,
            );
        }

        if (! Money::isPositive($normalized)) {
            throw new BusinessException(
                errorCode: 'AP_PAYMENT_ALLOCATION_INVALID',
                status: 422,
            );
        }

        return $normalized;
    }

    /**
     * Mengambil total alokasi pembayaran selain alokasi
     * yang sedang dikecualikan.
     */
    private function getPaymentAllocatedTotal(
        int $paymentId,
        ?int $excludeAllocationId = null,
    ): string {
        $query = ApPaymentAllocation::query()
            ->where('ap_payment_id', $paymentId);

        if ($excludeAllocationId !== null) {
            $query->where('id', '!=', $excludeAllocationId);
        }

        $total = $query
            ->selectRaw(
                'CAST(COALESCE(SUM(allocated_amount), 0) AS DECIMAL(18, 2)) AS aggregate'
            )
            ->value('aggregate');

        return Money::normalize((string) ($total ?? '0'));
    }

    /**
     * Mengambil total seluruh alokasi aktif pada tagihan.
     *
     * Alokasi dari pembayaran void tidak diperhitungkan.
     */
    private function getBillAllocatedTotal(
        int $billId,
        ?int $excludeAllocationId = null,
    ): string {
        $query = ApPaymentAllocation::query()
            ->where('ap_bill_id', $billId)
            ->whereHas('payment', function ($paymentQuery) {
                $paymentQuery->whereIn('status', [
                    'draft',
                    'posted',
                ]);
            });

        if ($excludeAllocationId !== null) {
            $query->where('id', '!=', $excludeAllocationId);
        }

        $total = $query
            ->selectRaw(
                'CAST(COALESCE(SUM(allocated_amount), 0) AS DECIMAL(18, 2)) AS aggregate'
            )
            ->value('aggregate');

        return Money::normalize((string) ($total ?? '0'));
    }

    /**
     * Memastikan total alokasi tidak melebihi nominal pembayaran.
     */
    private function validatePaymentCapacity(
        ApPayment $payment,
        string $newAmount,
        ?int $excludeAllocationId = null,
    ): void {
        $existingTotal = $this->getPaymentAllocatedTotal(
            (int) $payment->id,
            $excludeAllocationId,
        );

        $totalAfterAllocation = bcadd(
            $existingTotal,
            $newAmount,
            2,
        );

        if (
            Money::compare(
                $totalAfterAllocation,
                (string) $payment->amount,
            ) > 0
        ) {
            throw new BusinessException(
                errorCode: 'AP_PAYMENT_ALLOCATION_EXCEEDS_AMOUNT',
                status: 422,
            );
        }
    }

    /**
     * Memastikan total alokasi tidak melebihi total tagihan.
     */
    private function validateBillCapacity(
        ApBill $bill,
        string $newAmount,
        ?int $excludeAllocationId = null,
    ): void {
        $existingTotal = $this->getBillAllocatedTotal(
            (int) $bill->id,
            $excludeAllocationId,
        );

        $totalAfterAllocation = bcadd(
            $existingTotal,
            $newAmount,
            2,
        );

        if (
            Money::compare(
                $totalAfterAllocation,
                (string) $bill->total_amount,
            ) > 0
        ) {
            throw new BusinessException(
                errorCode: 'AP_PAYMENT_ALLOCATION_EXCEEDS_OUTSTANDING',
                status: 422,
            );
        }
    }
}
