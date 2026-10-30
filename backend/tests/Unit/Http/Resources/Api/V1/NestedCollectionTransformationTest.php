<?php

namespace Tests\Unit\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\BaseApiResource;
use Illuminate\Http\Request;
use Tests\TestCase;

class NestedCollectionTransformationTest extends TestCase
{
    public function test_nested_collection_is_transformed_explicitly(): void
    {
        $resource = new class(['id' => 1, 'code' => 'MCH-001', 'name' => 'Mesin A', 'shifts' => [['id' => 1, 'code' => 'SHIFT-1', 'name' => 'Pagi', 'internal_status' => 'ACTIVE'], ['id' => 2, 'code' => 'SHIFT-2', 'name' => 'Siang', 'internal_status' => 'ACTIVE']]]) extends BaseApiResource
        {
            public function toArray(Request $request): array
            {
                return [
                    'id' => $this->resource['id'],
                    'code' => $this->resource['code'],
                    'name' => $this->resource['name'],
                    'shifts' => array_map(
                        static fn (array $shift): array => [
                            'id' => $shift['id'],
                            'code' => $shift['code'],
                            'name' => $shift['name'],
                        ],
                        $this->resource['shifts']
                    ),
                ];
            }
        };

        $result = $resource->toArray(
            Request::create('/api/v1/test', 'GET')
        );

        $this->assertCount(
            2,
            $result['shifts']
        );

        $this->assertSame(
            'SHIFT-1',
            $result['shifts'][0]['code']
        );

        $this->assertSame(
            'SHIFT-2',
            $result['shifts'][1]['code']
        );

        $this->assertArrayNotHasKey(
            'internal_status',
            $result['shifts'][0]
        );
    }
}
