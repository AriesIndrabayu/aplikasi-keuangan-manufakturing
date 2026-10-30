<?php

namespace App\Support\Api;

use Illuminate\Validation\Validator;

class ValidationMessageResolver
{
    /**
     * Resolve validation errors using the API validation catalog.
     */
    public function resolve(Validator $validator): array
    {
        $validator->fails();

        $result = [];

        foreach ($validator->failed() as $attribute => $rules) {
            $messages = [];

            foreach ($rules as $rule => $parameters) {
                $message = $this->resolveRuleMessage(
                    $attribute,
                    $rule,
                    $parameters,
                );

                if ($message !== null) {
                    $messages[] = $message;
                }
            }

            if ($messages !== []) {
                $result[$attribute] = $messages;
            }
        }

        return $result;
    }

    /**
     * Resolve a single validation rule message.
     */
    protected function resolveRuleMessage(
        string $attribute,
        string $rule,
        array $parameters = [],
    ): ?string {
        $catalogKey = $this->resolveCatalogKey(
            strtolower($rule),
            $parameters,
        );

        $template = config(
            "validation.messages.{$catalogKey}"
        );

        if ($template === null) {
            return null;
        }

        return $this->replacePlaceholders(
            $template,
            $attribute,
            $parameters,
        );
    }

    /**
     * Resolve catalog key based on validation rule.
     */
    protected function resolveCatalogKey(
        string $rule,
        array $parameters = [],
    ): string {
        if (
            in_array($rule, ['max', 'min'], true)
            && isset($parameters[0])
        ) {
            return "{$rule}.string";
        }

        return $rule;
    }

    /**
     * Replace validation message placeholders.
     */
    protected function replacePlaceholders(
        string $message,
        string $attribute,
        array $parameters = [],
    ): string {
        $replacements = [
            ':attribute' => $this->attributeName($attribute),
        ];

        if (isset($parameters[0])) {
            $replacements[':max'] = $parameters[0];
            $replacements[':min'] = $parameters[0];
        }

        return strtr(
            $message,
            $replacements,
        );
    }

    /**
     * Resolve human-readable attribute name.
     */
    protected function attributeName(string $attribute): string
    {
        return config(
            "validation.attributes.{$attribute}",
            $attribute,
        );
    }
}
