<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Master;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Master\AccountingPeriod\StoreAccountingPeriodRequest;
use App\Http\Requests\Api\V1\Master\AccountingPeriod\UpdateAccountingPeriodRequest;
use App\Http\Resources\Api\V1\Master\AccountingPeriodResource;
use App\Services\Master\Contracts\AccountingPeriodServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class AccountingPeriodController extends ApiController
{
    public function __construct(ApiResponse $apiResponse, private readonly AccountingPeriodServiceInterface $service) { parent::__construct($apiResponse); }
    public function index(Request $request) { return $this->collection(AccountingPeriodResource::collection($this->service->paginate((int) $request->input('per_page', 15), $request->input('search')))); }
    public function store(StoreAccountingPeriodRequest $request) { return $this->created(new AccountingPeriodResource($this->service->create($request->validated()))); }
    public function show(int $accounting_period) { $item = $this->service->findById($accounting_period); abort_if($item === null, 404); return $this->success(new AccountingPeriodResource($item)); }
    public function update(UpdateAccountingPeriodRequest $request, int $accounting_period) { $item = $this->service->findById($accounting_period); abort_if($item === null, 404); return $this->success(new AccountingPeriodResource($this->service->update($item, $request->validated()))); }
    public function destroy(int $accounting_period) { $item = $this->service->findById($accounting_period); abort_if($item === null, 404); $this->service->delete($item); return $this->noContent(); }
    public function trashed(Request $request) { return $this->collection(AccountingPeriodResource::collection($this->service->paginateTrashed((int) $request->input('per_page', 15), $request->input('search')))); }
    public function restore(int $accounting_period) { $item = $this->service->findTrashedById($accounting_period); abort_if($item === null, 404); $this->service->restore($item); return $this->success(new AccountingPeriodResource($item->refresh()->load('fiscalYear'))); }
    public function forceDestroy(int $accounting_period) { $item = $this->service->findTrashedById($accounting_period); abort_if($item === null, 404); $this->service->forceDelete($item); return $this->noContent(); }
}
