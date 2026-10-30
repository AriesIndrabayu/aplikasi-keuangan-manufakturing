<?php

namespace Tests\Unit\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\BaseApiResource;
use Illuminate\Http\Request;
use Tests\TestCase;

class ResourceAttributeMappingTest extends TestCase
{
    public function test_internal_attributes_can_be_mapped_to_api_attributes(): void
    {
        $resource = new class(['product_code' => 'PRD-001', 'product_name' => 'Produk A']) extends BaseApiResource
        {
            public function toArray(Request $request): array
            {
                return [
                    'code' => $this->resource['product_code'],
                    'name' => $this->resource['product_name'],
                ];
            }
        };

        $result = $resource->toArray(
            Request::create('/api/v1/test', 'GET')
        );

        $this->assertSame(
            'PRD-001',
            $result['code']
        );

        $this->assertSame(
            'Produk A',
            $result['name']
        );

        $this->assertArrayNotHasKey(
            'product_code',
            $result
        );

        $this->assertArrayNotHasKey(
            'product_name',
            $result
        );
    }

    public function test_null_attribute_is_preserved_when_explicitly_exposed(): void
    {
        $resource = new class(['code' => 'PRD-001', 'description' => null]) extends BaseApiResource
        {
            public function toArray(Request $request): array
            {
                return [
                    'code' => $this->resource['code'],
                    'description' => $this->resource['description'],
                ];
            }
        };

        $result = $resource->toArray(
            Request::create('/api/v1/test', 'GET')
        );

        $this->assertSame(
            'PRD-001',
            $result['code']
        );

        $this->assertArrayHasKey(
            'description',
            $result
        );

        $this->assertNull(
            $result['description']
        );
    }
}
