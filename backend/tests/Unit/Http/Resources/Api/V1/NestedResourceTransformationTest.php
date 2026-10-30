<?php

namespace Tests\Unit\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\BaseApiResource;
use Illuminate\Http\Request;
use Tests\TestCase;

class NestedResourceTransformationTest extends TestCase
{
    public function test_nested_resource_is_transformed_explicitly(): void
    {
        $resource = new class(['id' => 1, 'code' => 'PRD-001', 'name' => 'Produk A', 'category' => ['id' => 10, 'code' => 'CAT-001', 'name' => 'Finished Goods', 'internal_status' => 'ACTIVE']]) extends BaseApiResource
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

        $result = $resource->toArray(
            Request::create('/api/v1/test', 'GET')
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
            $result
        );

        $this->assertArrayNotHasKey(
            'internal_status',
            $result['category']
        );
    }

    public function test_nested_relationship_is_not_exposed_when_not_defined(): void
    {
        $resource = new class(['id' => 1, 'code' => 'PRD-001', 'name' => 'Produk A', 'category' => ['id' => 10, 'name' => 'Finished Goods'], 'supplier' => ['id' => 99, 'name' => 'Internal Supplier']]) extends BaseApiResource
        {
            public function toArray(Request $request): array
            {
                return [
                    'id' => $this->resource['id'],
                    'code' => $this->resource['code'],
                    'name' => $this->resource['name'],
                    'category' => [
                        'id' => $this->resource['category']['id'],
                        'name' => $this->resource['category']['name'],
                    ],
                ];
            }
        };

        $result = $resource->toArray(
            Request::create('/api/v1/test', 'GET')
        );

        $this->assertArrayHasKey(
            'category',
            $result
        );

        $this->assertArrayNotHasKey(
            'supplier',
            $result
        );
    }

    public function test_nested_relationship_can_be_null(): void
    {
        $resource = new class(['id' => 1, 'code' => 'PRD-001', 'category' => null]) extends BaseApiResource
        {
            public function toArray(Request $request): array
            {
                return [
                    'id' => $this->resource['id'],
                    'code' => $this->resource['code'],
                    'category' => $this->resource['category']
                        ? [
                            'id' => $this->resource['category']['id'],
                        ]
                        : null,
                ];
            }
        };

        $result = $resource->toArray(
            Request::create('/api/v1/test', 'GET')
        );

        $this->assertArrayHasKey(
            'category',
            $result
        );

        $this->assertNull(
            $result['category']
        );
    }
}
