<?php

namespace Tests\Unit\Validation;

use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class BaseValidationRulesTest extends TestCase
{
    public function test_required_rule_is_supported(): void
    {
        $validator = Validator::make(
            [],
            [
                'name' => ['required'],
            ],
        );

        $this->assertTrue(
            $validator->fails()
        );

        $this->assertArrayHasKey(
            'name',
            $validator->errors()->messages()
        );
    }

    public function test_string_rule_is_supported(): void
    {
        $validator = Validator::make(
            [
                'name' => 123,
            ],
            [
                'name' => ['string'],
            ],
        );

        $this->assertTrue(
            $validator->fails()
        );
    }

    public function test_integer_rule_is_supported(): void
    {
        $validator = Validator::make(
            [
                'quantity' => 'abc',
            ],
            [
                'quantity' => ['integer'],
            ],
        );

        $this->assertTrue(
            $validator->fails()
        );
    }

    public function test_numeric_rule_is_supported(): void
    {
        $validator = Validator::make(
            [
                'weight' => 'abc',
            ],
            [
                'weight' => ['numeric'],
            ],
        );

        $this->assertTrue(
            $validator->fails()
        );
    }

    public function test_boolean_rule_is_supported(): void
    {
        $validator = Validator::make(
            [
                'active' => 'yes',
            ],
            [
                'active' => ['boolean'],
            ],
        );

        $this->assertTrue(
            $validator->fails()
        );
    }

    public function test_array_rule_is_supported(): void
    {
        $validator = Validator::make(
            [
                'items' => 'not-array',
            ],
            [
                'items' => ['array'],
            ],
        );

        $this->assertTrue(
            $validator->fails()
        );
    }

    public function test_email_rule_is_supported(): void
    {
        $validator = Validator::make(
            [
                'email' => 'invalid-email',
            ],
            [
                'email' => ['email'],
            ],
        );

        $this->assertTrue(
            $validator->fails()
        );
    }

    public function test_date_rule_is_supported(): void
    {
        $validator = Validator::make(
            [
                'date' => 'invalid-date',
            ],
            [
                'date' => ['date'],
            ],
        );

        $this->assertTrue(
            $validator->fails()
        );
    }
}
