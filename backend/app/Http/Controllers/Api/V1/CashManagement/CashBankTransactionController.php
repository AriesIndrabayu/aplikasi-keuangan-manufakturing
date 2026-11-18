<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\CashManagement;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\CashManagement\StoreCashBankTransactionRequest;
use App\Http\Requests\Api\V1\CashManagement\UpdateCashBankTransactionRequest;
use App\Http\Resources\Api\V1\CashManagement\CashBankTransactionResource;
use App\Services\CashManagement\Contracts\CashBankTransactionServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class CashBankTransactionController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly CashBankTransactionServiceInterface $service
    ) {
        parent::__construct($apiResponse);
    }

    /**
     * Menampilkan daftar transaksi Cash Bank.
     */
    public function index(Request $request)
    {
        $transactions = $this->service->paginate(
            (int) $request->input('per_page', 15),
            $request->input('search'),
            $request->input('transaction_type'),
            $request->input('status')
        );

        return $this->collection(
            CashBankTransactionResource::collection($transactions)
        );
    }

    /**
     * Menyimpan transaksi Cash Bank baru.
     */
    public function store(StoreCashBankTransactionRequest $request)
    {
        $transaction = $this->service->create(
            $request->validated()
        );

        return $this->created(
            new CashBankTransactionResource($transaction)
        );
    }

    /**
     * Menampilkan detail transaksi.
     */
    public function show(int $cash_bank_transaction)
    {
        $transaction = $this->service->findById(
            $cash_bank_transaction
        );

        abort_if(! $transaction, 404);

        return $this->success(
            new CashBankTransactionResource($transaction)
        );
    }

    /**
     * Memperbarui transaksi draft.
     */
    public function update(
        UpdateCashBankTransactionRequest $request,
        int $cash_bank_transaction
    ) {
        $transaction = $this->service->findById(
            $cash_bank_transaction
        );

        abort_if(! $transaction, 404);

        $transaction = $this->service->update(
            $transaction,
            $request->validated()
        );

        return $this->success(
            new CashBankTransactionResource($transaction)
        );
    }

    /**
     * Menghapus transaksi draft.
     */
    public function destroy(int $cash_bank_transaction)
    {
        $transaction = $this->service->findById(
            $cash_bank_transaction
        );

        abort_if(! $transaction, 404);

        $this->service->delete($transaction);

        return $this->noContent();
    }

    /**
     * Menampilkan daftar transaksi yang sudah di-soft-delete.
     */
    public function trashed(Request $request)
    {
        $transactions = $this->service->paginateTrashed(
            (int) $request->input('per_page', 15),
            $request->input('search'),
            $request->input('transaction_type')
        );

        return $this->collection(
            CashBankTransactionResource::collection($transactions)
        );
    }

    public function restore(int $id)
    {
        $transaction = $this->service->restore($id);

        return $this->apiResponse->success(
            new CashBankTransactionResource($transaction)
        );
    }

    public function forceDelete(int $id)
    {
        $this->service->forceDelete($id);

        return $this->apiResponse->noContent();
    }

    /**
     * Posting transaksi Cash Bank.
     */
    public function post(int $cash_bank_transaction)
    {
        $transaction = $this->service->post(
            $cash_bank_transaction
        );

        return $this->success(
            new CashBankTransactionResource($transaction)
        );
    }

    /**
     * Membalik transaksi Cash Bank yang sudah diposting.
     */
    public function reverse(int $cash_bank_transaction)
    {
        $transaction = $this->service->reverse(
            $cash_bank_transaction
        );

        return $this->success(
            new CashBankTransactionResource($transaction)
        );
    }
}
