<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Exports;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\FinancialReports\BalanceSheetRequest;
use App\Http\Requests\Api\V1\FinancialReports\CashSummaryRequest;
use App\Http\Requests\Api\V1\FinancialReports\ChangesInEquityRequest;
use App\Http\Requests\Api\V1\FinancialReports\IncomeStatementRequest;
use App\Http\Requests\Api\V1\FinancialReports\PostedTransactionsRequest;
use App\Services\FinancialReports\Contracts\FinancialReportsServiceInterface;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;
use App\Exports\FinancialReports\FinancialReportExcelExport;
use Maatwebsite\Excel\Facades\Excel;

class FinancialReportExportController extends Controller
{
    public function __construct(
        private readonly FinancialReportsServiceInterface $service
    ) {
    }

    public function balanceSheet(BalanceSheetRequest $request): Response
    {
        $asOfDate = $request->validated('as_of_date');
        $data = $this->service->getBalanceSheet($asOfDate);

        return Pdf::loadView('exports.financial-reports.balance-sheet', [
            'companyName' => config('app.name'),
            'asOfDate' => $asOfDate,
            'data' => $data,
        ])->setPaper('a4', 'landscape')
            ->download("neraca-{$asOfDate}.pdf");
    }

    public function incomeStatement(IncomeStatementRequest $request): Response
    {
        $filters = $request->validated();
        $data = $this->service->getIncomeStatement(
            $filters['date_from'],
            $filters['date_to']
        );

        return Pdf::loadView('exports.financial-reports.income-statement', [
            'companyName' => config('app.name'),
            'dateFrom' => $filters['date_from'],
            'dateTo' => $filters['date_to'],
            'data' => $data,
        ])->setPaper('a4', 'landscape')
            ->download("laba-rugi-{$filters['date_from']}-{$filters['date_to']}.pdf");
    }

    public function cashSummary(CashSummaryRequest $request): Response
    {
        $filters = $request->validated();
        $data = $this->service->getCashSummary(
            $filters['date_from'],
            $filters['date_to']
        );

        return Pdf::loadView('exports.financial-reports.cash-summary', [
            'companyName' => config('app.name'),
            'dateFrom' => $filters['date_from'],
            'dateTo' => $filters['date_to'],
            'data' => $data,
        ])->setPaper('a4', 'landscape')
            ->download("ringkasan-kas-{$filters['date_from']}-{$filters['date_to']}.pdf");
    }

    public function changesInEquity(ChangesInEquityRequest $request): Response
    {
        $filters = $request->validated();
        $data = $this->service->getChangesInEquity(
            $filters['date_from'],
            $filters['date_to']
        );

        return Pdf::loadView('exports.financial-reports.changes-in-equity', [
            'companyName' => config('app.name'),
            'dateFrom' => $filters['date_from'],
            'dateTo' => $filters['date_to'],
            'data' => $data,
        ])->setPaper('a4', 'landscape')
            ->download("perubahan-ekuitas-{$filters['date_from']}-{$filters['date_to']}.pdf");
    }

    public function balanceSheetExcel(BalanceSheetRequest $request)
    {
        $data = $this->service->getBalanceSheet(
            $request->validated('as_of_date')
        );

        $rows = array_map(fn ($row) => [
            $row->account_code,
            $row->account_name,
            $row->account_type,
            (float) $row->total_debit,
            (float) $row->total_credit,
            (float) $row->balance,
        ], $data);

        return Excel::download(
            new FinancialReportExcelExport(
                [
                    'Kode Akun',
                    'Nama Akun',
                    'Jenis Akun',
                    'Total Debit',
                    'Total Kredit',
                    'Saldo',
                ],
                $rows,
                ['D', 'E', 'F']
            ),
            'neraca-' . $request->validated('as_of_date') . '.xlsx'
        );
    }

    public function incomeStatementExcel(IncomeStatementRequest $request)
    {
        $filters = $request->validated();

        $data = $this->service->getIncomeStatement(
            $filters['date_from'],
            $filters['date_to']
        );

        $rows = array_map(fn ($row) => [
            $row->account_code,
            $row->account_name,
            $row->account_type,
            (float) $row->total_debit,
            (float) $row->total_credit,
            (float) $row->balance,
        ], $data);

        return Excel::download(
            new FinancialReportExcelExport(
                [
                    'Kode Akun',
                    'Nama Akun',
                    'Jenis Akun',
                    'Total Debit',
                    'Total Kredit',
                    'Saldo',
                ],
                $rows,
                ['D', 'E', 'F']
            ),
            'laba-rugi-' . $filters['date_from'] . '-' . $filters['date_to'] . '.xlsx'
        );
    }

