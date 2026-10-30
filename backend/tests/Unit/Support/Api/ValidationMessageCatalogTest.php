<?php

namespace Tests\Unit\Support\Api;

use Tests\TestCase;

class ValidationMessageCatalogTest extends TestCase
{
    public function test_required_message_is_registered(): void
    {
        $message = config(
            'validation.messages.required'
        );

        $this->assertSame(
            'Kolom :attribute wajib diisi.',
            $message
        );
    }

    public function test_string_message_is_registered(): void
    {
        $message = config(
            'validation.messages.string'
        );

        $this->assertSame(
            'Kolom :attribute harus berupa teks.',
            $message
        );
    }

    public function test_message_attribute_is_registered(): void
    {
        $attribute = config(
            'validation.attributes.message'
        );

        $this->assertSame(
            'message',
            $attribute
        );
    }
}
