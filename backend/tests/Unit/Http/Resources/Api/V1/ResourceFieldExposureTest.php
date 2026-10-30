<?php

namespace Tests\Unit\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\BaseApiResource;
use Illuminate\Http\Request;
use Tests\TestCase;

class ResourceFieldExposureTest extends TestCase
{
    public function test_resource_exposes_only_explicitly_defined_fields(): void
    {
        $resource = new class(['id' => 1, 'code' => 'PRD-001', 'name' => 'Produk A', 'internal_status' => 'ACTIVE', 'password' => 'secret']) extends BaseApiResource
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

        $result = $resource->toArray(
            Request::create('/api/v1/test', 'GET')
        );

        $this->assertSame(
            [
                'id' => 1,
                'code' => 'PRD-001',
                'name' => 'Produk A',
            ],
            $result
        );

        $this->assertArrayNotHasKey(
            'internal_status',
            $result
        );

        $this->assertArrayNotHasKey(
            'password',
            $result
        );
    }

    public function test_resource_does_not_leak_unspecified_model_attributes(): void
    {
        $resource = new class(['id' => 10, 'code' => 'MCH-001', 'name' => 'Mesin A', 'created_at' => '2026-08-26 14:00:00', 'updated_at' => '2026-08-26 14:00:00', 'deleted_at' => null]) extends BaseApiResource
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

        $result = $resource->toArray(
            Request::create('/api/v1/test', 'GET')
        );

        $this->assertCount(3, $result);

        $this->assertArrayNotHasKey('created_at', $result);
        $this->assertArrayNotHasKey('updated_at', $result);
        $this->assertArrayNotHasKey('deleted_at', $result);
    }
}
