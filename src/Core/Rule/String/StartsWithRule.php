<?php

declare(strict_types=1);

namespace KaririCode\Validator\Core\Rule\String;

use KaririCode\Validator\Exception\InvalidRuleParameterException;
use KaririCode\Validator\Contract\DeclaresParameters;
use KaririCode\Validator\Contract\ValidationContext;
use KaririCode\Validator\Contract\ValidationRule;
use KaririCode\Validator\Core\Result\Violation;

// ── Rule: StartsWithRule ─────────────────────────────────────────────
// A string beginning with a prefix.
// ─────────────────────────────────────────────────────────────────────

/**
 * Checks whether a string starts with the configured prefix.
 * Compares bytes, so the check is case-sensitive.
 *
 * Preconditions: 'prefix' is a non-empty string.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['phone' => [['starts_with', ['prefix' => '+55']]]]
 *
 * References: SPEC-002 §2.
 *
 * @internal
 */
final readonly class StartsWithRule implements ValidationRule, DeclaresParameters
{
    #[\Override]
    public function validate(mixed $value, ValidationContext $context): bool
    {
        $prefix = $this->affix($context, 'prefix');

        return is_string($value) && str_starts_with($value, $prefix);
    }

    #[\Override]
    public function violation(ValidationContext $context): Violation
    {
        return new Violation(code: 'string.starts_with', message: 'The {field} must start with {prefix}.');
    }

    private function affix(ValidationContext $context, string $name): string
    {
        $affix = $context->stringParameter($name);

        return $affix !== '' ? $affix : throw InvalidRuleParameterException::affixEmpty(field: $context->field, parameter: $name);
    }

    #[\Override]
    public function parameterNames(): array
    {
        return ['prefix'];
    }
}
