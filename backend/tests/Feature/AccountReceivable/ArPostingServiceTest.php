<?php

namespace Tests\Feature\AccountReceivable;

use App\Exceptions\Api\BusinessException;
use App\Models\Account;
use App\Models\AccountReceivable\ArInvoice;
use App\Models\AccountReceivable\ArInvoiceDetail;
use App\Models\AccountReceivable\ArReceipt;
use App\Models\CashBankAccount;
use App\Services\AccountReceivable\ArPostingService;
use App\Services\GeneralLedger\Contracts\JournalPostingServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class ArPostingServiceTest extends TestCase
{
    use RefreshDatabase;

    private MockInterface $journalPostingService;

    private ArPostingService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journalPostingService = Mockery::mock(
            JournalPostingServiceInterface::class
        );

        $this->app->instance(
            JournalPostingServiceInterface::class,
            $this->journalPostingService
        );

        $this->service = $this->app->make(ArPostingService::class);
    }

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_post_invoice_creates_balanced_journal_lines_and_marks_invoice_posted(): void
    {
        $this->createPostingAccounts();

        $invoice = ArInvoice::factory()->create([
            'status' => 'draft',
            'subtotal' => '100000.00',
            'discount_amount' => '5000.00',
            'tax_amount' => '9500.00',
            'total_amount' => '104500.00',
        ]);

        ArInvoiceDetail::factory()
            ->for($invoice, 'invoice')
            ->create();

        $journal = (object) ['id' => 123];

        $this->journalPostingService
            ->shouldReceive('createDraft')
            ->once()
            ->andReturn($journal);

        $this->journalPostingService
            ->shouldReceive('addLines')
            ->once()
            ->with(123, Mockery::on(function (array $lines): bool {
                $this->assertCount(4, $lines);

                $this->assertSame('104500.00', $lines[0]['debit']);
                $this->assertSame('0.00', $lines[0]['credit']);

                $this->assertSame('5000.00', $lines[1]['debit']);
                $this->assertSame('0.00', $lines[1]['credit']);

                $this->assertSame('0.00', $lines[2]['debit']);
                $this->assertSame('100000.00', $lines[2]['credit']);

                $this->assertSame('0.00', $lines[3]['debit']);
                $this->assertSame('9500.00', $lines[3]['credit']);

                $totalDebit = array_sum(array_map(
                    fn (array $line) => (float) $line['debit'],
                    $lines
                ));

                $totalCredit = array_sum(array_map(
                    fn (array $line) => (float) $line['credit'],
                    $lines
                ));

                $this->assertEquals($totalDebit, $totalCredit);

                return true;
            }));

        $this->journalPostingService
            ->shouldReceive('post')
            ->once()
            ->with(123, 7);

        $result = $this->service->postInvoice($invoice->id, 7);

        $this->assertSame('posted', $result->status);
        $this->assertSame(7, (int) $result->posted_by);
        $this->assertNotNull($result->posted_at);
    }

    public function test_post_invoice_rejects_invalid_total(): void
    {
        $this->createPostingAccounts();

        $invoice = ArInvoice::factory()->create([
            'status' => 'draft',
            'subtotal' => '100000.00',
            'discount_amount' => '5000.00',
            'tax_amount' => '9500.00',
            'total_amount' => '100000.00', // Seharusnya 104500.00
        ]);

        ArInvoiceDetail::factory()
            ->for($invoice, 'invoice')
            ->create();

        $this->expectException(BusinessException::class);

        try {
            $this->service->postInvoice($invoice->id, 7);
        } finally {
            $this->assertDatabaseHas('ar_invoices', [
                'id' => $invoice->id,
                'status' => 'draft',
            ]);
        }
    }

    public function test_post_receipt_uses_selected_cash_bank_coa(): void
    {
        $cashCoa = Account::factory()->create([
            'code' => '1111',
            'name' => 'Test Cash Account',
            'account_type' => 'asset',
            'normal_balance' => 'debit',
            'is_active' => true,
        ]);

        $this->createPostingAccount('1121', 'asset', 'debit');

        $cashBankAccount = CashBankAccount::factory()->create([
            'account_id' => $cashCoa->id,
            'is_active' => true,
        ]);

        $receipt = ArReceipt::factory()->create([
            'status' => 'draft',
            'amount' => '25000.00',
            'cash_bank_account_id' => $cashBankAccount->id,
        ]);

        $journal = (object) ['id' => 456];

        $this->journalPostingService
            ->shouldReceive('createDraft')
            ->once()
            ->andReturn($journal);

        $this->journalPostingService
            ->shouldReceive('addLines')
            ->once()
            ->with(456, Mockery::on(function (array $lines) use ($cashCoa): bool {
                $this->assertCount(2, $lines);

                $this->assertSame($cashCoa->id, $lines[0]['account_id']);
                $this->assertSame('25000.00', $lines[0]['debit']);

                $this->assertSame('0.00', $lines[1]['debit']);
                $this->assertSame('25000.00', $lines[1]['credit']);

                return true;
            }));

        $this->journalPostingService
            ->shouldReceive('post')
            ->once()
            ->with(456, 7);

        $result = $this->service->postReceipt($receipt->id, 7);

        $this->assertSame('posted', $result->status);
        $this->assertSame(7, (int) $result->posted_by);
    }

    private function createPostingAccounts(): void
    {
        $accounts = [
            '1121' => ['asset', 'debit'],
            '4111' => ['revenue', 'credit'],
            '4112' => ['revenue', 'credit'],
            '2121' => ['liability', 'credit'],
        ];

        foreach ($accounts as $code => [$accountType, $normalBalance]) {
            $this->createPostingAccount($code, $accountType, $normalBalance);
        }
    }

    private function createPostingAccount(
        string $code,
        string $accountType,
        string $normalBalance
    ): Account {
        return Account::factory()->create([
            'code' => $code,
            'name' => 'Test Account '.$code,
            'account_type' => $accountType,
            'normal_balance' => $normalBalance,
            'is_active' => true,
        ]);
    }
}
