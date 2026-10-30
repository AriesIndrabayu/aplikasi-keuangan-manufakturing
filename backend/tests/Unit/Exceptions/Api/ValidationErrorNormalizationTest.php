<?php

namespace Tests\Unit\Exceptions\Api;

use App\Exceptions\Api\ApiExceptionMapper;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ValidationErrorNormalizationTest extends TestCase
{
    public function test_validation_exception_is_normalized_to_api_details(): void
    {
        $validator = Validator::make(
            [],
            [
                'message' => [
                    'required',
                ],
            ],
        );

        $exception = new ValidationException($validator);

        $response = app(ApiExceptionMapper::class)
            ->render($exception);

        $this->assertNotNull($response);

        $this->assertSame(
            422,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'VALIDATION_ERROR',
            $payload['error']['code']
        );

        $this->assertSame(
            'Data yang dikirim tidak valid.',
            $payload['error']['message']
        );

        $this->assertSame(
            [
                'Kolom message wajib diisi.',
            ],
            $payload['error']['details']['message']
        );
    }

    public function test_multiple_fields_are_normalized_independently(): void
    {
        $validator = Validator::make(
            [],
            [
                'message' => [
                    'required',
                ],
                'name' => [
                    'required',
                ],
            ],
        );

        $exception = new ValidationException($validator);

        $response = app(ApiExceptionMapper::class)
            ->render($exception);

        $this->assertNotNull($response);

        $payload = $response->getData(true);

        $this->assertSame(
            [
                'Kolom message wajib diisi.',
            ],
            $payload['error']['details']['message']
        );

        $this->assertSame(
            [
                'Kolom name wajib diisi.',
            ],
            $payload['error']['details']['name']
        );
    }
}
