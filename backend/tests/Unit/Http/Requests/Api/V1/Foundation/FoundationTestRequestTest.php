<?php

namespace Tests\Unit\Http\Requests\Api\V1\Foundation;

use App\Http\Requests\Api\V1\Foundation\FoundationTestRequest;
use Illuminate\Foundation\Http\FormRequest;
use Tests\TestCase;

class FoundationTestRequestTest extends TestCase
{
    public function test_request_uses_form_request(): void
    {
        $request = new FoundationTestRequest;

        $this->assertInstanceOf(
            FormRequest::class,
            $request
        );
    }

    public function test_request_is_authorized(): void
    {
        $request = new FoundationTestRequest;

        $this->assertTrue(
            $request->authorize()
        );
    }

    public function test_request_contains_standard_rules(): void
    {
        $request = new FoundationTestRequest;

        $this->assertSame(
            [
                'message' => [
                    'required',
                    'string',
                    'max:255',
                ],
            ],
            $request->rules()
        );
    }
}
