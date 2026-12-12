<?php

declare(strict_types=1);

namespace App\Services\AccountPayable;

use App\Exceptions\Api\BusinessException;
use App\Models\Account;
use App\Models\AccountPayable\ApBill;
use App\Services\GeneralLedger\Contracts\JournalPostingServiceInterface;
use Illuminate\Support\Facades\DB;
use App\Support\Money;

class ApPostingService
{
    public function __construct(
        private readonly JournalPostingServiceInterface $journalPostingService,
    ) {}

    /**
     * Memposting AP Bill dan membentuk jurnal General Ledger.
     */
    public function postBill(int $billId, int $userId): ApBill
    {
        return DB::transaction(function () use ($billId, $userId) {
            $bill = ApBill::query()
                ->with([
                    'vendor',
                    'details.account',
                ])
                ->lockForUpdate()
                ->findOrFail($billId);

            $this->ensureDraft($bill->status);

            if ($bill->details->isEmpty()) {
                throw new BusinessException(
                    errorCode: 'AP_BILL_DETAILS_EMPTY',
                    status: 422,
                );
            }

            $this->ensureVendorValid($bill);

            $journalLines = $this->buildBillJournalLines($bill);

            $journal = $this->journalPostingService->createDraft([
                'journal_date' => $bill->bill_date->toDateString(),
                'source_type' => 'ap_bill',
                'source_id' => $bill->id,
                'description' => 'Posting tagihan AP '.$bill->bill_number,
            ]);

            $this->journalPostingService->addLines(
                $journal->id,
                $journalLines
            );

            $this->journalPostingService->post(
                $journal->id,
                $userId
            );

            $bill->forceFill([
                'status' => 'posted',
                'posted_by' => $userId,
                'posted_at' => now(),
            ])->save();

            return $bill->refresh()->load([
                'vendor',
                'details.account',
            ]);
        }, 5);
    }

    /**
     * Memastikan dokumen masih berstatus draft.
     */
    private function ensureDraft(string $status): void
    {
        if ($status !== 'draft') {
            throw new BusinessException(
                errorCode: 'AP_DOCUMENT_NOT_DRAFT',
                status: 422,
            );
        }
    }

