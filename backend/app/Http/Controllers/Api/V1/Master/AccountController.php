<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Master;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Master\Account\StoreAccountRequest;
use App\Http\Requests\Api\V1\Master\Account\UpdateAccountRequest;
use App\Http\Resources\Api\V1\Master\AccountResource;
use App\Models\Account;
use App\Services\Master\Contracts\AccountServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AccountController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        protected AccountServiceInterface $service,
    ) {
        parent::__construct($apiResponse);
    }

    public function index(Request $request): JsonResponse
    {
        $accounts = $this->service->paginate(
            (int) $request->integer('per_page', 15),
            $request->string('search')->trim()->value()
        );

        return $this->collection(AccountResource::collection($accounts));
    }

    public function store(StoreAccountRequest $request): JsonResponse
    {
        $account = $this->service->create($request->validated());

        return $this->created(new AccountResource($account));
    }

    public function show(int $account): JsonResponse
    {
        $accountModel = $this->service->findById($account);

        if ($accountModel === null) {
            abort(404);
        }

        return $this->success(new AccountResource($accountModel));
    }

    public function update(
        UpdateAccountRequest $request,
        int $account
    ): JsonResponse {
        $accountModel = $this->service->findById($account);

        if ($accountModel === null) {
            abort(404);
        }

        $accountModel = $this->service->update(
            $accountModel,
            $request->validated()
        );

        return $this->success(new AccountResource($accountModel));
    }

    public function destroy(int $account): Response
    {
        $accountModel = $this->service->findById($account);

        if ($accountModel === null) {
            abort(404);
        }

        $this->service->delete($accountModel);

        return $this->noContent();
    }

    public function trashed(Request $request): JsonResponse
    {
        $accounts = $this->service->paginateTrashed(
            (int) $request->integer('per_page', 15),
            $request->string('search')->trim()->value()
        );

        return $this->collection(AccountResource::collection($accounts));
    }

    public function restore(int $account): JsonResponse
    {
        $accountModel = $this->service->findTrashedById($account);

        if ($accountModel === null) {
            abort(404);
        }

        $this->service->restore($accountModel);
        $accountModel->refresh()->load('parent');

        return $this->success(new AccountResource($accountModel));
    }

    public function forceDestroy(int $account): Response
    {
        $accountModel = $this->service->findTrashedById($account);

        if ($accountModel === null) {
            abort(404);
        }

        $this->service->forceDelete($accountModel);

        return $this->noContent();
    }
}
