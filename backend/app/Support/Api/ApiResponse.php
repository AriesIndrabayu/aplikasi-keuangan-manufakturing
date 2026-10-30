<?php

namespace App\Support\Api;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;

class ApiResponse
{
    public function __construct(
        private ErrorMessageResolver $errorMessageResolver,
    ) {}

    /**
     * Return a standard successful API response.
     */
    public function success(
        mixed $data,
        int $status = 200,
        array $meta = []
    ): JsonResponse {
        return response()->json([
            'data' => $this->normalizeData($data),
            'meta' => $this->buildMeta(
                meta: $meta,
                statusCode: $status,
            ),
        ], $status);
    }

    /**
     * Return a standard 201 Created API response.
     */
    public function created(
        mixed $data,
        array $meta = []
    ): JsonResponse {
        return $this->success(
            data: $data,
            status: 201,
            meta: $meta,
        );
    }

    /**
     * Return a standard collection response.
     */
    public function collection(
        AnonymousResourceCollection $resource,
        array $meta = []
    ): JsonResponse {
        $data = $resource->resolve(request());

        $pagination = $this->paginationMeta(
            $resource->resource
        );

        if ($pagination !== null) {
            $meta['pagination'] = $pagination;
        }

        return response()->json([
            'data' => $data,
            'meta' => $this->buildMeta($meta),
        ]);
    }

    /**
     * Return a standard 204 No Content response.
     */
    public function noContent(): Response
    {
        return response()->noContent();
    }

    /**
     * Normalize API Resource into its data representation.
     */
    protected function normalizeData(mixed $data): mixed
    {
        if ($data instanceof JsonResource) {
            return $data->resolve(request());
        }

        return $data;
    }

    /**
     * Build pagination metadata.
     */
    protected function paginationMeta(
        mixed $resource
    ): ?array {
        if ($resource instanceof LengthAwarePaginator) {
            return [
                'current_page' => $resource->currentPage(),
                'per_page' => $resource->perPage(),
                'total' => $resource->total(),
                'last_page' => $resource->lastPage(),
            ];
        }

        return null;
    }

    /**
     * Build standard API metadata.
     */
    protected function buildMeta(
        array $meta = [],
        ?int $statusCode = null
    ): array {
        // return array_merge([
        //     'api_version' => 'v1',
        //     'timestamp' => now()->toIso8601String(),
        //     'request_id' => $this->requestId(),
        // ], $meta);
        $standard = [
            'api_version' => 'v1',
            'timestamp' => now()->toIso8601String(),
            'request_id' => $this->requestId(),
        ];

        if ($statusCode !== null) {
            $standard['status_code'] = $statusCode;
        }

        return array_merge($standard, $meta);
    }

    /**
     * Resolve the current request ID.
     */
    protected function requestId(): string
    {
        return request()->attributes->get(
            'request_id',
            (string) str()->ulid()
        );
    }

    public function error(
        string $code,
        int $status = 400,
        array $details = [],
        array $replacements = [],
        array $headers = [],
    ): JsonResponse {
        $error = [
            'code' => $code,
            'message' => $this->errorMessageResolver->resolve(
                $code,
                $replacements,
            ),
        ];

        if ($details !== []) {
            $error['details'] = $details;
        }

        return response()->json(
            [
                'error' => $error,
                'meta' => $this->buildMeta(),
            ],
            $status,
            $headers,
        );
    }
}
