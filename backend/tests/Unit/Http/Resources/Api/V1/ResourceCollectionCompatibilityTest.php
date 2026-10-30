<?php

namespace Tests\Unit\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\BaseApiResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Tests\TestCase;

class ResourceCollectionCompatibilityTest extends TestCase
{
    public function test_base_resource_supports_standard_resource_collection(): void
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

        $collection = $resource::collection([
            [
                'id' => 1,
                'code' => 'PRD-001',
                'name' => 'Produk A',
            ],
            [
                'id' => 2,
                'code' => 'PRD-002',
                'name' => 'Produk B',
            ],
        ]);

        $this->assertInstanceOf(
            AnonymousResourceCollection::class,
            $collection
        );

        $response = $collection->toResponse(
            Request::create('/api/v1/products', 'GET')
        );

        $payload = $response->getData(true);

        $this->assertArrayHasKey(
            'data',
            $payload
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
    }
}
