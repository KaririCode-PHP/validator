<?php

declare(strict_types=1);

namespace KaririCode\Validator\Contract;

use KaririCode\Validator\Core\Result\Violation;

// ── Contract: ValidationRule ─────────────────────────────────────────
// One check a value passes or fails.
// ─────────────────────────────────────────────────────────────────────

/**
 * Checks one value and, when the value fails, describes the failure: an
 * error code, an English message with {placeholders}, and the values the
 * placeholders take. Rules hold no state between calls, so one instance
 * serves every field and every request; whatever varies per use comes in
 * the context's parameters.
 *
 * Preconditions: validate() receives any value, including null; a rule
 * returns false for the types it does not handle instead of throwing.
 * violation() is called only after validate() returned false, with the
 * same context.
 *
 * Thread-safety: implementations must be stateless.
 *
 * Side effects: none; a rule never changes the value.
 *
 * Example:
 * ```php
 * use KaririCode\Validator\Contract\ValidationRule;
 * use KaririCode\Validator\Contract\ValidationContext;
 * use KaririCode\Validator\Core\Result\Violation;
 * use KaririCode\Validator\Core\RuleContext;
 *
 * final readonly class EvenRule implements ValidationRule
 * {
 *     public function validate(mixed $value, ValidationContext $context): bool
 *     {
 *         return is_int($value) && $value % 2 === 0;
 *     }
 *
 *     public function violation(ValidationContext $context): Violation
 *     {
 *         return new Violation('custom.even', 'The {field} must be even.');
 *     }
 * }
 *
 * $rule = new EvenRule();
 * assert($rule->validate(4, new RuleContext()));
 * assert(!$rule->validate(3, new RuleContext()));
 * ```
 *
 * References: ADR-001; SPEC-001 §3.
 *
 * @api
 */
interface ValidationRule
{
    /**
     * Decide whether a field value satisfies the rule given its context.
     *
     * Preconditions: All input types including null are permitted. Unsupported value types fail
     * rather than throw; malformed rule parameters remain configuration errors.
     *
     * Thread-safety: Implementations must be stateless.
     *
     * Side effects: Does not mutate the value or context.
     *
     * References: ADR-001; SPEC-001 §3.
     */
    public function validate(mixed $value, ValidationContext $context): bool;

    /**
     * Describe a failed rule for the engine to localize.
     *
     * Preconditions: Call only after validate() returned false, using the same context.
     *
     * Thread-safety: Implementations must be stateless.
     *
     * Side effects: none.
     *
     * References: ADR-005; SPEC-001 §6.
     */
    public function violation(ValidationContext $context): Violation;
}