    public function cashSummaryExcel(CashSummaryRequest $request)
    {
        $filters = $request->validated();

        $data = $this->service->getCashSummary(
            $filters['date_from'],
            $filters['date_to']
        );

        $rows = array_map(fn ($row) => [
            $row['account_code'],
            $row['account_name'],
            $row['bank_name'],
            $row['account_number'],
            (float) $row['opening_balance'],
            (float) $row['cash_in'],
            (float) $row['cash_out'],
            (float) $row['transfer_in'],
            (float) $row['transfer_out'],
            (float) $row['closing_balance'],
        ], $data);

        return Excel::download(
            new FinancialReportExcelExport(
                [
                    'Kode Akun',
                    'Nama Akun',
                    'Bank',
                    'No. Rekening',
                    'Saldo Awal',
                    'Cash In',
                    'Cash Out',
                    'Transfer In',
                    'Transfer Out',
                    'Saldo Akhir',
                ],
                $rows,
                ['E', 'F', 'G', 'H', 'I', 'J']
            ),
            'ringkasan-kas-' . $filters['date_from'] . '-' . $filters['date_to'] . '.xlsx'
        );
    }

    public function changesInEquityExcel(ChangesInEquityRequest $request)
    {
        $filters = $request->validated();

        $data = $this->service->getChangesInEquity(
            $filters['date_from'],
            $filters['date_to']
        );

        $rows = array_map(fn ($row) => [
            $row['account_code'],
            $row['account_name'],
            (float) $row['opening_balance'],
            (float) $row['total_debit'],
            (float) $row['total_credit'],
            (float) $row['period_movement'],
            (float) $row['closing_balance'],
        ], $data);

        return Excel::download(
            new FinancialReportExcelExport(
                [
                    'Kode Akun',
                    'Nama Akun',
                    'Saldo Awal',
                    'Total Debit',
                    'Total Kredit',
                    'Pergerakan',
                    'Saldo Akhir',
                ],
                $rows,
                ['C', 'D', 'E', 'F', 'G']
            ),
            'perubahan-ekuitas-' . $filters['date_from'] . '-' . $filters['date_to'] . '.xlsx'
        );
    }

    public function postedTransactions(PostedTransactionsRequest $request): Response
    {
        $filters = $request->validated();
        $data = $this->service->getPostedTransactionsForExport($filters);

        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        $filename = 'posted-transactions-'
            . ($dateFrom ?? 'semua')
            . '-'
            . ($dateTo ?? 'tanggal')
            . '.pdf';

        return Pdf::loadView('exports.financial-reports.posted-transactions', [
            'companyName' => config('app.name'),
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'data' => $data,
        ])->setPaper('a3', 'landscape')
            ->download($filename);
    }

    public function postedTransactionsExcel(PostedTransactionsRequest $request)
    {
        $filters = $request->validated();
        $data = $this->service->getPostedTransactionsForExport($filters);

        $rows = array_map(fn ($row) => [
            $row['journal_entry_id'],
            $row['journal_number'],
            $row['journal_date'],
            $row['source_type'],
            $row['source_id'],
            $row['journal_description'],
            $row['status'],
            $row['reversal_of_id'],
            $row['journal_line_id'],
            $row['account_id'],
            $row['account_code'],
            $row['account_name'],
            $row['line_description'],
            (float) ($row['debit'] ?? 0),
            (float) ($row['credit'] ?? 0),
        ], $data);

        $filename = 'posted-transactions-'
            . ($filters['date_from'] ?? 'semua')
            . '-'
            . ($filters['date_to'] ?? 'tanggal')
            . '.xlsx';

        return Excel::download(
            new FinancialReportExcelExport(
                [
                    'ID Jurnal',
                    'Nomor Jurnal',
                    'Tanggal Jurnal',
                    'Jenis Sumber',
                    'ID Sumber',
                    'Deskripsi Jurnal',
                    'Status',
                    'Reversal Of ID',
                    'ID Baris Jurnal',
                    'ID Akun',
                    'Kode Akun',
                    'Nama Akun',
                    'Deskripsi Baris',
                    'Debit',
                    'Kredit',
                ],
                $rows,
                ['N', 'O']
            ),
            $filename
        );
    }

}
