<?php

namespace Tests\Feature\Api;

use App\Http\Resources\Api\V1\BaseApiResource;
use App\Models\LicenseKey;
use App\Services\License\LicenseIntegrityService;
use App\Support\Api\ApiResponse;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class FinalApiResourceVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_single_resource_contract_is_preserved(): void
    {
        $resource = new class(['id' => 1, 'product_code' => 'PRD-001', 'product_name' => 'Produk A', 'internal_status' => 'ACTIVE', 'password' => 'secret', 'created_at' => '2026-08-26 16:00:00']) extends BaseApiResource
        {
            public function toArray(Request $request): array
            {
                return [
                    'id' => $this->resource['id'],
                    'code' => $this->resource['product_code'],
                    'name' => $this->resource['product_name'],
                ];
            }
        };

        $request = Request::create(
            '/api/v1/products/1',
            'GET'
        );

        $data = $resource->resolve($request);

        $response = app(ApiResponse::class)->success(
            data: $data,
        );

        $payload = $response->getData(true);

        $this->assertSame(200, $response->getStatusCode());

        $this->assertSame(
            [
                'id' => 1,
                'code' => 'PRD-001',
                'name' => 'Produk A',
            ],
            $payload['data']
        );

        $this->assertArrayHasKey('meta', $payload);

        $this->assertArrayNotHasKey(
            'internal_status',
            $payload['data']
        );

        $this->assertArrayNotHasKey(
            'password',
            $payload['data']
        );

        $this->assertArrayNotHasKey(
            'created_at',
            $payload['data']
        );
    }

    public function test_resource_collection_contract_is_preserved(): void
    {
        $resource = new class([['id' => 1, 'product_code' => 'PRD-001', 'product_name' => 'Produk A', 'internal_status' => 'ACTIVE'], ['id' => 2, 'product_code' => 'PRD-002', 'product_name' => 'Produk B', 'internal_status' => 'ACTIVE']]) extends BaseApiResource
        {
            public function toArray(Request $request): array
            {
                return [
                    'id' => $this->resource['id'],
                    'code' => $this->resource['product_code'],
                    'name' => $this->resource['product_name'],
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

        $this->assertSame(200, $response->getStatusCode());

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

        $this->assertArrayNotHasKey(
            'internal_status',
            $payload['data'][0]
        );

        $this->assertArrayNotHasKey(
            'internal_status',
            $payload['data'][1]
        );

        $this->assertArrayHasKey(
            'meta',
            $payload
        );
    }

    public function test_nested_resource_contract_is_preserved(): void
    {
        $resource = new class(['id' => 1, 'code' => 'PRD-001', 'name' => 'Produk A', 'category' => ['id' => 10, 'code' => 'CAT-001', 'name' => 'Finished Goods', 'internal_status' => 'ACTIVE', 'secret' => 'internal-secret']]) extends BaseApiResource
        {
            public function toArray(Request $request): array
            {
                return [
                    'id' => $this->resource['id'],
                    'code' => $this->resource['code'],
                    'name' => $this->resource['name'],
                    'category' => [
                        'id' => $this->resource['category']['id'],
                        'code' => $this->resource['category']['code'],
                        'name' => $this->resource['category']['name'],
                    ],
                ];
            }
        };

        $data = $resource->resolve(
            Request::create('/api/v1/products/1', 'GET')
        );

        $this->assertSame(
            [
                'id' => 1,
                'code' => 'PRD-001',
                'name' => 'Produk A',
                'category' => [
                    'id' => 10,
                    'code' => 'CAT-001',
                    'name' => 'Finished Goods',
                ],
            ],
            $data
        );

        $this->assertArrayNotHasKey(
            'internal_status',
            $data['category']
        );

        $this->assertArrayNotHasKey(
            'secret',
            $data['category']
        );
    }

    public function test_resource_response_has_no_duplicate_envelope(): void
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
            Request::create('/api/v1/products/1', 'GET')
        );

        $response = app(ApiResponse::class)->success(
            data: $data,
        );

        $payload = $response->getData(true);

        $this->assertArrayHasKey('data', $payload);
        $this->assertArrayHasKey('meta', $payload);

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

    public function test_foundation_resource_regression_contract_is_preserved(): void
    {
        $license = LicenseKey::create([
            'key' => 'AJP-RESOURCE-TEST',
            'expired_date' => CarbonImmutable::now()
                ->addYear()
                ->toDateString(),
            'type_signature' => 'production',
            'company_name' => 'PT AJP Resource Test',
            'is_active' => true,
            'is_trial' => false,
            'bind_domain' => null,
            'bind_ip' => null,
            'ecrt' => '',
        ]);

        app(LicenseIntegrityService::class)
            ->refresh($license);

        $response = $this->withHeaders([
            'X-License-Key' => $license->key,
        ])->postJson(
            '/api/v1/foundation/test',
            [
                'message' => 'Final Resource Verification',
            ]
        );

        $response->assertSuccessful();

        $response->assertJsonStructure([
            'data',
            'meta' => [
                'api_version',
                'timestamp',
                'request_id',
            ],
        ]);

        $payload = $response->json();

        $this->assertArrayHasKey(
            'message',
            $payload['data']
        );

        $this->assertArrayNotHasKey(
            'password',
            $payload['data']
        );

        $this->assertArrayNotHasKey(
            'token',
            $payload['data']
        );

        $this->assertArrayNotHasKey(
            'api_key',
            $payload['data']
        );
    }
}
