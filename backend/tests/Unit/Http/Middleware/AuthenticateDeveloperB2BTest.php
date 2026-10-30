<?php

namespace Tests\Unit\Http\Middleware;

use App\Exceptions\Api\DeveloperSecurityException;
use App\Http\Middleware\AuthenticateDeveloperB2B;
use App\Support\Security\DeveloperSignatureVerifier;
use Illuminate\Http\Request;
use Mockery;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class AuthenticateDeveloperB2BTest extends TestCase
{
    public function test_valid_request_is_forwarded_to_next_handler(): void
    {
        $request = Request::create(
            '/api/v1/bootstrap',
            'POST'
        );

        $verifier = Mockery::mock(DeveloperSignatureVerifier::class);

        $verifier
            ->shouldReceive('verify')
            ->once()
            ->with($request);

        $middleware = new AuthenticateDeveloperB2B($verifier);

        $expectedResponse = new Response(
            'OK',
            200
        );

        // $mock = Mockery::mock(
        //     'alias:'.DeveloperSignatureVerifier::class
        // );

        // $mock->shouldReceive('verify')
        //     ->once()
        //     ->with($request);

        $response = $middleware->handle(
            $request,
            function (Request $request) use ($expectedResponse) {
                return $expectedResponse;
            }
        );

        $this->assertSame(
            $expectedResponse,
            $response
        );
    }

    public function test_verification_failure_is_not_bypassed(): void
    {
        $request = Request::create(
            '/api/v1/bootstrap',
            'POST'
        );

        $verifier = Mockery::mock(DeveloperSignatureVerifier::class);

        $verifier
            ->shouldReceive('verify')
            ->once()
            ->with($request)
            ->andThrow(
                new \InvalidArgumentException(
                    'Developer signature is invalid.'
                )
            );

        $middleware = new AuthenticateDeveloperB2B($verifier);

        $exception = new DeveloperSecurityException(
            'Developer signature is invalid.'
        );

        // $mock = Mockery::mock(
        //     'alias:'.DeveloperSignatureVerifier::class
        // );

        // $mock->shouldReceive('verify')
        //     ->once()
        //     ->with($request)
        //     ->andThrow($exception);

        $this->expectException(
            DeveloperSecurityException::class
        );

        $this->expectExceptionMessage(
            'Developer signature is invalid.'
        );

        $middleware->handle(
            $request,
            function () {
                $this->fail(
                    'Next middleware must not be called.'
                );
            }
        );
    }
}
