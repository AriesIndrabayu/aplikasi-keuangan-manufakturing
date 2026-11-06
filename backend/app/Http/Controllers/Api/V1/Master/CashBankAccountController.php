<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Master;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Master\CashBankAccount\StoreCashBankAccountRequest;
use App\Http\Requests\Api\V1\Master\CashBankAccount\UpdateCashBankAccountRequest;
use App\Http\Resources\Api\V1\Master\CashBankAccountResource;
use App\Services\Master\Contracts\CashBankAccountServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class CashBankAccountController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly CashBankAccountServiceInterface $service
    ) {
        parent::__construct($apiResponse);
    }

    /**
     * Menampilkan daftar Cash & Bank Account.
     */
    public function index(Request $request)
    {
        $accounts = $this->service->paginate(
            (int) $request->input('per_page', 15),
            $request->input('search')
        );

        return $this->collection(
            CashBankAccountResource::collection($accounts)
        );
    }

    /**
     * Menyimpan Cash & Bank Account baru.
     */
    public function store(StoreCashBankAccountRequest $request)
    {
        $cashBankAccount = $this->service->create(
            $request->validated()
        );

        return $this->created(
            new CashBankAccountResource($cashBankAccount)
        );
    }

    /**
     * Menampilkan detail Cash & Bank Account.
     */
    public function show(int $cash_bank_account)
    {
        $cashBankAccount = $this->service->findById(
            $cash_bank_account
        );

        abort_if(! $cashBankAccount, 404);

        return $this->success(
            new CashBankAccountResource($cashBankAccount)
        );
    }

    /**
     * Memperbarui Cash & Bank Account.
     */
    public function update(
        UpdateCashBankAccountRequest $request,
        int $cash_bank_account
    ) {
        $cashBankAccount = $this->service->findById(
            $cash_bank_account
        );

        abort_if(! $cashBankAccount, 404);

        $cashBankAccount = $this->service->update(
            $cashBankAccount,
            $request->validated()
        );

        return $this->success(
            new CashBankAccountResource($cashBankAccount)
        );
    }

    /**
     * Soft delete Cash & Bank Account.
     */
    public function destroy(int $cash_bank_account)
    {
        $cashBankAccount = $this->service->findById(
            $cash_bank_account
        );

        abort_if(! $cashBankAccount, 404);

        $this->service->delete($cashBankAccount);

        return $this->noContent();
    }

    /**
     * Menampilkan Cash & Bank Account yang sudah dihapus.
     */
    public function trashed(Request $request)
    {
        $accounts = $this->service->paginateTrashed(
            (int) $request->input('per_page', 15),
            $request->input('search')
        );

        return $this->collection(
            CashBankAccountResource::collection($accounts)
        );
    }

    /**
     * Restore Cash & Bank Account.
     */
    public function restore(int $cash_bank_account)
    {
        $cashBankAccount = $this->service->findTrashedById(
            $cash_bank_account
        );

        abort_if(! $cashBankAccount, 404);

        $this->service->restore($cashBankAccount);

        $cashBankAccount->refresh()->load('account');

        return $this->success(
            new CashBankAccountResource($cashBankAccount)
        );
    }

    /**
     * Force delete Cash & Bank Account.
     */
    public function forceDestroy(int $cash_bank_account)
    {
        $cashBankAccount = $this->service->findTrashedById(
            $cash_bank_account
        );

        abort_if(! $cashBankAccount, 404);

        $this->service->forceDelete($cashBankAccount);

        return $this->noContent();
    }
}
