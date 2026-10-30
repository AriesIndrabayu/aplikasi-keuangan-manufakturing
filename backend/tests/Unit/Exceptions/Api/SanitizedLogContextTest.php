<?php

namespace Tests\Unit\Exceptions\Api;

use App\Exceptions\Api\SanitizedLogContext;
use Illuminate\Http\Request;
use Tests\TestCase;

class SanitizedLogContextTest extends TestCase
{
    public function test_sensitive_fields_are_redacted(): void
    {
        $request = Request::create(
            '/api/v1/testing',
            'POST',
            [
                'name' => 'Production Test',
                'password' => 'super-secret',
                'password_confirmation' => 'super-secret',
                'token' => 'secret-token',
                'api_key' => 'secret-api-key',
            ],
        );

        $context = SanitizedLogContext::make($request);

        $this->assertSame(
            'Production Test',
            $context['input']['name']
        );

        $this->assertArrayNotHasKey(
            'password',
            $context['input']
        );

        $this->assertArrayNotHasKey(
            'password_confirmation',
            $context['input']
        );

        $this->assertArrayNotHasKey(
            'token',
            $context['input']
        );

        $this->assertArrayNotHasKey(
            'api_key',
            $context['input']
        );
    }

    public function test_nested_sensitive_fields_are_redacted(): void
    {
        $value = [
            'user' => [
                'name' => 'Production Test',
                'password' => 'secret',
                'profile' => [
                    'token' => 'secret-token',
                ],
            ],
        ];

        $sanitized = SanitizedLogContext::sanitize($value);

        $this->assertSame(
            'Production Test',
            $sanitized['user']['name']
        );

        $this->assertSame(
            '[REDACTED]',
            $sanitized['user']['password']
        );

        $this->assertSame(
            '[REDACTED]',
            $sanitized['user']['profile']['token']
        );
    }

    public function test_sensitive_headers_are_redacted(): void
    {
        $request = Request::create(
            '/api/v1/testing',
            'GET',
            server: [
                'HTTP_AUTHORIZATION' => 'Bearer secret-token',
                'HTTP_X_API_KEY' => 'secret-api-key',
                'HTTP_COOKIE' => 'session=secret-session',
            ],
        );

        $context = SanitizedLogContext::make($request);

        $this->assertSame(
            '[REDACTED]',
            $context['headers']['authorization']
        );

        $this->assertSame(
            '[REDACTED]',
            $context['headers']['cookie']
        );

        $this->assertSame(
            '[REDACTED]',
            $context['headers']['x-api-key']
        );
    }
}
