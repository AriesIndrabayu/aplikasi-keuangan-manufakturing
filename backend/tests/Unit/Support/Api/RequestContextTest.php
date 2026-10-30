<?php

namespace Tests\Unit\Support\Api;

use App\Exceptions\Api\ExceptionLogContext;
use App\Support\Api\RequestContext;
use Illuminate\Http\Request;
use Tests\TestCase;

class RequestContextTest extends TestCase
{
    public function test_request_context_generates_request_id(): void
    {
        $request = Request::create(
            '/api/v1/testing',
            'GET',
        );

        $requestId = RequestContext::requestId($request);

        $this->assertNotEmpty($requestId);

        $this->assertIsString($requestId);

        $this->assertSame(
            $requestId,
            RequestContext::requestId($request),
        );
    }

    public function test_request_context_uses_existing_request_id(): void
    {
        $request = Request::create(
            '/api/v1/testing',
            'GET',
        );

        RequestContext::set(
            '01M0TESTREQUESTID123456789',
            $request,
        );

        $this->assertSame(
            '01M0TESTREQUESTID123456789',
            RequestContext::requestId($request),
        );
    }

    public function test_request_context_reads_request_id_header(): void
    {
        $request = Request::create(
            '/api/v1/testing',
            'GET',
            server: [
                'HTTP_X_REQUEST_ID' => '01M0HEADERREQUESTID123456',
            ],
        );

        $this->assertSame(
            '01M0HEADERREQUESTID123456',
            RequestContext::requestId($request),
        );
    }

    public function test_exception_log_context_contains_request_id(): void
    {
        $request = Request::create(
            '/api/v1/testing',
            'GET',
        );

        RequestContext::set(
            '01M0EXCEPTIONREQUESTID123',
            $request,
        );

        $exception = new \RuntimeException(
            'Database connection failed internally.'
        );

        $context = ExceptionLogContext::make(
            $exception,
            $request,
        );

        $this->assertSame(
            '01M0EXCEPTIONREQUESTID123',
            $context['request_id'],
        );
    }
}
