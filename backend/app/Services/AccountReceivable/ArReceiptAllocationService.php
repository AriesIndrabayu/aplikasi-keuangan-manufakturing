<?php

namespace App\Services\AccountReceivable;

use App\Exceptions\Api\BusinessException;
use App\Models\AccountReceivable\ArInvoice;
use App\Models\AccountReceivable\ArReceipt;
use App\Models\AccountReceivable\ArReceiptAllocation;
use Illuminate\Support\Facades\DB;
use App\Models\Account;
use App\Services\GeneralLedger\Contracts\JournalPostingServiceInterface;

class ArReceiptAllocationService
{
    public function __construct(
        private readonly JournalPostingServiceInterface $journalPostingService,
    ) {}
    /**
     * Membuat alokasi pada receipt yang sudah posted.
     */
    public function create(
        int $receiptId,
        int $invoiceId,
        string $allocatedAmount,
        int $userId,
    ): ArReceiptAllocation {
        return DB::transaction(function () use (
            $receiptId,
            $invoiceId,
            $allocatedAmount,
            $userId
        ) {
            $receipt = ArReceipt::query()
                ->lockForUpdate()
                ->findOrFail($receiptId);

            $this->ensurePosted($receipt->status);

            $invoice = ArInvoice::query()
                ->lockForUpdate()
                ->findOrFail($invoiceId);

            $this->ensureInvoiceCanBeAllocated($receipt, $invoice);

            $amount = $this->normalizePositiveAmount($allocatedAmount);

            $receiptAvailable = bcsub(
                (string) $receipt->amount,
                $this->receiptAllocatedTotal($receipt->id),
                2
            );

            if (bccomp($amount, $receiptAvailable, 2) > 0) {
                throw new BusinessException(
                    errorCode: 'AR_RECEIPT_ALLOCATION_EXCEEDS_AVAILABLE',
                    status: 422,
                );
            }

            $invoiceOutstanding = $this->invoiceOutstanding($invoice->id);

            if (bccomp($amount, $invoiceOutstanding, 2) > 0) {
                throw new BusinessException(
                    errorCode: 'AR_INVOICE_ALLOCATION_EXCEEDS_OUTSTANDING',
                    status: 422,
                );
            }

            $allocation = new ArReceiptAllocation();

            $allocation->forceFill([
                'ar_receipt_id' => $receipt->id,
                'ar_invoice_id' => $invoice->id,
                'allocated_amount' => $amount,
                'created_by' => $userId,
            ])->save();

            // Debit uang muka/kredit pelanggan; kredit piutang usaha.
            $this->postReclassification(
                amount: $amount,
                debitAccountCode: '2131',
                creditAccountCode: '1121',
                sourceType: 'ar_receipt_allocation_create',
                sourceId: (int) $allocation->id,
                description: 'Alokasi receipt '.$receipt->receipt_number
                    .' ke invoice '.$invoice->invoice_number,
                userId: $userId,
            );

            return $allocation->refresh()->load([
                'receipt',
                'invoice',
            ]);
        }, 5);
    }

