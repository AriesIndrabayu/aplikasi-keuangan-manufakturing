<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\CashManagement;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\CashManagement\CashBankBalanceRequest;
use App\Http\Resources\Api\V1\CashManagement\CashBankBalanceResource;
use App\Services\CashManagement\Contracts\CashBankBalanceServiceInterface;
use Illuminate\Http\JsonResponse;

class CashBankBalanceController extends ApiController
{
    /**
     * Menampilkan saldo seluruh rekening Kas/Bank
     * berdasarkan rentang tanggal.
     */
    public function index(
        CashBankBalanceRequest $request,
        CashBankBalanceServiceInterface $service
    ): JsonResponse {
        // 1. Ambil parameter yang sudah tervalidasi.
        $validated = $request->validated();

        $dateFrom = $validated['date_from'];
        $dateTo = $validated['date_to'];

        // 2. Ambil hasil perhitungan saldo dari Service.
        $balances = $service->getBalances(
            $dateFrom,
            $dateTo
        );

        // 3. Transformasi hasil menjadi API Resource.
        $resource = CashBankBalanceResource::collection(
            $balances
        );

        // 4. Kembalikan respons API standar.
        return $this->success(
            data: $resource,
            meta: [
                'filters' => [
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo,
                ],
            ]
        );
    }
}
