<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\GeneralLedger;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\GeneralLedger\TrialBalanceRequest;
use App\Http\Resources\Api\V1\GeneralLedger\TrialBalanceResource;
use App\Services\GeneralLedger\Contracts\TrialBalanceServiceInterface;
use App\Support\Api\ApiResponse;

class TrialBalanceController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly TrialBalanceServiceInterface $service
    ) {
        parent::__construct($apiResponse);
    }

    /**
     * Menampilkan laporan neraca saldo berdasarkan periode.
     */
    public function index(TrialBalanceRequest $request)
    {
        $filters = $request->validated();

        $accounts = $this->service->getTrialBalance(
            $filters['date_from'],
            $filters['date_to']
        );

        return $this->success(
            new TrialBalanceResource([
                'period' => [
                    'date_from' => $filters['date_from'],
                    'date_to' => $filters['date_to'],
                ],
                'accounts' => $accounts,
            ])
        );
    }
}
