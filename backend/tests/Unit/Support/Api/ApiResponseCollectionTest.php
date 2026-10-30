<?php

namespace Tests\Unit\Support\Api;

use App\Http\Resources\Api\V1\Foundation\FoundationTestResource;
use App\Support\Api\ApiResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class ApiResponseCollectionTest extends TestCase
{
    public function test_collection_returns_array_data(): void
    {
        $items = [
            [
                'message' => 'API Foundation Test 1',
                'processed' => true,
            ],
            [
                'message' => 'API Foundation Test 2',
                'processed' => true,
            ],
        ];

        $resource = FoundationTestResource::collection(
            collect($items)
        );

        $response = app(ApiResponse::class)->collection(
            $resource
        );

        $this->assertSame(
            200,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertIsArray(
            $payload['data']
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
            'v1',
            $payload['meta']['api_version']
        );
    }

    public function test_paginated_collection_returns_pagination_meta(): void
    {
        $items = collect([
            [
                'message' => 'API Foundation Test 1',
                'processed' => true,
            ],
            [
                'message' => 'API Foundation Test 2',
                'processed' => true,
            ],
        ]);

        $paginator = new LengthAwarePaginator(
            $items,
            10,
            2,
            1
        );

        $resource = FoundationTestResource::collection(
            $paginator
        );

        $response = app(ApiResponse::class)->collection(
            $resource
        );

        $this->assertSame(
            200,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertIsArray(
            $payload['data']
        );

        $this->assertArrayHasKey(
            'pagination',
            $payload['meta']
        );

        $this->assertSame(
            1,
            $payload['meta']['pagination']['current_page']
        );

        $this->assertSame(
            2,
            $payload['meta']['pagination']['per_page']
        );

        $this->assertSame(
            10,
            $payload['meta']['pagination']['total']
        );

        $this->assertSame(
            5,
            $payload['meta']['pagination']['last_page']
        );
    }

    public function test_empty_collection_returns_empty_array(): void
    {
        $resource = FoundationTestResource::collection(
            collect([])
        );

        $response = app(ApiResponse::class)->collection(
            $resource
        );

        $payload = $response->getData(true);

        $this->assertSame(
            [],
            $payload['data']
        );
    }
}
