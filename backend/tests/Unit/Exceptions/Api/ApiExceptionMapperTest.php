<?php

namespace Tests\Unit\Exceptions\Api;

use App\Exceptions\Api\ApiExceptionMapper;
use App\Exceptions\Api\BadRequestException;
use App\Exceptions\Api\ConflictException;
use App\Exceptions\Api\DeveloperSecurityException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Tests\TestCase;

class ApiExceptionMapperTest extends TestCase
{
    public function test_bad_request_exception_maps_to_400(): void
    {
        $mapper = app(ApiExceptionMapper::class);

        $response = $mapper->render(
            new BadRequestException
        );

        $this->assertNotNull($response);

        $this->assertSame(
            400,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'BAD_REQUEST',
            $payload['error']['code']
        );

        $this->assertSame(
            'Permintaan tidak dapat diproses.',
            $payload['error']['message']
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

    public function test_authentication_exception_maps_to_401(): void
    {
        $mapper = app(ApiExceptionMapper::class);

        $response = $mapper->render(
            new AuthenticationException
        );

        $this->assertNotNull($response);

        $this->assertSame(
            401,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'UNAUTHENTICATED',
            $payload['error']['code']
        );

        $this->assertSame(
            'Autentikasi diperlukan.',
            $payload['error']['message']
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

    public function test_authorization_exception_maps_to_403(): void
    {
        $mapper = app(ApiExceptionMapper::class);

        $response = $mapper->render(
            new AuthorizationException
        );

        $this->assertNotNull($response);

        $this->assertSame(
            403,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'FORBIDDEN',
            $payload['error']['code']
        );

        $this->assertSame(
            'Anda tidak memiliki izin untuk melakukan tindakan ini.',
            $payload['error']['message']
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

    public function test_model_not_found_exception_maps_to_404(): void
    {
        $mapper = app(ApiExceptionMapper::class);

        $response = $mapper->render(
            new ModelNotFoundException
        );

        $this->assertNotNull($response);

        $this->assertSame(
            404,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'RESOURCE_NOT_FOUND',
            $payload['error']['code']
        );

        $this->assertSame(
            'Data yang diminta tidak ditemukan.',
            $payload['error']['message']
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

    public function test_not_found_http_exception_maps_to_404(): void
    {
        $mapper = app(ApiExceptionMapper::class);

        $response = $mapper->render(
            new NotFoundHttpException
        );

        $this->assertNotNull($response);

        $this->assertSame(
            404,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'RESOURCE_NOT_FOUND',
            $payload['error']['code']
        );

        $this->assertSame(
            'Data yang diminta tidak ditemukan.',
            $payload['error']['message']
        );
    }

    public function test_method_not_allowed_exception_maps_to_405(): void
    {
        $mapper = app(ApiExceptionMapper::class);

        $response = $mapper->render(
            new MethodNotAllowedHttpException(['POST'])
        );

        $this->assertNotNull($response);

        $this->assertSame(
            405,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'METHOD_NOT_ALLOWED',
            $payload['error']['code']
        );

        $this->assertSame(
            'Metode HTTP yang digunakan tidak diizinkan untuk endpoint ini.',
            $payload['error']['message']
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

    public function test_conflict_exception_maps_to_409(): void
    {
        $mapper = app(ApiExceptionMapper::class);

        $response = $mapper->render(
            new ConflictException(
                'PRODUCT_CODE_ALREADY_EXISTS',
                [
                    'code' => 'PRD-001',
                ],
            )
        );

        $this->assertNotNull($response);

        $this->assertSame(
            409,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'PRODUCT_CODE_ALREADY_EXISTS',
            $payload['error']['code']
        );

        $this->assertSame(
            'Kode produk "PRD-001" sudah ada.',
            $payload['error']['message']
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

        $this->assertArrayHasKey(
            'request_id',
            $payload['meta']
        );
    }

    public function test_validation_exception_maps_to_422(): void
    {
        $validator = Validator::make(
            [],
            [
                'message' => ['required'],
            ],
        );

        $exception = new ValidationException($validator);

        $mapper = app(ApiExceptionMapper::class);

        $response = $mapper->render($exception);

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

        $this->assertArrayHasKey(
            'details',
            $payload['error']
        );

        $this->assertArrayHasKey(
            'message',
            $payload['error']['details']
        );

        $this->assertSame(
            'Kolom message wajib diisi.',
            $payload['error']['details']['message'][0]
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

    public function test_too_many_requests_exception_maps_to_429(): void
    {
        $mapper = app(ApiExceptionMapper::class);

        $response = $mapper->render(
            new TooManyRequestsHttpException
        );

        $this->assertNotNull($response);

        $this->assertSame(
            429,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'RATE_LIMIT_EXCEEDED',
            $payload['error']['code']
        );

        $this->assertSame(
            'Terlalu banyak permintaan. Silakan coba lagi nanti.',
            $payload['error']['message']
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

    public function test_too_many_requests_exception_preserves_retry_after_header(): void
    {
        $exception = new TooManyRequestsHttpException(
            headers: [
                'Retry-After' => '60',
            ],
        );

        $mapper = app(ApiExceptionMapper::class);

        $response = $mapper->render($exception);

        $this->assertNotNull($response);

        $this->assertSame(
            429,
            $response->getStatusCode()
        );

        $this->assertSame(
            '60',
            $response->headers->get('Retry-After')
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'RATE_LIMIT_EXCEEDED',
            $payload['error']['code']
        );

        $this->assertSame(
            'Terlalu banyak permintaan. Silakan coba lagi nanti.',
            $payload['error']['message']
        );
    }

    public function test_unknown_exception_maps_to_500(): void
    {
        $mapper = app(ApiExceptionMapper::class);

        $response = $mapper->render(
            new \RuntimeException(
                'Database connection failed internally.'
            )
        );

        $this->assertNotNull($response);

        $this->assertSame(
            500,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'INTERNAL_SERVER_ERROR',
            $payload['error']['code']
        );

        $this->assertSame(
            'Terjadi kesalahan pada server.',
            $payload['error']['message']
        );

        $this->assertArrayNotHasKey(
            'details',
            $payload['error']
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

    public function test_bad_gateway_exception_maps_to_502(): void
    {
        $mapper = app(ApiExceptionMapper::class);

        $response = $mapper->render(
            new HttpException(
                502,
                'Upstream service returned an invalid response.'
            )
        );

        $this->assertNotNull($response);

        $this->assertSame(
            502,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'BAD_GATEWAY',
            $payload['error']['code']
        );

        $this->assertSame(
            'Layanan upstream memberikan respons yang tidak valid.',
            $payload['error']['message']
        );

        $this->assertArrayNotHasKey(
            'details',
            $payload['error']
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

    public function test_service_unavailable_exception_maps_to_503(): void
    {
        $mapper = app(ApiExceptionMapper::class);

        $response = $mapper->render(
            new HttpException(
                503,
                'Service is temporarily unavailable.'
            )
        );

        $this->assertNotNull($response);

        $this->assertSame(
            503,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'SERVICE_UNAVAILABLE',
            $payload['error']['code']
        );

        $this->assertSame(
            'Layanan sedang tidak tersedia.',
            $payload['error']['message']
        );

        $this->assertArrayNotHasKey(
            'details',
            $payload['error']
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

        $this->assertStringNotContainsString(
            'Service is temporarily unavailable.',
            json_encode($payload)
        );
    }

    public function test_gateway_timeout_exception_maps_to_504(): void
    {
        $mapper = app(ApiExceptionMapper::class);

        $response = $mapper->render(
            new HttpException(
                504,
                'Upstream service did not respond in time.'
            )
        );

        $this->assertNotNull($response);

        $this->assertSame(
            504,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'GATEWAY_TIMEOUT',
            $payload['error']['code']
        );

        $this->assertSame(
            'Layanan upstream tidak memberikan respons tepat waktu.',
            $payload['error']['message']
        );

        $this->assertArrayNotHasKey(
            'details',
            $payload['error']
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

        $this->assertStringNotContainsString(
            'Upstream service did not respond in time.',
            json_encode($payload)
        );
    }

    public function test_unknown_api_route_uses_central_error_response(): void
    {
        $response = $this->getJson(
            '/api/v1/testing/route-does-not-exist'
        );

        $response->assertStatus(404);

        $response->assertJson([
            'error' => [
                'code' => 'RESOURCE_NOT_FOUND',
                'message' => 'Data yang diminta tidak ditemukan.',
            ],
        ]);

        $response->assertJsonStructure([
            'error' => [
                'code',
                'message',
            ],
            'meta' => [
                'api_version',
                'timestamp',
                'request_id',
            ],
        ]);
    }

    public function test_wrong_http_method_uses_central_error_response(): void
    {
        $response = $this->getJson(
            '/api/v1/foundation/test'
        );

        $response->assertStatus(405);

        $response->assertJson([
            'error' => [
                'code' => 'METHOD_NOT_ALLOWED',
                'message' => 'Metode HTTP yang digunakan tidak diizinkan untuk endpoint ini.',
            ],
        ]);

        $response->assertJsonStructure([
            'error' => [
                'code',
                'message',
            ],
            'meta' => [
                'api_version',
                'timestamp',
                'request_id',
            ],
        ]);
    }

    public function test_bad_gateway_does_not_expose_upstream_details(): void
    {
        $exception = new HttpException(
            502,
            'Upstream http://internal-service:8080 returned token=SECRET123'
        );

        $response = app(ApiExceptionMapper::class)
            ->render($exception);

        $this->assertNotNull($response);

        $this->assertSame(
            502,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'BAD_GATEWAY',
            $payload['error']['code']
        );

        $this->assertSame(
            'Layanan upstream memberikan respons yang tidak valid.',
            $payload['error']['message']
        );

        $json = json_encode($payload);

        $this->assertStringNotContainsString(
            'internal-service',
            $json
        );

        $this->assertStringNotContainsString(
            'SECRET123',
            $json
        );
    }

    public function test_developer_security_exception_maps_to_400(): void
    {
        $mapper = app(ApiExceptionMapper::class);

        $response = $mapper->render(
            new DeveloperSecurityException(
                'Developer signature is invalid.'
            )
        );

        $this->assertNotNull($response);

        $this->assertSame(
            400,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'BAD_REQUEST',
            $payload['error']['code']
        );

        $this->assertSame(
            'Permintaan tidak dapat diproses.',
            $payload['error']['message']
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
}
