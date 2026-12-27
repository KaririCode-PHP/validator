<?php

declare(strict_types=1);

namespace KaririCode\Validator\Core\Rule\Comparison;

use KaririCode\Validator\Exception\MissingRuleParameterException;
use KaririCode\Validator\Contract\DeclaresParameters;
use KaririCode\Validator\Contract\ValidationContext;
use KaririCode\Validator\Contract\ValidationRule;
use KaririCode\Validator\Core\Result\Violation;

// ── Rule: EqualToRule ────────────────────────────────────────────────
// The value must be identical to an expected one.
// ─────────────────────────────────────────────────────────────────────

/**
 * Compares with === against 'expected', so types matter: 1 is not "1".
 *
 * Preconditions: 'expected' is given, null included.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['terms' => [['equal_to', ['expected' => true]]]]
 *
 * References: SPEC-002 §5.
 *
 * @internal
 */
final readonly class EqualToRule implements ValidationRule, DeclaresParameters
{
    #[\Override]
    public function validate(mixed $value, ValidationContext $context): bool
    {
        return $value === $this->expected($context);
    }

    #[\Override]
    public function violation(ValidationContext $context): Violation
    {
        return new Violation(code: 'comparison.equal_to', message: 'The {field} must be equal to {expected}.');
    }

    private function expected(ValidationContext $context): mixed
    {
        return $context->hasParameter('expected') ? $context->parameter('expected') : throw MissingRuleParameterException::missingParameter(field: $context->field, parameter: 'expected');
    }

    #[\Override]
    public function parameterNames(): array
    {
        return ['expected'];
    }
}
