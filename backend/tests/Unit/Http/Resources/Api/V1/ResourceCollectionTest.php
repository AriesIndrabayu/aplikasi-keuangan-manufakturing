<?php

namespace Tests\Unit\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\BaseApiResource;
use Illuminate\Http\Request;
use Tests\TestCase;

class ResourceCollectionTest extends TestCase
{
    public function test_resource_collection_transforms_multiple_items(): void
    {
        $items = [
            [
                'id' => 1,
                'code' => 'PRD-001',
                'name' => 'Produk A',
                'internal_status' => 'ACTIVE',
            ],
            [
                'id' => 2,
                'code' => 'PRD-002',
                'name' => 'Produk B',
                'internal_status' => 'ACTIVE',
            ],
        ];

        $resource = new class($items) extends BaseApiResource
        {
            public function toArray(Request $request): array
            {
                return array_map(
                    static fn (array $item): array => [
                        'id' => $item['id'],
                        'code' => $item['code'],
                        'name' => $item['name'],
                    ],
                    $this->resource
                );
            }
        };

        $result = $resource->toArray(
            Request::create('/api/v1/test', 'GET')
        );

        $this->assertCount(2, $result);

        $this->assertSame(
            [
                'id' => 1,
                'code' => 'PRD-001',
                'name' => 'Produk A',
            ],
            $result[0]
        );

        $this->assertSame(
            [
                'id' => 2,
                'code' => 'PRD-002',
                'name' => 'Produk B',
            ],
            $result[1]
        );

        $this->assertArrayNotHasKey(
            'internal_status',
            $result[0]
        );
    }

    public function test_empty_collection_returns_empty_array(): void
    {
        $resource = new class([]) extends BaseApiResource
        {
            public function toArray(Request $request): array
            {
                return array_map(
                    static fn (array $item): array => [
                        'id' => $item['id'],
                        'code' => $item['code'],
                    ],
                    $this->resource
                );
            }
        };

        $result = $resource->toArray(
            Request::create('/api/v1/test', 'GET')
        );

        $this->assertSame([], $result);
    }
}
