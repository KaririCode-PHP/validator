<?php

declare(strict_types=1);

namespace KaririCode\Validator\Contract;

// ── Contract: RuleRegistry ───────────────────────────────────────────
// Rules by alias, so definitions can name them.
// ─────────────────────────────────────────────────────────────────────

/**
 * Maps the aliases rule definitions use ('email', 'length') to rule
 * instances. Registration is part of setting the engine up; resolving
 * happens on every validation.
 *
 * Preconditions: an alias is registered once.
 *
 * Thread-safety: implementations decide; register before sharing.
 *
 * Side effects: register() changes the registry.
 *
 * Example:
 * ```php
 * use KaririCode\Validator\Contract\RuleRegistry;
 * use KaririCode\Validator\Core\InMemoryRuleRegistry;
 * use KaririCode\Validator\Core\Rule\Logic\CallbackRule;
 * use KaririCode\Validator\Core\RuleContext;
 *
 * $registry = new InMemoryRuleRegistry();
 * assert($registry instanceof RuleRegistry);
 * $registry->register('even', new CallbackRule(static fn (mixed $v): bool => is_int($v) && $v % 2 === 0));
 * assert($registry->resolve('even')->validate(4, new RuleContext()));
 * assert(!$registry->resolve('even')->validate(3, new RuleContext()));
 * ```
 *
 * References: ADR-001; SPEC-002.
 *
 * @api
 */
interface RuleRegistry
{
    public function register(string $alias, ValidationRule $rule): void;

    public function resolve(string $alias): ValidationRule;

    public function has(string $alias): bool;

    /**
     * @return list<string>
     */
    public function aliases(): array;
}
