<?php

declare(strict_types=1);

namespace KaririCode\Validator\Core\Rule\String;

use KaririCode\Validator\Contract\DeclaresParameters;
use KaririCode\Validator\Contract\ValidationContext;
use KaririCode\Validator\Contract\ValidationRule;
use KaririCode\Validator\Core\Result\Violation;

// ── Rule: JsonRule ───────────────────────────────────────────────────
// A string that is valid JSON.
// ─────────────────────────────────────────────────────────────────────

/**
 * Accepts any JSON text json_validate() accepts (objects, arrays and
 * scalars, nested up to 512 levels) without decoding it.
 *
 * Preconditions: none; non-strings fail.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['payload' => ['json']]
 *
 * References: RFC 8259; PHP json_validate(); SPEC-002 §2.
 *
 * @internal
 */
final readonly class JsonRule implements ValidationRule, DeclaresParameters
{
    #[\Override]
    public function validate(mixed $value, ValidationContext $context): bool
    {
        return is_string($value) && json_validate($value);
    }

    #[\Override]
    public function violation(ValidationContext $context): Violation
    {
        return new Violation(code: 'string.json', message: 'The {field} must be valid JSON.');
    }

    #[\Override]
    public function parameterNames(): array
    {
        return [];
    }
}
