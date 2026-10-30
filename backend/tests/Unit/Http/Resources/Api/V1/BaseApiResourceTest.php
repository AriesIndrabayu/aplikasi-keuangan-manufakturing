<?php

namespace Tests\Unit\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\BaseApiResource;
use App\Http\Resources\Api\V1\Foundation\FoundationTestResource;
use Tests\TestCase;

class BaseApiResourceTest extends TestCase
{
    public function test_foundation_resource_extends_base_api_resource(): void
    {
        $this->assertInstanceOf(
            BaseApiResource::class,
            new FoundationTestResource([
                'message' => 'Production Test',
                'processed' => true,
            ])
        );
    }
}