    /**
     * Mengubah nilai alokasi.
     */
    public function update(
        int $allocationId,
        string $allocatedAmount,
        int $userId,
    ): ArReceiptAllocation {
        return DB::transaction(function () use (
            $allocationId,
            $allocatedAmount,
            $userId
        ) {
            // Ambil referensi awal untuk mengetahui dokumen yang harus dikunci.
            $initialAllocation = ArReceiptAllocation::query()
                ->findOrFail($allocationId);

            $receipt = ArReceipt::query()
                ->lockForUpdate()
                ->findOrFail($initialAllocation->ar_receipt_id);

            $invoice = ArInvoice::query()
                ->lockForUpdate()
                ->findOrFail($initialAllocation->ar_invoice_id);

            // Ambil ulang alokasi setelah dokumen induk terkunci.
            $allocation = ArReceiptAllocation::query()
                ->lockForUpdate()
                ->findOrFail($allocationId);

            if (
                (int) $allocation->ar_receipt_id !== (int) $receipt->id ||
                (int) $allocation->ar_invoice_id !== (int) $invoice->id
            ) {
                throw new BusinessException(
                    errorCode: 'AR_RECEIPT_ALLOCATION_INVALID',
                    status: 422,
                );
            }

            $this->ensurePosted($receipt->status);
            $this->ensureInvoiceCanBeAllocated($receipt, $invoice);

            $newAmount = $this->normalizePositiveAmount($allocatedAmount);
            $oldAmount = bcadd((string) $allocation->allocated_amount, '0', 2);

            $receiptAvailable = bcsub(
                (string) $receipt->amount,
                $this->receiptAllocatedTotal($receipt->id, $allocation->id),
                2
            );

            if (bccomp($newAmount, $receiptAvailable, 2) > 0) {
                throw new BusinessException(
                    errorCode: 'AR_RECEIPT_ALLOCATION_EXCEEDS_AVAILABLE',
                    status: 422,
                );
            }

            $invoiceOutstanding = bcsub(
                (string) $invoice->total_amount,
                $this->invoiceAllocatedTotal($invoice->id, $allocation->id),
                2
            );

            if (bccomp($newAmount, $invoiceOutstanding, 2) > 0) {
                throw new BusinessException(
                    errorCode: 'AR_INVOICE_ALLOCATION_EXCEEDS_OUTSTANDING',
                    status: 422,
                );
            }

            $allocation->forceFill([
                'allocated_amount' => $newAmount,
            ])->save();

            $difference = bcsub($newAmount, $oldAmount, 2);

            if (bccomp($difference, '0.00', 2) > 0) {
                // Alokasi bertambah: debit 2131, kredit 1121.
                $this->postReclassification(
                    amount: $difference,
                    debitAccountCode: '2131',
                    creditAccountCode: '1121',
                    sourceType: 'ar_receipt_allocation_update',
                    sourceId: (int) $allocation->id,
                    description: 'Penambahan alokasi receipt '
                        .$receipt->receipt_number.' ke invoice '.$invoice->invoice_number,
                    userId: $userId,
                );
            } elseif (bccomp($difference, '0.00', 2) < 0) {
                // Alokasi berkurang: debit 1121, kredit 2131.
                $this->postReclassification(
                    amount: bcmul($difference, '-1', 2),
                    debitAccountCode: '1121',
                    creditAccountCode: '2131',
                    sourceType: 'ar_receipt_allocation_update',
                    sourceId: (int) $allocation->id,
                    description: 'Pengurangan alokasi receipt '
                        .$receipt->receipt_number.' dari invoice '.$invoice->invoice_number,
                    userId: $userId,
                );
            }

            return $allocation->refresh()->load([
                'receipt',
                'invoice',
            ]);
        }, 5);
    }

    /**
     * Menghapus alokasi.
     *
     * Penghapusan alokasi receipt posted mengembalikan nilai tersebut
     * menjadi kredit pelanggan yang belum teralokasi.
     */
    public function delete(int $allocationId, int $userId): void
    {
        DB::transaction(function () use ($allocationId, $userId) {
            $initialAllocation = ArReceiptAllocation::query()
                ->findOrFail($allocationId);

            $receipt = ArReceipt::query()
                ->lockForUpdate()
                ->findOrFail($initialAllocation->ar_receipt_id);

            $invoice = ArInvoice::query()
                ->lockForUpdate()
                ->findOrFail($initialAllocation->ar_invoice_id);

            $allocation = ArReceiptAllocation::query()
                ->lockForUpdate()
                ->findOrFail($allocationId);

            if (
                (int) $allocation->ar_receipt_id !== (int) $receipt->id ||
                (int) $allocation->ar_invoice_id !== (int) $invoice->id
            ) {
                throw new BusinessException(
                    errorCode: 'AR_RECEIPT_ALLOCATION_INVALID',
                    status: 422,
                );
            }

            $this->ensurePosted($receipt->status);
            $this->ensureInvoiceCanBeAllocated($receipt, $invoice);

            $amount = bcadd((string) $allocation->allocated_amount, '0', 2);

            // Menghapus alokasi mengembalikan nilainya menjadi kredit pelanggan.
            $this->postReclassification(
                amount: $amount,
                debitAccountCode: '1121',
                creditAccountCode: '2131',
                sourceType: 'ar_receipt_allocation_delete',
                sourceId: (int) $allocation->id,
                description: 'Pembatalan alokasi receipt '
                    .$receipt->receipt_number.' dari invoice '.$invoice->invoice_number,
                userId: $userId,
            );

            $allocation->delete();
        }, 5);
    }

