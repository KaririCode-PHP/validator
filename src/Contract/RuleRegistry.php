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
    /**
     * Associate a rule with the alias used by validation definitions.
     *
     * Preconditions: The alias is nonempty and not already registered; replacement is not implied.
     *
     * Thread-safety: Register before sharing the registry.
     *
     * Side effects: Writes the new association.
     *
     * References: ADR-001; SPEC-001 §3.
     */
    public function register(string $alias, ValidationRule $rule): void;

    /**
     * Resolve a rule definition to the registered rule rather than silently skipping it.
     *
     * Preconditions: The alias must exist; an unknown alias is a configuration failure.
     *
     * Thread-safety: Implementations decide; registration must have finished.
     *
     * Side effects: none.
     *
     * References: ADR-001; SPEC-001 §3.
     */
    public function resolve(string $alias): ValidationRule;

    public function has(string $alias): bool;

    /**
     * List all registered aliases as strings.
     *
     * Preconditions: none; numeric aliases remain their exact string names.
     *
     * Thread-safety: Implementations decide; finish registration before sharing.
     *
     * Side effects: none.
     *
     * References: ADR-001; SPEC-001 §3.
     *
     * @return list<string>
     */
    public function aliases(): array;
}
