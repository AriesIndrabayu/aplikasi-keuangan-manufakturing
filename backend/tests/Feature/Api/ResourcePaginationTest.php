<?php

namespace Tests\Feature\Api;

use App\Http\Resources\Api\V1\BaseApiResource;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class ResourcePaginationTest extends TestCase
{
    public function test_paginated_resource_contains_pagination_metadata(): void
    {
        $items = collect([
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

        $paginator = new LengthAwarePaginator(
            $items,
            10,
            2,
            1,
            [
                'path' => '/api/v1/products',
            ]
        );

        $resource = new class($paginator) extends BaseApiResource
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

        $response = $resource
            ->collection($paginator)
            ->toResponse(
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

        $this->assertArrayHasKey(
            'meta',
            $payload
        );

        $this->assertSame(
            10,
            $payload['meta']['total']
        );

        $this->assertSame(
            2,
            $payload['meta']['per_page']
        );

        $this->assertSame(
            1,
            $payload['meta']['current_page']
        );

        $this->assertSame(
            5,
            $payload['meta']['last_page']
        );
    }
}
