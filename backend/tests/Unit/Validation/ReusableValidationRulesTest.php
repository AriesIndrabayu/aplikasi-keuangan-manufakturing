<?php

namespace Tests\Unit\Validation;

use App\Support\Validation\Rules;
use Tests\TestCase;

class ReusableValidationRulesTest extends TestCase
{
    public function test_required_string_rule_is_reusable(): void
    {
        $this->assertSame(
            [
                'required',
                'string',
                'max:255',
            ],
            Rules::requiredString()
        );
    }

    public function test_required_string_supports_custom_max(): void
    {
        $this->assertSame(
            [
                'required',
                'string',
                'max:100',
            ],
            Rules::requiredString(100)
        );
    }

    public function test_nullable_string_rule_is_reusable(): void
    {
        $this->assertSame(
            [
                'nullable',
                'string',
                'max:255',
            ],
            Rules::nullableString()
        );
    }

    public function test_required_integer_rule_is_reusable(): void
    {
        $this->assertSame(
            [
                'required',
                'integer',
            ],
            Rules::requiredInteger()
        );
    }

    public function test_required_numeric_rule_is_reusable(): void
    {
        $this->assertSame(
            [
                'required',
                'numeric',
            ],
            Rules::requiredNumeric()
        );
    }

    public function test_required_boolean_rule_is_reusable(): void
    {
        $this->assertSame(
            [
                'required',
                'boolean',
            ],
            Rules::requiredBoolean()
        );
    }

    public function test_required_email_rule_is_reusable(): void
    {
        $this->assertSame(
            [
                'required',
                'email',
            ],
            Rules::requiredEmail()
        );
    }

    public function test_required_date_rule_is_reusable(): void
    {
        $this->assertSame(
            [
                'required',
                'date',
            ],
            Rules::requiredDate()
        );
    }

    public function test_required_array_rule_is_reusable(): void
    {
        $this->assertSame(
            [
                'required',
                'array',
            ],
            Rules::requiredArray()
        );
    }

    public function test_rules_can_be_composed(): void
    {
        $this->assertSame(
            [
                'required',
                'string',
                'max:50',
                'alpha_dash',
            ],
            Rules::compose(
                Rules::requiredString(50),
                ['alpha_dash'],
            )
        );
    }
}
