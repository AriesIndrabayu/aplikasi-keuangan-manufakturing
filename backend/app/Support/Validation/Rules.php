<?php

namespace App\Support\Validation;

class Rules
{
    /**
     * Standard required string rule.
     */
    public static function requiredString(
        int $max = 255
    ): array {
        return [
            'required',
            'string',
            "max:{$max}",
        ];
    }

    /**
     * Standard nullable string rule.
     */
    public static function nullableString(
        int $max = 255
    ): array {
        return [
            'nullable',
            'string',
            "max:{$max}",
        ];
    }

    /**
     * Standard required integer rule.
     */
    public static function requiredInteger(): array
    {
        return [
            'required',
            'integer',
        ];
    }

    /**
     * Standard nullable integer rule.
     */
    public static function nullableInteger(): array
    {
        return [
            'nullable',
            'integer',
        ];
    }

    /**
     * Standard required numeric rule.
     */
    public static function requiredNumeric(): array
    {
        return [
            'required',
            'numeric',
        ];
    }

    /**
     * Standard nullable numeric rule.
     */
    public static function nullableNumeric(): array
    {
        return [
            'nullable',
            'numeric',
        ];
    }

    /**
     * Standard required boolean rule.
     */
    public static function requiredBoolean(): array
    {
        return [
            'required',
            'boolean',
        ];
    }

    /**
     * Standard nullable boolean rule.
     */
    public static function nullableBoolean(): array
    {
        return [
            'nullable',
            'boolean',
        ];
    }

    /**
     * Standard required email rule.
     */
    public static function requiredEmail(): array
    {
        return [
            'required',
            'email',
        ];
    }

    /**
     * Standard nullable email rule.
     */
    public static function nullableEmail(): array
    {
        return [
            'nullable',
            'email',
        ];
    }

    /**
     * Standard required date rule.
     */
    public static function requiredDate(): array
    {
        return [
            'required',
            'date',
        ];
    }

    /**
     * Standard nullable date rule.
     */
    public static function nullableDate(): array
    {
        return [
            'nullable',
            'date',
        ];
    }

    /**
     * Standard required array rule.
     */
    public static function requiredArray(): array
    {
        return [
            'required',
            'array',
        ];
    }

    /**
     * Standard nullable array rule.
     */
    public static function nullableArray(): array
    {
        return [
            'nullable',
            'array',
        ];
    }

    /**
     * Append additional validation rules.
     */
    public static function compose(
        array $base,
        array $additional = [],
    ): array {
        return array_values([
            ...$base,
            ...$additional,
        ]);
    }
}
