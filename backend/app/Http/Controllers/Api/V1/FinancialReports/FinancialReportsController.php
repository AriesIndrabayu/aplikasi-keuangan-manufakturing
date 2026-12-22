<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\FinancialReports;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\FinancialReports\BalanceSheetRequest;
use App\Http\Requests\Api\V1\FinancialReports\CashSummaryRequest;
use App\Http\Requests\Api\V1\FinancialReports\ChangesInEquityRequest;
use App\Http\Requests\Api\V1\FinancialReports\IncomeStatementRequest;
use App\Http\Requests\Api\V1\FinancialReports\PostedTransactionsRequest;
use App\Services\FinancialReports\Contracts\FinancialReportsServiceInterface;
use App\Support\Api\ApiResponse;

class FinancialReportsController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly FinancialReportsServiceInterface $service
    ) {
        parent::__construct($apiResponse);
    }

    /**
     * Display balance sheet report.
     */
    public function balanceSheet(BalanceSheetRequest $request)
    {
        $data = $this->service->getBalanceSheet(
            $request->validated('as_of_date')
        );

        return $this->success($data);
    }

    /**
     * Display income statement report.
     */
    public function incomeStatement(IncomeStatementRequest $request)
    {
        $filters = $request->validated();

        $data = $this->service->getIncomeStatement(
            $filters['date_from'],
            $filters['date_to']
        );

        return $this->success($data);
    }

    /**
     * Display cash summary report.
     */
    public function cashSummary(CashSummaryRequest $request)
    {
        $filters = $request->validated();

        $data = $this->service->getCashSummary(
            $filters['date_from'],
            $filters['date_to']
        );

        return $this->success($data);
    }

    /**
     * Display changes in equity report.
     */
    public function changesInEquity(ChangesInEquityRequest $request)
    {
        $filters = $request->validated();

        $data = $this->service->getChangesInEquity(
            $filters['date_from'],
            $filters['date_to']
        );

        return $this->success($data);
    }

    /**
     * Display posted journal transactions.
     */
    public function postedTransactions(PostedTransactionsRequest $request)
    {
        $data = $this->service->getPostedTransactions(
            $request->validated()
        );

        return $this->success($data);
    }
}
