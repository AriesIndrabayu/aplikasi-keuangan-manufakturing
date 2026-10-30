<?php

namespace Tests\Unit\Http\Resources\Api\V1\Foundation;

use App\Http\Resources\Api\V1\Foundation\FoundationTestResource;
use Illuminate\Http\Request;
use Tests\TestCase;

class FoundationTestResourceTest extends TestCase
{
    public function test_resource_transforms_allowed_fields(): void
    {
        $resource = new FoundationTestResource([
            'message' => 'Production Test',
            'processed' => true,
        ]);

        $result = $resource->toArray(
            (Request::create('/api/v1/foundation/test', 'POST'))
        );

        $this->assertSame(
            'Production Test',
            $result['message']
        );

        $this->assertTrue(
            $result['processed']
        );
    }

    public function test_resource_does_not_expose_unlisted_fields(): void
    {
        $resource = new FoundationTestResource([
            'message' => 'Production Test',
            'processed' => true,
            'password' => 'secret',
            'internal_token' => 'secret-token',
        ]);

        $result = $resource->toArray(
            Request::create('/api/v1/foundation/test', 'POST')
        );

        $this->assertArrayNotHasKey(
            'password',
            $result
        );

        $this->assertArrayNotHasKey(
            'internal_token',
            $result
        );
    }

    public function test_resource_returns_expected_structure(): void
    {
        $resource = new FoundationTestResource([
            'message' => 'Production Test',
            'processed' => true,
        ]);

        $result = $resource->toArray(
            Request::create('/api/v1/foundation/test', 'POST')
        );

        $this->assertSame(
            [
                'message' => 'Production Test',
                'processed' => true,
            ],
            $result
        );
    }
}
