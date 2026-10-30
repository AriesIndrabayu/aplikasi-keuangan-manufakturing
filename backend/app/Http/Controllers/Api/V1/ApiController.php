<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

abstract class ApiController extends Controller
{
    public function __construct(
        protected ApiResponse $apiResponse,
    ) {}

    protected function success(
        mixed $data,
        array $meta = []
    ) {
        return $this->apiResponse->success(
            data: $data,
            meta: $meta,
        );
    }

    protected function created(
        mixed $data,
        array $meta = []
    ) {
        return $this->apiResponse->created(
            data: $data,
            meta: $meta,
        );
    }

    protected function collection(
        AnonymousResourceCollection $resource,
        array $meta = []
    ) {
        return $this->apiResponse->collection(
            resource: $resource,
            meta: $meta,
        );
    }

    protected function noContent()
    {
        return $this->apiResponse->noContent();
    }
}
