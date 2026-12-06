<?php

namespace App\Services\AccountReceivable;

use App\Exceptions\Api\BusinessException;
use App\Models\Account;
use App\Models\AccountReceivable\ArInvoice;
use App\Models\AccountReceivable\ArReceipt;
use App\Models\CashBankAccount;
use App\Services\GeneralLedger\Contracts\JournalPostingServiceInterface;
use Illuminate\Support\Facades\DB;

class ArPostingService
{
    public function __construct(
        private readonly JournalPostingServiceInterface $journalPostingService,
    ) {}

    public function postInvoice(int $invoiceId, int $userId): ArInvoice
    {
        return DB::transaction(function () use ($invoiceId, $userId) {
            $invoice = ArInvoice::query()
                ->lockForUpdate()
                ->with('details')
                ->findOrFail($invoiceId);

            $this->ensureDraft($invoice->status);

            if ($invoice->details->isEmpty()) {
                throw new BusinessException(
                    errorCode: 'AR_INVOICE_DETAILS_EMPTY',
                    status: 422,
                );
            }

            $journal = $this->journalPostingService->createDraft([
                'journal_date' => $invoice->invoice_date->toDateString(),
                'source_type' => 'ar_invoice',
                'source_id' => $invoice->id,
                'description' => 'Posting invoice AR '.$invoice->invoice_number,
            ]);

            $journalLines = $this->buildInvoiceJournalLines($invoice);

            $this->journalPostingService->addLines(
                $journal->id,
                $journalLines
            );

            $this->journalPostingService->post(
                $journal->id,
                $userId
            );

            $invoice->forceFill([
                'status' => 'posted',
                'posted_by' => $userId,
                'posted_at' => now(),
            ])->save();

            return $invoice->refresh()->load('details');
        }, 5);
    }

    public function postReceipt(int $receiptId, int $userId): ArReceipt
    {
        return DB::transaction(function () use ($receiptId, $userId) {
            $receipt = ArReceipt::query()
                ->lockForUpdate()
                ->findOrFail($receiptId);

            $this->ensureDraft($receipt->status);

            $journal = $this->journalPostingService->createDraft([
                'journal_date' => $receipt->receipt_date->toDateString(),
                'source_type' => 'ar_receipt',
                'source_id' => $receipt->id,
                'description' => 'Posting penerimaan AR '.$receipt->receipt_number,
            ]);

            $journalLines = $this->buildReceiptJournalLines($receipt);

            $this->journalPostingService->addLines(
                $journal->id,
                $journalLines
            );

            $this->journalPostingService->post(
                $journal->id,
                $userId
            );

            $receipt->forceFill([
                'status' => 'posted',
                'posted_by' => $userId,
                'posted_at' => now(),
            ])->save();

            return $receipt->refresh();
        }, 5);
    }

    private function ensureDraft(string $status): void
    {
        if ($status !== 'draft') {
            throw new BusinessException(
                errorCode: 'AR_DOCUMENT_NOT_DRAFT',
                status: 422,
            );
        }
    }

    private function buildInvoiceJournalLines(ArInvoice $invoice): array
    {
        $subtotal = bcadd((string) $invoice->subtotal, '0', 2);
        $discount = bcadd((string) $invoice->discount_amount, '0', 2);
        $tax = bcadd((string) $invoice->tax_amount, '0', 2);
        $total = bcadd((string) $invoice->total_amount, '0', 2);

        // Total invoice harus sama dengan subtotal - diskon + pajak.
        $expectedTotal = bcadd(
            bcsub($subtotal, $discount, 2),
            $tax,
            2
        );

        if (
            bccomp($subtotal, '0.00', 2) <= 0 ||
            bccomp($discount, '0.00', 2) < 0 ||
            bccomp($tax, '0.00', 2) < 0 ||
            bccomp($total, '0.00', 2) <= 0 ||
            bccomp($discount, $subtotal, 2) > 0 ||
            bccomp($total, $expectedTotal, 2) !== 0
        ) {
            throw new BusinessException(
                errorCode: 'AR_INVOICE_TOTAL_INVALID',
                status: 422,
            );
        }

        $accounts = [
            'receivable' => $this->resolveActivePostingAccountId('1121'),
            'sales' => $this->resolveActivePostingAccountId('4111'),
        ];

        $lines = [
            [
                'account_id' => $accounts['receivable'],
                'description' => 'Piutang invoice '.$invoice->invoice_number,
                'debit' => $total,
                'credit' => '0.00',
            ],
        ];

        if (bccomp($discount, '0.00', 2) > 0) {
            $lines[] = [
                'account_id' => $this->resolveActivePostingAccountId('4112'),
                'description' => 'Diskon penjualan '.$invoice->invoice_number,
                'debit' => $discount,
                'credit' => '0.00',
            ];
        }

        $lines[] = [
            'account_id' => $accounts['sales'],
            'description' => 'Penjualan '.$invoice->invoice_number,
            'debit' => '0.00',
            'credit' => $subtotal,
        ];

        if (bccomp($tax, '0.00', 2) > 0) {
            $lines[] = [
                'account_id' => $this->resolveActivePostingAccountId('2121'),
                'description' => 'PPN keluaran '.$invoice->invoice_number,
                'debit' => '0.00',
                'credit' => $tax,
            ];
        }

        return $lines;
    }

    private function buildReceiptJournalLines(ArReceipt $receipt): array
    {
        $amount = bcadd((string) $receipt->amount, '0', 2);

        if (bccomp($amount, '0.00', 2) <= 0) {
            throw new BusinessException(
                errorCode: 'JOURNAL_LINE_INVALID',
                status: 422,
            );
        }

        $cashBankAccount = CashBankAccount::query()
            ->with('account')
            ->whereKey($receipt->cash_bank_account_id)
            ->where('is_active', true)
            ->first();

        $cashBankCoa = $cashBankAccount?->account;

        if (
            $cashBankCoa === null ||
            ! $cashBankCoa->is_active ||
            Account::getAccountCodeLevel((string) $cashBankCoa->code) !== 4
        ) {
            throw new BusinessException(
                errorCode: 'JOURNAL_ACCOUNT_INVALID',
                status: 422,
            );
        }

        // Receipt yang belum dialokasikan merupakan kredit pelanggan.
        $customerAdvanceAccountId = $this->resolveActivePostingAccountId('2131');

        return [
            [
                'account_id' => (int) $cashBankCoa->id,
                'description' => 'Penerimaan '.$receipt->receipt_number,
                'debit' => $amount,
                'credit' => '0.00',
            ],
            [
                'account_id' => $customerAdvanceAccountId,
                'description' => 'Kredit pelanggan '.$receipt->receipt_number,
                'debit' => '0.00',
                'credit' => $amount,
            ],
        ];
    }

    /**
     * Mengambil ID COA berdasarkan kode akun.
     * Akun harus aktif dan berada pada level posting (level 4).
     */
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