    /**
     * Memastikan vendor aktif dan memiliki klasifikasi valid.
     */
    private function ensureVendorValid(ApBill $bill): void
    {
        $vendor = $bill->vendor;

        if ($vendor === null || ! $vendor->is_active) {
            throw new BusinessException(
                errorCode: 'VENDOR_NOT_FOUND',
                status: 422,
                replacements: [
                    'vendor_id' => (string) $bill->vendor_id,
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

    /**
     * Membentuk baris jurnal AP Bill.
     *
     * Debit:
     * - Akun detail sesuai account_id.
     * - PPN Masukan 1141 jika terdapat tax_amount.
     *
     * Kredit:
     * - 2111 untuk vendor lokal.
     * - 2112 untuk vendor impor.
     */
    private function buildBillJournalLines(ApBill $bill): array
    {
        $subtotal = '0.00';
        $discount = '0.00';
        $tax = '0.00';
        $total = '0.00';

        $lines = [];

        foreach ($bill->details as $detail) {
            $quantity = (string) $detail->quantity;
            $unitPrice = (string) $detail->unit_price;
            $lineDiscount = (string) $detail->discount_amount;
            $lineTax = (string) $detail->tax_amount;
            $lineTotal = (string) $detail->line_total;

            $grossAmount = Money::multiply(
                $quantity,
                $unitPrice
            );

            if (
                bccomp($quantity, '0.0000', 4) <= 0 ||
                bccomp($unitPrice, '0.00', 2) < 0 ||
                bccomp($lineDiscount, '0.00', 2) < 0 ||
                bccomp($lineTax, '0.00', 2) < 0 ||
                bccomp($lineDiscount, $grossAmount, 2) > 0
            ) {
                throw new BusinessException(
                    errorCode: 'AP_BILL_TOTAL_INVALID',
                    status: 422,
                );
            }

            $baseAmount = bcsub(
                $grossAmount,
                $lineDiscount,
                2
            );

            $expectedLineTotal = bcadd(
                $baseAmount,
                $lineTax,
                2
            );

            if (
                bccomp($lineTotal, $expectedLineTotal, 2) !== 0
            ) {
                throw new BusinessException(
                    errorCode: 'AP_BILL_TOTAL_INVALID',
                    status: 422,
                );
            }

            $account = $detail->account;

            if (
                $account === null ||
                ! $account->is_active ||
                Account::getAccountCodeLevel((string) $account->code) !== 4 ||
                ! in_array($account->account_type, ['asset', 'expense'], true) ||
                Account::getExpectedCodePrefix($account->account_type)
                    !== substr((string) $account->code, 0, 1)
            ) {
                throw new BusinessException(
                    errorCode: 'AP_BILL_ACCOUNT_INVALID',
                    status: 422,
                );
            }

            // Akumulasi total tagihan.
            $subtotal = bcadd(
                $subtotal,
                $grossAmount,
                2
            );

            $discount = bcadd(
                $discount,
                $lineDiscount,
                2
            );

            $tax = bcadd(
                $tax,
                $lineTax,
                2
            );

            $total = bcadd(
                $total,
                $expectedLineTotal,
                2
            );

            // Debit akun persediaan atau beban.
            if (bccomp($baseAmount, '0.00', 2) > 0) {
                $lines[] = [
                    'account_id' => (int) $account->id,
                    'description' => $detail->description
                        .' - '.$bill->bill_number,
                    'debit' => $baseAmount,
                    'credit' => '0.00',
                ];
            }
        }

        // Validasi total AP Bill terhadap detail.
        $billSubtotal = bcadd(
            (string) $bill->subtotal,
            '0',
            2
        );

        $billDiscount = bcadd(
            (string) $bill->discount_amount,
            '0',
            2
        );

        $billTax = bcadd(
            (string) $bill->tax_amount,
            '0',
            2
        );

        $billTotal = bcadd(
            (string) $bill->total_amount,
            '0',
            2
        );

        if (
            bccomp($subtotal, $billSubtotal, 2) !== 0 ||
            bccomp($discount, $billDiscount, 2) !== 0 ||
            bccomp($tax, $billTax, 2) !== 0 ||
            bccomp($total, $billTotal, 2) !== 0 ||
            bccomp($total, '0.00', 2) <= 0
        ) {
            throw new BusinessException(
                errorCode: 'AP_BILL_TOTAL_INVALID',
                status: 422,
            );
        }

        // Debit PPN Masukan jika terdapat pajak.
        if (bccomp($tax, '0.00', 2) > 0) {
            $lines[] = [
                'account_id' => $this->resolveActivePostingAccountId(
                    '1141',
                    'asset'
                ),
                'description' => 'PPN Masukan '.$bill->bill_number,
                'debit' => $tax,
                'credit' => '0.00',
            ];
        }

        // Kredit utang supplier sesuai klasifikasi vendor.
        $payableAccountCode = $bill->vendor->vendor_type === 'local'
            ? '2111'
            : '2112';

        $lines[] = [
            'account_id' => $this->resolveActivePostingAccountId(
                $payableAccountCode,
                'liability'
            ),
            'description' => 'Utang supplier '.$bill->bill_number,
            'debit' => '0.00',
            'credit' => $total,
        ];

        return $lines;
    }

    /**
     * Mengambil ID COA berdasarkan kode akun.
     * Akun harus aktif, level posting, dan memiliki tipe yang sesuai.
     */
    private function resolveActivePostingAccountId(
        string $code,
        string $accountType
    ): int {
        $account = Account::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->first();

        if (
            $account === null ||
            $account->account_type !== $accountType ||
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
