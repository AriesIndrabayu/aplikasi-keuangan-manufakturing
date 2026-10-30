<?php

namespace Tests\Unit\Http\Middleware;

use App\Exceptions\Api\BusinessException;
use App\Http\Middleware\EnsureDeveloperAccount;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class EnsureDeveloperAccountTest extends TestCase
{
    public function test_developer_account_is_allowed(): void
    {
        $user = new User;

        $user->forceFill([
            'id' => 1,
            'is_developer' => true,
        ]);

        $request = Request::create(
            '/api/v1/developer/test',
            'GET'
        );

        $request->setUserResolver(
            fn () => $user
        );

        $middleware = app(
            EnsureDeveloperAccount::class
        );

        $response = $middleware->handle(
            $request,
            fn () => new Response('OK', 200)
        );

        $this->assertSame(
            200,
            $response->getStatusCode()
        );

        $this->assertSame(
            'OK',
            $response->getContent()
        );
    }

    public function test_regular_user_is_rejected(): void
    {
        $user = new User;

        $user->forceFill([
            'id' => 2,
            'is_developer' => false,
        ]);

        $request = Request::create(
            '/api/v1/developer/test',
            'GET'
        );

        $request->setUserResolver(
            fn () => $user
        );

        $middleware = app(
            EnsureDeveloperAccount::class
        );

        try {
            $middleware->handle(
                $request,
                fn () => new Response('OK', 200)
            );

            $this->fail(
                'Expected BusinessException was not thrown.'
            );
        } catch (BusinessException $exception) {
            $this->assertSame(
                'DEVELOPER_ACCESS_REQUIRED',
                $exception->errorCode()
            );

            $this->assertSame(
                403,
                $exception->status()
            );
        }
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $request = Request::create(
            '/api/v1/developer/test',
            'GET'
        );

        $request->setUserResolver(
            fn () => null
        );

        $middleware = app(
            EnsureDeveloperAccount::class
        );

        $this->expectException(
            AuthenticationException::class
        );

        $middleware->handle(
            $request,
            fn () => new Response('OK', 200)
        );
    }
}
