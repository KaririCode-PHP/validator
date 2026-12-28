<?php

declare(strict_types=1);

namespace KaririCode\Validator\Core\Rule\Logic;

use KaririCode\Validator\Contract\ValidationContext;
use KaririCode\Validator\Contract\ValidationRule;
use KaririCode\Validator\Exception\InvalidRuleException;
use KaririCode\Validator\Core\Result\Violation;

// ── Rule: AtLeastOneOfRule ───────────────────────────────────────────
// Passes when any of several rules passes.
// ─────────────────────────────────────────────────────────────────────

/**
 * Accepts the value when at least one inner rule accepts it, such as a
 * tax id that may be a CPF or a CNPJ.
 *
 * Preconditions: at least one inner rule.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 * ```php
 * use KaririCode\Validator\Core\Rule\Logic\AtLeastOneOfRule;
 * use KaririCode\Validator\Core\Rule\Logic\CallbackRule;
 * use KaririCode\Validator\Core\Rule\String\EmailRule;
 * use KaririCode\Validator\Core\RuleContext;
 *
 * $rule = new AtLeastOneOfRule(new EmailRule(), new CallbackRule(static fn(mixed $v): bool => $v === 'anonymous'));
 * assert($rule->validate('anonymous', new RuleContext()));
 * assert($rule->validate('ana@example.com', new RuleContext()));
 * assert(!$rule->validate('invalid', new RuleContext()));
 * ```
 *
 * References: SPEC-002 §1.
 *
 * @api
 */
final readonly class AtLeastOneOfRule implements ValidationRule
{
    /** @var array<array-key, ValidationRule> */
    private array $rules;

    public function __construct(ValidationRule ...$rules)
    {
        if ($rules === []) {
            throw InvalidRuleException::compositeWithoutRules('AtLeastOneOfRule');
        }

        $this->rules = $rules;
    }

    #[\Override]
    public function validate(mixed $value, ValidationContext $context): bool
    {
        return array_any($this->rules, static fn(ValidationRule $rule): bool => $rule->validate($value, $context));
    }

    #[\Override]
    public function violation(ValidationContext $context): Violation
    {
        return new Violation(code: 'logic.at_least_one_of', message: 'The {field} must pass at least one of its rules.');
    }
}
