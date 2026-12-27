<?php

declare(strict_types=1);

namespace KaririCode\Validator\Core\Rule\Logic;

use KaririCode\Validator\Contract\ValidationContext;
use KaririCode\Validator\Contract\ValidationRule;
use KaririCode\Validator\Exception\InvalidRuleException;
use KaririCode\Validator\Core\Result\Violation;

// ── Rule: CompositeRule ──────────────────────────────────────────────
// Several rules reported as one.
// ─────────────────────────────────────────────────────────────────────

/**
 * Passes when every inner rule passes, and reports one error with its own
 * code and message instead of one per inner rule: a "strong password"
 * built from length, pattern and not_empty fails as one requirement.
 *
 * Preconditions: at least one inner rule.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 * ```php
 * use KaririCode\Validator\Core\Rule\Logic\CompositeRule;
 * use KaririCode\Validator\Core\Rule\Logic\CallbackRule;
 * use KaririCode\Validator\Core\Rule\String\LengthRule;
 * use KaririCode\Validator\Core\RuleContext;
 *
 * $rule = new CompositeRule(
 *     'custom.required_digit', 'The {field} must contain a digit.',
 *     new LengthRule(), new CallbackRule(static fn(mixed $v): bool => is_string($v) && preg_match('/\d/', $v) === 1),
 * );
 * $context = new RuleContext(parameters: ['min' => 4]);
 * assert($rule->validate('abc1', $context));
 * assert(!$rule->validate('abcd', $context));
 * ```
 *
 * References: SPEC-002 §1.
 *
 * @api
 */
final readonly class CompositeRule implements ValidationRule
{
    /** @var array<array-key, ValidationRule> */
    private array $rules;

    public function __construct(
        private string $errorCode,
        private string $message,
        ValidationRule ...$rules,
    ) {
        if ($rules === []) {
            throw InvalidRuleException::compositeWithoutRules('CompositeRule');
        }

        $this->rules = $rules;
    }

    #[\Override]
    public function validate(mixed $value, ValidationContext $context): bool
    {
        return array_all($this->rules, static fn(ValidationRule $rule): bool => $rule->validate($value, $context));
    }

    #[\Override]
    public function violation(ValidationContext $context): Violation
    {
        return new Violation(code: $this->errorCode, message: $this->message);
    }
}
