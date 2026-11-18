<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\CashManagement;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\CashManagement\StoreCashBankTransferRequest;
use App\Http\Requests\Api\V1\CashManagement\UpdateCashBankTransferRequest;
use App\Http\Resources\Api\V1\CashManagement\CashBankTransferResource;
use App\Services\CashManagement\Contracts\CashBankTransferServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class CashBankTransferController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly CashBankTransferServiceInterface $service
    ) {
        parent::__construct($apiResponse);
    }

    /**
     * Menampilkan daftar Cash Bank Transfer.
     */
    public function index(Request $request)
    {
        $transfers = $this->service->paginate(
            (int) $request->input('per_page', 15),
            $request->input('search'),
            $request->input('status')
        );

        return $this->collection(
            CashBankTransferResource::collection($transfers)
        );
    }

    /**
     * Menyimpan Cash Bank Transfer baru.
     */
    public function store(StoreCashBankTransferRequest $request)
    {
        $transfer = $this->service->create(
            $request->validated()
        );

        return $this->created(
            new CashBankTransferResource($transfer)
        );
    }

    /**
     * Menampilkan detail Cash Bank Transfer.
     */
    public function show(int $cash_bank_transfer)
    {
        $transfer = $this->service->findById(
            $cash_bank_transfer
        );

        return $this->success(
            new CashBankTransferResource($transfer)
        );
    }

    /**
     * Memperbarui Cash Bank Transfer berstatus draft.
     */
    public function update(
        UpdateCashBankTransferRequest $request,
        int $cash_bank_transfer
    ) {
        $transfer = $this->service->update(
            $cash_bank_transfer,
            $request->validated()
        );

        return $this->success(
            new CashBankTransferResource($transfer)
        );
    }

    /**
     * Menghapus Cash Bank Transfer berstatus draft.
     */
    public function destroy(int $cash_bank_transfer)
    {
        $this->service->delete(
            $cash_bank_transfer
        );

        return $this->noContent();
    }

    /**
     * Menampilkan daftar Cash Bank Transfer yang sudah di-soft-delete.
     */
    public function trashed(Request $request)
    {
        $transfers = $this->service->paginateTrashed(
            (int) $request->input('per_page', 15),
            $request->input('search')
        );

        return $this->collection(
            CashBankTransferResource::collection($transfers)
        );
    }

    /**
     * Memposting Cash Bank Transfer ke General Ledger.
     */
    public function post(int $cash_bank_transfer)
    {
        $transfer = $this->service->post(
            $cash_bank_transfer
        );

        return $this->success(
            new CashBankTransferResource($transfer)
        );
    }

    /**
     * Membalik Cash Bank Transfer yang sudah diposting.
     */
    public function reverse(int $cash_bank_transfer)
    {
        $transfer = $this->service->reverse(
            $cash_bank_transfer
        );

        return $this->success(
            new CashBankTransferResource($transfer)
        );
    }

    /**
     * Memulihkan Cash Bank Transfer yang sudah di-soft-delete.
     */
    public function restore(int $id)
    {
        $transfer = $this->service->restore($id);

        return $this->apiResponse->success(
            new CashBankTransferResource($transfer)
        );
    }

    /**
     * Menghapus permanen Cash Bank Transfer yang sudah di-soft-delete.
     */
    public function forceDelete(int $id)
    {
        $this->service->forceDelete($id);

        return $this->apiResponse->noContent();
    }
}
