<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Master;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Master\Customer\StoreCustomerRequest;
use App\Http\Requests\Api\V1\Master\Customer\UpdateCustomerRequest;
use App\Http\Resources\Api\V1\Master\CustomerResource;
use App\Services\Master\Contracts\CustomerServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class CustomerController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly CustomerServiceInterface $service
    ) {
        parent::__construct($apiResponse);
    }

    public function index(Request $request)
    {
        $customers = $this->service->paginate(
            (int) $request->input('per_page', 15),
            $request->input('search')
        );

        return $this->collection(CustomerResource::collection($customers));
    }

    public function store(StoreCustomerRequest $request)
    {
        $customer = $this->service->create($request->validated());

        return $this->created(new CustomerResource($customer));
    }

    public function show(int $customer)
    {
        $customerModel = $this->service->findById($customer);

        abort_if($customerModel === null, 404);

        return $this->success(new CustomerResource($customerModel));
    }

    public function update(UpdateCustomerRequest $request, int $customer)
    {
        $customerModel = $this->service->findById($customer);

        abort_if($customerModel === null, 404);

        $customerModel = $this->service->update(
            $customerModel,
            $request->validated()
        );

        return $this->success(new CustomerResource($customerModel));
    }

    public function destroy(int $customer)
    {
        $customerModel = $this->service->findById($customer);

        abort_if($customerModel === null, 404);

        $this->service->delete($customerModel);

        return $this->noContent();
    }

    public function trashed(Request $request)
    {
        $customers = $this->service->paginateTrashed(
            (int) $request->input('per_page', 15),
            $request->input('search')
        );

        return $this->collection(CustomerResource::collection($customers));
    }

    public function restore(int $customer)
    {
        $customerModel = $this->service->findTrashedById($customer);

        abort_if($customerModel === null, 404);

        $this->service->restore($customerModel);
        $customerModel->refresh()->load('taxCode');

        return $this->success(new CustomerResource($customerModel));
    }

    public function forceDestroy(int $customer)
    {
        $customerModel = $this->service->findTrashedById($customer);

        abort_if($customerModel === null, 404);

        $this->service->forceDelete($customerModel);

        return $this->noContent();
    }
}
