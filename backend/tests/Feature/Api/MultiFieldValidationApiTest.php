<?php

namespace Tests\Feature\Api;

use App\Exceptions\Api\ApiExceptionMapper;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MultiFieldValidationApiTest extends TestCase
{
    public function test_multiple_field_validation_returns_standard_api_response(): void
    {
        $validator = Validator::make(
            [],
            [
                'name' => [
                    'required',
                ],
                'code' => [
                    'required',
                ],
                'quantity' => [
                    'required',
                ],
            ],
        );

        $exception = new ValidationException($validator);

        $response = app(
            ApiExceptionMapper::class
        )->render($exception);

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
                'name' => [
                    'Kolom name wajib diisi.',
                ],
                'code' => [
                    'Kolom code wajib diisi.',
                ],
                'quantity' => [
                    'Kolom quantity wajib diisi.',
                ],
            ],
            $payload['error']['details']
        );

        $this->assertSame(
            'v1',
            $payload['meta']['api_version']
        );

        $this->assertArrayHasKey(
            'timestamp',
            $payload['meta']
        );

        $this->assertArrayHasKey(
            'request_id',
            $payload['meta']
        );
    }

    public function test_multiple_field_validation_resolves_different_rules(): void
    {
        $validator = Validator::make(
            [
                'name' => 123,
                'code' => 'ABC',
                'quantity' => 'abc',
            ],
            [
                'name' => [
                    'string',
                ],
                'code' => [
                    'max:2',
                ],
                'quantity' => [
                    'integer',
                ],
            ],
        );

        $exception = new ValidationException($validator);

        $response = app(
            ApiExceptionMapper::class
        )->render($exception);

        $this->assertNotNull($response);

        $payload = $response->getData(true);

        $this->assertSame(
            422,
            $response->getStatusCode()
        );

        $this->assertSame(
            [
                'name' => [
                    'Kolom name harus berupa teks.',
                ],
                'code' => [
                    'Kolom code tidak boleh lebih dari 2 karakter.',
                ],
                'quantity' => [
                    'Kolom quantity harus berupa bilangan bulat.',
                ],
            ],
            $payload['error']['details']
        );
    }
}
