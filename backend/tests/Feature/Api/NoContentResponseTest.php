<?php

namespace Tests\Feature\Api;

use App\Http\Controllers\Api\V1\ApiController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class NoContentResponseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::delete(
            '/api/v1/test/no-content',
            function () {
                return app(TestNoContentController::class)
                    ->destroy();
            }
        );
    }

    public function test_no_content_returns_204_with_empty_body(): void
    {
        $response = $this->deleteJson(
            '/api/v1/test/no-content'
        );

        $response->assertStatus(204);

        $this->assertSame(
            '',
            $response->getContent()
        );
    }
}

class TestNoContentController extends ApiController
{
    public function destroy()
    {
        return $this->noContent();
    }
}
