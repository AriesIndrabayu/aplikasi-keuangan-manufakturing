<?php

namespace Tests\Feature\Api;

use App\Exceptions\Api\ApiExceptionMapper;
use App\Exceptions\Api\BadRequestException;
use App\Exceptions\Api\ConflictException;
use App\Models\LicenseKey;
use App\Services\License\LicenseIntegrityService;
use App\Support\Api\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Tests\TestCase;

class HttpStatusCodeRegressionTest extends TestCase
{
    use RefreshDatabase;

    private LicenseKey $license;

    protected function setUp(): void
    {
        parent::setUp();

        $this->license = LicenseKey::create([
            'key' => 'AJP-HTTP-STATUS-TEST',
            'expired_date' => '2027-09-02',
            'type_signature' => 'production',
            'company_name' => 'PT AJP HTTP Status Test',
            'is_active' => true,
            'is_trial' => false,
            'bind_domain' => null,
            'bind_ip' => null,
            'ecrt' => '',
        ]);

        app(LicenseIntegrityService::class)
            ->refresh($this->license);
    }

    private function licenseHeaders(): array
    {
        return [
            'X-License-Key' => $this->license->key,
        ];
    }

    public function test_200_success_contract(): void
    {
        $response = $this->withHeaders(
            $this->licenseHeaders()
        )->postJson(
            '/api/v1/foundation/test',
            [
                'message' => 'API Foundation Test',
            ],
        );

        $response->assertStatus(200);

        $response->assertJson([
            'data' => [
                'message' => 'API Foundation Test',
                'processed' => true,
            ],
        ]);

        $this->assertStandardMeta($response);
    }

    public function test_201_created_contract(): void
    {
        $response = app(ApiResponse::class)
            ->created([
                'id' => 1,
            ]);

        $this->assertSame(201, $response->getStatusCode());

        $payload = $response->getData(true);

        $this->assertArrayHasKey('data', $payload);
        $this->assertArrayHasKey('meta', $payload);

        $this->assertStandardMetaPayload($payload);
    }

    public function test_204_no_content_contract(): void
    {
        $response = app(ApiResponse::class)
            ->noContent();

        $this->assertSame(204, $response->getStatusCode());
    }

    public function test_400_contract(): void
    {
        $this->assertExceptionStatus(
            new BadRequestException,
            400,
            'BAD_REQUEST',
        );
    }

    public function test_401_contract(): void
    {
        $this->assertExceptionStatus(
            new AuthenticationException,
            401,
            'UNAUTHENTICATED',
        );
    }

    public function test_403_contract(): void
    {
        $this->assertExceptionStatus(
            new AuthorizationException,
            403,
            'FORBIDDEN',
        );
    }

    public function test_404_contract(): void
    {
        $this->assertExceptionStatus(
            new ModelNotFoundException,
            404,
            'RESOURCE_NOT_FOUND',
        );
    }

    public function test_405_contract(): void
    {
        $this->assertExceptionStatus(
            new MethodNotAllowedHttpException(['POST']),
            405,
            'METHOD_NOT_ALLOWED',
        );
    }

    public function test_409_contract(): void
    {
        $this->assertExceptionStatus(
            new ConflictException(
                'PRODUCT_CODE_ALREADY_EXISTS',
                [
                    'code' => 'PRD-001',
                ],
            ),
            409,
            'PRODUCT_CODE_ALREADY_EXISTS',
        );
    }

    public function test_422_contract(): void
    {
        $validator = Validator::make(
            [],
            [
                'message' => ['required'],
            ],
        );

        $exception = new ValidationException($validator);

        $response = app(ApiExceptionMapper::class)
            ->render($exception);

        $this->assertNotNull($response);
        $this->assertSame(422, $response->getStatusCode());

        $payload = $response->getData(true);

        $this->assertSame(
            'VALIDATION_ERROR',
            $payload['error']['code']
        );

        $this->assertArrayHasKey(
            'details',
            $payload['error']
        );

        $this->assertArrayHasKey(
            'message',
            $payload['error']['details']
        );

        $this->assertStandardMetaPayload($payload);
    }

    public function test_429_contract(): void
    {
        $response = app(ApiExceptionMapper::class)
            ->render(
                new TooManyRequestsHttpException(
                    60,
                    'Too many requests.'
                )
            );

        $this->assertNotNull($response);
        $this->assertSame(429, $response->getStatusCode());

        $payload = $response->getData(true);

        $this->assertSame(
            'RATE_LIMIT_EXCEEDED',
            $payload['error']['code']
        );

        $this->assertStandardMetaPayload($payload);

        $this->assertNotNull(
            $response->headers->get('Retry-After')
        );
    }

    public function test_500_contract(): void
    {
        $this->assertExceptionStatus(
            new RuntimeException(
                'Database password=SECRET123 failed.'
            ),
            500,
            'INTERNAL_SERVER_ERROR',
        );
    }

    public function test_502_contract(): void
    {
        $this->assertExceptionStatus(
            new HttpException(
                502,
                'Upstream internal failure.'
            ),
            502,
            'BAD_GATEWAY',
        );
    }

    public function test_503_contract(): void
    {
        $this->assertExceptionStatus(
            new HttpException(
                503,
                'Service internal failure.'
            ),
            503,
            'SERVICE_UNAVAILABLE',
        );
    }

    public function test_504_contract(): void
    {
        $this->assertExceptionStatus(
            new HttpException(
                504,
                'Gateway internal failure.'
            ),
            504,
            'GATEWAY_TIMEOUT',
        );
    }

    protected function assertExceptionStatus(
        \Throwable $exception,
        int $status,
        string $code,
    ): void {
        $response = app(ApiExceptionMapper::class)
            ->render($exception);

        $this->assertNotNull($response);

        $this->assertSame(
            $status,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            $code,
            $payload['error']['code']
        );

        $this->assertArrayHasKey(
            'message',
            $payload['error']
        );

        $this->assertArrayNotHasKey(
            'details',
            $payload['error']
        );

        $this->assertStandardMetaPayload($payload);
    }

    protected function assertStandardMeta($response): void
    {
        $payload = $response->getData(true);

        $this->assertStandardMetaPayload($payload);
    }

    protected function assertStandardMetaPayload(array $payload): void
    {
        $this->assertArrayHasKey('meta', $payload);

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

        $this->assertNotEmpty(
            $payload['meta']['request_id']
        );
    }
}
