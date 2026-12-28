<?php

declare(strict_types=1);

namespace KaririCode\Validator\Contract;

// ── Contract: MessageResolver ────────────────────────────────────────
// Turns an error code into the message a person reads.
// ─────────────────────────────────────────────────────────────────────

/**
 * Picks the message for an error code in a locale and fills its
 * {placeholders} from the parameters; when it has no message for the
 * code, it fills the fallback the rule wrote. Plug in a translator here.
 *
 * Preconditions: parameters map placeholder names to values; values that
 * are not scalars, lists of scalars or dates are left out; the default
 * implementation also treats null as an empty replacement.
 *
 * Thread-safety: implementations decide; the default one is immutable.
 *
 * Side effects: none.
 *
 * Example:
 * ```php
 * use KaririCode\Validator\Contract\MessageResolver;
 * use KaririCode\Validator\Core\DefaultMessageResolver;
 *
 * $resolver = new DefaultMessageResolver();
 * assert($resolver instanceof MessageResolver);
 * assert($resolver->resolve('string.email', 'Invalid {field}.', ['field' => 'email']) === 'The email must be a valid email address.');
 * ```
 *
 * References: ADR-005.
 *
 * @api
 */
interface MessageResolver
{
    /**
     * Choose a localized error message and resolve its named placeholders.
     *
     * Preconditions: Parameters map placeholder names to values. Null is an empty string in the
     * default implementation; unsupported values leave their placeholders untouched.
     *
     * Thread-safety: Implementations decide; the default one is immutable.
     *
     * Side effects: none.
     *
     * References: ADR-005; SPEC-001 §6.
     *
     * @param array<string, mixed> $parameters
     */
    public function resolve(string $errorCode, string $fallback, array $parameters = [], ?string $locale = null): string;
}
