<?php

declare(strict_types=1);

namespace KaririCode\Validator\Core\Result;

use KaririCode\Contract\Result\ValidationError as ValidationErrorContract;

// ── Result: ValidationError ──────────────────────────────────────────
// One failed rule on one field, with its message resolved.
// ─────────────────────────────────────────────────────────────────────

/**
 * Records that the value of a field broke a rule: the field as written in
 * the rule map, the rule's error code, the message in the configured
 * locale with its placeholders filled, and the parameters the message
 * was filled from. It is the kariricode/contract ValidationError, whose
 * `$code` holds the same value as `$errorCode`.
 *
 * Preconditions: built by the engine; the message is plain text, and
 * whoever renders it into HTML escapes it.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 * ```php
 * use KaririCode\Validator\Core\Result\ValidationError;
 *
 * $error = new ValidationError(field: 'email', errorCode: 'string.email', message: 'The email must be a valid email address.');
 * assert($error->field === 'email');
 * assert($error->code === 'string.email');
 * ```
 *
 * References: ADR-002; SPEC-001 §6; kariricode/contract ADR-010.
 *
 * @api
 */
final readonly class ValidationError implements ValidationErrorContract
{
    /** The error code under the contract's name; the same value as $errorCode. */
    public string $code;

    /**
     * @param array<string, mixed> $parameters
     */
    public function __construct(
        public string $field,
        public string $errorCode,
        public string $message,
        public array $parameters = [],
    ) {
        $this->code = $errorCode;
    }
}
