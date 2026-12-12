<?php

namespace App\Support\Api;

use Illuminate\Validation\Validator;

class ValidationMessageResolver
{
    /**
     * Resolve validation errors using custom messages
     * and the API validation catalog.
     */
    public function resolve(Validator $validator): array
    {
        $validator->fails();

        $result = [];

        foreach ($validator->failed() as $attribute => $rules) {
            $messages = [];

            foreach ($rules as $rule => $parameters) {

                // Prioritaskan pesan custom dari Validator.
                $customMessage = $this->resolveCustomMessage(
                    $validator,
                    $attribute,
                    $rule,
                );

                if ($customMessage !== null) {
                    $messages[] = $customMessage;
                    continue;
                }

                $message = $this->resolveRuleMessage(
                    $validator,
                    $attribute,
                    $rule,
                    $parameters,
                );

                if ($message !== null) {
                    $messages[] = $message;
                }
            }

            // Jika rule tidak ditemukan di katalog, gunakan pesan Laravel (Fallback ke pesan Laravel).
            if ($messages === []) {
                $messages = $validator->errors()->get($attribute);
            }

            if ($messages !== []) {
                $result[$attribute] = array_values(array_unique($messages));
            }
        }

        return $result;
    }

    /**
     * Resolve custom validation message.
     */
    protected function resolveCustomMessage(
        Validator $validator,
        string $attribute,
        string $rule,
    ): ?string {
        $messages = $validator->errors()->get($attribute);

        if ($messages === []) {
            return null;
        }

        $ruleMessage = $validator->getMessageBag()
            ->first($attribute);

        return $ruleMessage !== ''
            ? $ruleMessage
            : null;
    }

    /**
     * Resolve a single validation rule message.
     */
    protected function resolveRuleMessage(
        Validator $validator,
        string $attribute,
        string $rule,
        array $parameters = [],
    ): ?string {
        $catalogKey = $this->resolveCatalogKey(
            $validator,
            $attribute,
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
     * Resolve catalog key based on validation rule and attribute type.
     */
    protected function resolveCatalogKey(
        Validator $validator,
        string $attribute,
        string $rule,
        array $parameters = [],
    ): string {
        if (in_array($rule, ['max', 'min'], true)) {
            $rules = $validator->getRules()[$attribute] ?? [];

            $type = 'numeric';

            foreach ($rules as $attributeRule) {
                $name = strtolower(
                    explode(':', $attributeRule, 2)[0]
                );

                if ($name === 'string') {
                    $type = 'string';
                    break;
                }

                if ($name === 'array') {
                    $type = 'array';
                    break;
                }

                if (in_array(
                    $name,
                    ['integer', 'numeric'],
                    true
                )) {
                    $type = 'numeric';
                }
            }

            return "{$rule}.{$type}";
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