    /**
     * Total alokasi receipt, termasuk alokasi receipt yang belum posted.
     * Receipt allocation hanya dapat dibuat setelah receipt posted.
     */
    private function receiptAllocatedTotal(
        int $receiptId,
        ?int $excludeAllocationId = null,
    ): string {
        $query = ArReceiptAllocation::query()
            ->where('ar_receipt_id', $receiptId);

        if ($excludeAllocationId !== null) {
            $query->where('id', '<>', $excludeAllocationId);
        }

        return bcadd(
            (string) ($query->sum('allocated_amount') ?? 0),
            '0',
            2
        );
    }

    /**
     * Total alokasi invoice dari receipt yang sudah posted.
     * Alokasi pada receipt draft tidak mengurangi outstanding invoice.
     */
    private function invoiceAllocatedTotal(
        int $invoiceId,
        ?int $excludeAllocationId = null,
    ): string {
        $query = ArReceiptAllocation::query()
            ->where('ar_invoice_id', $invoiceId)
            ->whereHas('receipt', function ($receiptQuery) {
                $receiptQuery->where('status', 'posted');
            });

        if ($excludeAllocationId !== null) {
            $query->where('id', '<>', $excludeAllocationId);
        }

        return bcadd(
            (string) ($query->sum('allocated_amount') ?? 0),
            '0',
            2
        );
    }

    private function invoiceOutstanding(int $invoiceId): string
    {
        $invoice = ArInvoice::query()->findOrFail($invoiceId);

        return bcsub(
            (string) $invoice->total_amount,
            $this->invoiceAllocatedTotal($invoiceId),
            2
        );
    }

    private function ensurePosted(string $status): void
    {
        if ($status !== 'posted') {
            throw new BusinessException(
                errorCode: 'AR_DOCUMENT_NOT_POSTED',
                status: 422,
            );
        }
    }

    private function ensureInvoiceCanBeAllocated(
        ArReceipt $receipt,
        ArInvoice $invoice,
    ): void {
        if ($invoice->status !== 'posted') {
            throw new BusinessException(
                errorCode: 'AR_INVOICE_NOT_POSTED',
                status: 422,
            );
        }

        if ((int) $receipt->customer_id !== (int) $invoice->customer_id) {
            throw new BusinessException(
                errorCode: 'AR_RECEIPT_CUSTOMER_MISMATCH',
                status: 422,
            );
        }
    }

    private function normalizePositiveAmount(string $amount): string
    {
        if (! is_numeric($amount)) {
            throw new BusinessException(
                errorCode: 'AR_RECEIPT_ALLOCATION_AMOUNT_INVALID',
                status: 422,
            );
        }

        $normalized = bcadd($amount, '0', 2);

        if (bccomp($normalized, '0.00', 2) <= 0) {
            throw new BusinessException(
                errorCode: 'AR_RECEIPT_ALLOCATION_AMOUNT_INVALID',
                status: 422,
            );
        }

        return $normalized;
    }

    private function postReclassification(
        string $amount,
        string $debitAccountCode,
        string $creditAccountCode,
        string $sourceType,
        int $sourceId,
        string $description,
        int $userId,
    ): void {
        $amount = bcadd($amount, '0', 2);

        if (bccomp($amount, '0.00', 2) <= 0) {
            throw new BusinessException(
                errorCode: 'JOURNAL_LINE_INVALID',
                status: 422,
            );
        }

        $debitAccountId = $this->resolveActivePostingAccountId($debitAccountCode);
        $creditAccountId = $this->resolveActivePostingAccountId($creditAccountCode);

        $journal = $this->journalPostingService->createDraft([
            'journal_date' => now()->toDateString(),
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'description' => $description,
        ]);

        $this->journalPostingService->addLines(
            $journal->id,
            [
                [
                    'account_id' => $debitAccountId,
                    'description' => $description,
                    'debit' => $amount,
                    'credit' => '0.00',
                ],
                [
                    'account_id' => $creditAccountId,
                    'description' => $description,
                    'debit' => '0.00',
                    'credit' => $amount,
                ],
            ]
        );

        $this->journalPostingService->post(
            $journal->id,
            $userId
        );
    }

    private function resolveActivePostingAccountId(string $code): int
    {
        $account = Account::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->first();

        if (
            $account === null ||
            Account::getAccountCodeLevel((string) $account->code) !== 4
        ) {
            throw new BusinessException(
                errorCode: 'JOURNAL_ACCOUNT_INVALID',
                status: 422,
            );
        }

        return (int) $account->id;
    }
}
