<?php

namespace Tests\Feature\Api;

use App\Http\Resources\Api\V1\BaseApiResource;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;
use Tests\TestCase;

class ResourceApiResponseIntegrationTest extends TestCase
{
    public function test_resource_can_be_wrapped_by_standard_api_success_response(): void
    {
        $resource = new class(['id' => 1, 'code' => 'PRD-001', 'name' => 'Produk A', 'internal_status' => 'ACTIVE']) extends BaseApiResource
        {
            public function toArray(Request $request): array
            {
                return [
                    'id' => $this->resource['id'],
                    'code' => $this->resource['code'],
                    'name' => $this->resource['name'],
                ];
            }
        };

        $resourceData = $resource->resolve(
            Request::create('/api/v1/test', 'GET')
        );

        $response = app(ApiResponse::class)->success(
            data: $resourceData,
        );

        $payload = $response->getData(true);

        $this->assertSame(
            200,
            $response->getStatusCode()
        );

        $this->assertArrayHasKey(
            'data',
            $payload
        );

        $this->assertSame(
            [
                'id' => 1,
                'code' => 'PRD-001',
                'name' => 'Produk A',
            ],
            $payload['data']
        );

        $this->assertArrayHasKey(
            'meta',
            $payload
        );

        $this->assertArrayHasKey(
            'api_version',
            $payload['meta']
        );

        $this->assertArrayHasKey(
            'timestamp',
            $payload['meta']
        );

        $this->assertArrayHasKey(
            'request_id',
            $payload['meta']
        );

        $this->assertArrayNotHasKey(
            'internal_status',
            $payload['data']
        );
    }

    public function test_resource_collection_can_be_wrapped_by_standard_api_success_response(): void
    {
        $resource = new class([['id' => 1, 'code' => 'PRD-001', 'name' => 'Produk A'], ['id' => 2, 'code' => 'PRD-002', 'name' => 'Produk B']]) extends BaseApiResource
        {
            public function toArray(Request $request): array
            {
                return [
                    'id' => $this->resource['id'],
                    'code' => $this->resource['code'],
                    'name' => $this->resource['name'],
                ];
            }
        };

        $request = Request::create(
            '/api/v1/products',
            'GET'
        );

        $collection = $resource::collection(
            $resource->resource
        );

        $data = $collection->resolve($request);

        $response = app(ApiResponse::class)->success(
            data: $data,
        );

        $payload = $response->getData(true);

        $this->assertSame(
            200,
            $response->getStatusCode()
        );

        $this->assertCount(
            2,
            $payload['data']
        );

        $this->assertSame(
            'PRD-001',
            $payload['data'][0]['code']
        );

        $this->assertSame(
            'PRD-002',
            $payload['data'][1]['code']
        );

        $this->assertArrayHasKey(
            'meta',
            $payload
        );
    }

    public function test_resource_does_not_create_duplicate_response_envelope(): void
    {
        $resource = new class(['id' => 1, 'code' => 'PRD-001', 'name' => 'Produk A']) extends BaseApiResource
        {
            public function toArray(Request $request): array
            {
                return [
                    'id' => $this->resource['id'],
                    'code' => $this->resource['code'],
                    'name' => $this->resource['name'],
                ];
            }
        };

        $data = $resource->resolve(
            Request::create('/api/v1/test', 'GET')
        );

        $response = app(ApiResponse::class)->success(
            data: $data,
        );

        $payload = $response->getData(true);

        $this->assertArrayHasKey(
            'data',
            $payload
        );

        $this->assertArrayHasKey(
            'meta',
            $payload
        );

        $this->assertArrayNotHasKey(
            'error',
            $payload
        );

        $this->assertArrayNotHasKey(
            'api_version',
            $payload['data']
        );

        $this->assertArrayNotHasKey(
            'timestamp',
            $payload['data']
        );

        $this->assertArrayNotHasKey(
            'request_id',
            $payload['data']
        );
    }
}
