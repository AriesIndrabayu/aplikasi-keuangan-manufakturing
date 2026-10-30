<?php

namespace Tests\Unit\Support\Api;

use App\Support\Api\ValidationMessageResolver;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ValidationMessageResolverTest extends TestCase
{
    public function test_resolves_required_message_from_catalog(): void
    {
        $validator = Validator::make(
            [],
            [
                'message' => [
                    'required',
                ],
            ],
        );

        $resolver = app(
            ValidationMessageResolver::class
        );

        $messages = $resolver->resolve($validator);

        $this->assertSame(
            [
                'message' => [
                    'Kolom message wajib diisi.',
                ],
            ],
            $messages
        );
    }

    public function test_resolves_string_message_from_catalog(): void
    {
        $validator = Validator::make(
            [
                'message' => 123,
            ],
            [
                'message' => [
                    'string',
                ],
            ],
        );

        $resolver = app(
            ValidationMessageResolver::class
        );

        $messages = $resolver->resolve($validator);

        $this->assertSame(
            [
                'message' => [
                    'Kolom message harus berupa teks.',
                ],
            ],
            $messages
        );
    }

    public function test_resolves_max_string_message_dynamically(): void
    {
        $validator = Validator::make(
            [
                'message' => str_repeat('A', 256),
            ],
            [
                'message' => [
                    'string',
                    'max:255',
                ],
            ],
        );

        $resolver = app(
            ValidationMessageResolver::class
        );

        $messages = $resolver->resolve($validator);

        $this->assertSame(
            [
                'message' => [
                    'Kolom message tidak boleh lebih dari 255 karakter.',
                ],
            ],
            $messages
        );
    }

    public function test_resolves_multiple_fields(): void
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
                    'integer',
                ],
            ],
        );

        $resolver = app(
            ValidationMessageResolver::class
        );

        $messages = $resolver->resolve($validator);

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
            $messages
        );
    }

    public function test_resolves_multiple_fields_with_different_rules(): void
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

        $resolver = app(
            ValidationMessageResolver::class
        );

        $messages = $resolver->resolve($validator);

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
            $messages
        );
    }
}
