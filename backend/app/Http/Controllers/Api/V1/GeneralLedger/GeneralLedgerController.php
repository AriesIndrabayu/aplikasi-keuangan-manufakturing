<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\GeneralLedger;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\GeneralLedger\GeneralLedgerSummaryRequest;
use App\Http\Requests\Api\V1\GeneralLedger\IndexGeneralLedgerAccountRequest;
use App\Http\Requests\Api\V1\GeneralLedger\IndexGeneralLedgerTransactionRequest;
use App\Http\Resources\Api\V1\GeneralLedger\GeneralLedgerAccountResource;
use App\Http\Resources\Api\V1\GeneralLedger\GeneralLedgerSummaryResource;
use App\Http\Resources\Api\V1\GeneralLedger\GeneralLedgerTransactionResource;
use App\Services\GeneralLedger\Contracts\GeneralLedgerServiceInterface;
use App\Support\Api\ApiResponse;

class GeneralLedgerController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly GeneralLedgerServiceInterface $service
    ) {
        parent::__construct($apiResponse);
    }

    /**
     * Menampilkan daftar akun buku besar.
     */
    public function index(IndexGeneralLedgerAccountRequest $request)
    {
        $accounts = $this->service->paginateAccounts(
            $request->validated()
        );

        return $this->collection(
            GeneralLedgerAccountResource::collection($accounts)
        );
    }

    /**
     * Menampilkan ringkasan saldo akun buku besar.
     */
    public function summary(
        GeneralLedgerSummaryRequest $request,
        int $account
    ) {
        $summary = $this->service->getAccountSummary(
            $account,
            $request->validated()
        );

        return $this->success(
            new GeneralLedgerSummaryResource($summary)
        );
    }

    /**
     * Menampilkan riwayat transaksi akun beserta saldo berjalan.
     */
    public function transactions(
        IndexGeneralLedgerTransactionRequest $request,
        int $account
    ) {
        $transactions = $this->service->paginateTransactions(
            $account,
            $request->validated()
        );

        return $this->collection(
            GeneralLedgerTransactionResource::collection($transactions)
        );
    }
}
