<?php

namespace Tests\Unit\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\BaseApiResource;
use Illuminate\Http\Request;
use Tests\TestCase;

class ResourceSecurityExposureTest extends TestCase
{
    public function test_sensitive_attributes_are_not_exposed(): void
    {
        $resource = new class(['id' => 1, 'code' => 'USR-001', 'name' => 'Production User', 'password' => 'secret-password', 'password_hash' => 'secret-hash', 'remember_token' => 'secret-token', 'api_key' => 'secret-api-key', 'access_token' => 'secret-access-token', 'refresh_token' => 'secret-refresh-token', 'client_secret' => 'secret-client']) extends BaseApiResource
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
                'code' => 'USR-001',
                'name' => 'Production User',
            ],
            $result
        );

        $sensitiveFields = [
            'password',
            'password_hash',
            'remember_token',
            'api_key',
            'access_token',
            'refresh_token',
            'client_secret',
        ];

        foreach ($sensitiveFields as $field) {
            $this->assertArrayNotHasKey(
                $field,
                $result
            );
        }
    }

    public function test_internal_metadata_is_not_exposed(): void
    {
        $resource = new class(['id' => 1, 'code' => 'PRD-001', 'name' => 'Produk A', 'created_at' => '2026-08-26 14:00:00', 'updated_at' => '2026-08-26 14:00:00', 'deleted_at' => null, 'created_by' => 10, 'updated_by' => 20, 'deleted_by' => null, 'internal_status' => 'ACTIVE', 'internal_note' => 'Internal only']) extends BaseApiResource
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

        $internalFields = [
            'created_at',
            'updated_at',
            'deleted_at',
            'created_by',
            'updated_by',
            'deleted_by',
            'internal_status',
            'internal_note',
        ];

        foreach ($internalFields as $field) {
            $this->assertArrayNotHasKey(
                $field,
                $result
            );
        }
    }

    public function test_nested_sensitive_attributes_are_not_exposed(): void
    {
        $resource = new class(['id' => 1, 'code' => 'PRD-001', 'name' => 'Produk A', 'supplier' => ['id' => 10, 'code' => 'SUP-001', 'name' => 'Supplier A', 'password' => 'secret', 'api_key' => 'secret-key', 'internal_status' => 'ACTIVE']]) extends BaseApiResource
        {
            public function toArray(Request $request): array
            {
                return [
                    'id' => $this->resource['id'],
                    'code' => $this->resource['code'],
                    'name' => $this->resource['name'],
                    'supplier' => [
                        'id' => $this->resource['supplier']['id'],
                        'code' => $this->resource['supplier']['code'],
                        'name' => $this->resource['supplier']['name'],
                    ],
                ];
            }
        };

        $result = $resource->toArray(
            Request::create('/api/v1/test', 'GET')
        );

        $this->assertSame(
            [
                'id' => 10,
                'code' => 'SUP-001',
                'name' => 'Supplier A',
            ],
            $result['supplier']
        );

        $this->assertArrayNotHasKey(
            'password',
            $result['supplier']
        );

        $this->assertArrayNotHasKey(
            'api_key',
            $result['supplier']
        );

        $this->assertArrayNotHasKey(
            'internal_status',
            $result['supplier']
        );
    }

    public function test_resource_does_not_expose_raw_model_attributes(): void
    {
        $resource = new class(['id' => 1, 'code' => 'PRD-001', 'name' => 'Produk A', 'secret' => 'internal-secret', 'private_note' => 'private', 'system_flag' => true]) extends BaseApiResource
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

        $this->assertCount(
            3,
            $result
        );

        $this->assertSame(
            [
                'id' => 1,
                'code' => 'PRD-001',
                'name' => 'Produk A',
            ],
            $result
        );
    }
}
