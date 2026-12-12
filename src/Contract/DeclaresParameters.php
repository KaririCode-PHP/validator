<?php

declare(strict_types=1);

namespace KaririCode\Validator\Contract;

// ── Contract: DeclaresParameters ─────────────────────────────────────
// Names the parameters a rule reads, so a misspelled one is refused.
// ─────────────────────────────────────────────────────────────────────

/**
 * Lists every parameter name a rule reads. While the engine resolves a
 * field's rules, before it reads the field, it refuses a definition that
 * passes any other name with an InvalidRuleException (VAL_3207), so
 * ['length', ['minimum' => 12, 'max' => 64]] fails at once instead of
 * validating without its lower bound. Every rule registered by alias
 * implements it. A custom rule opts in by implementing it too; a rule
 * that does not, such as CallbackRule or CompositeRule, receives its
 * parameters unchecked, as before.
 *
 * Preconditions: parameterNames() returns the same list on every call,
 * one entry per name the rule reads in validate() and violation(); an
 * empty list when it reads none.
 *
 * Thread-safety: implementations must be stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     final readonly class EvenRule implements ValidationRule, DeclaresParameters
 *     {
 *         // validate() reads $context->intParameter('offset', 0)
 *
 *         public function parameterNames(): array
 *         {
 *             return ['offset'];
 *         }
 *     }
 *
 * References: ADR-009; SPEC-001 §3, §5, §9.
 *
 * @api
 */
interface DeclaresParameters
{
    /**
     * @return list<string>
     */
    public function parameterNames(): array;
}
