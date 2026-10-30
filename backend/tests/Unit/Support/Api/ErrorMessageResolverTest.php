<?php

namespace Tests\Unit\Support\Api;

use App\Support\Api\ErrorMessageResolver;
use InvalidArgumentException;
use Tests\TestCase;

class ErrorMessageResolverTest extends TestCase
{
    public function test_resolves_static_message(): void
    {
        $message = app(ErrorMessageResolver::class)->resolve(
            'PRODUCT_NOT_FOUND'
        );

        $this->assertSame(
            'Produk tidak ditemukan.',
            $message
        );
    }

    public function test_resolves_dynamic_message(): void
    {
        $message = app(ErrorMessageResolver::class)->resolve(
            'PRODUCT_CODE_ALREADY_EXISTS',
            [
                'code' => 'PRD-001',
            ]
        );

        $this->assertSame(
            'Kode produk "PRD-001" sudah ada.',
            $message
        );
    }

    public function test_rejects_unregistered_error_code(): void
    {
        $this->expectException(
            InvalidArgumentException::class
        );

        app(ErrorMessageResolver::class)->resolve(
            'UNKNOWN_ERROR_CODE'
        );
    }
}
