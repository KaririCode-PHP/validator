<?php

declare(strict_types=1);

namespace KaririCode\Validator\Core\Rule\Collection;

use KaririCode\Validator\Contract\DeclaresParameters;
use KaririCode\Validator\Contract\ValidationContext;
use KaririCode\Validator\Contract\ValidationRule;
use KaririCode\Validator\Core\Result\Violation;
use Throwable;

// ── Rule: UniqueElementsRule ─────────────────────────────────────────
// An array without repeated items.
// ─────────────────────────────────────────────────────────────────────

/**
 * Fails when two items are identical: scalars and arrays compare by
 * type and value (1, "1" and 1.0 are three items), objects by identity.
 *
 * Preconditions: none; non-arrays and items that cannot be compared fail.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['emails' => ['unique']]
 *
 * References: SPEC-002 §7.
 *
 * @internal
 */
final readonly class UniqueElementsRule implements ValidationRule, DeclaresParameters
{
    #[\Override]
    public function validate(mixed $value, ValidationContext $context): bool
    {
        if (!is_array($value)) {
            return false;
        }

        $seen = [];

        /** @var mixed $item Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($value as $item) {
            try {
                $key = is_object($item) ? spl_object_id($item) : serialize($item);
            } catch (Throwable) {
                // A nested object can refuse serialization or throw from __serialize().
                return false;
            }

            if (isset($seen[$key])) {
                return false;
            }

            $seen[$key] = $key;
        }

        return true;
    }

    #[\Override]
    public function violation(ValidationContext $context): Violation
    {
        return new Violation(code: 'collection.unique', message: 'The {field} must contain only unique values.');
    }

    #[\Override]
    public function parameterNames(): array
    {
        return [];
    }
}
