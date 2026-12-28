<?php

declare(strict_types=1);

namespace KaririCode\Validator\Core\Rule\Collection;

use KaririCode\Validator\Contract\ValidationContext;
use KaririCode\Validator\Contract\ValidationRule;
use KaririCode\Validator\Core\Result\Violation;

// ── Rule: EachRule ───────────────────────────────────────────────────
// Every item of an array must pass a rule.
// ─────────────────────────────────────────────────────────────────────

/**
 * Applies the inner rule to each item, with the field's context, and
 * fails with one error for the field when any item fails. An empty
 * array passes; add 'count' to require items.
 *
 * Preconditions: none; non-arrays fail.
 *
 * Thread-safety: stateless, if the inner rule is.
 *
 * Side effects: none.
 *
 * Example:
 * ```php
 * use KaririCode\Validator\Core\Rule\Collection\EachRule;
 * use KaririCode\Validator\Core\Rule\String\EmailRule;
 * use KaririCode\Validator\Core\RuleContext;
 *
 * $rule = new EachRule(new EmailRule());
 * assert($rule->validate(['ana@example.com'], new RuleContext()));
 * assert(!$rule->validate(['ana@example.com', 'invalid'], new RuleContext()));
 * ```
 *
 * References: SPEC-002 §7.
 *
 * @api
 */
final readonly class EachRule implements ValidationRule
{
    public function __construct(
        private ValidationRule $innerRule,
    ) {}

    #[\Override]
    public function validate(mixed $value, ValidationContext $context): bool
    {
        return is_array($value) && array_all($value, fn(mixed $item): bool => $this->innerRule->validate($item, $context));
    }

    #[\Override]
    public function violation(ValidationContext $context): Violation
    {
        return new Violation(code: 'collection.each', message: 'Each item in {field} must be valid.');
    }
}
