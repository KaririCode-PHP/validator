<?php

declare(strict_types=1);

namespace KaririCode\Validator\Core\Result;

use KaririCode\Contract\Result\ValidationResult as ValidationResultContract;

// ── Result: ValidationResult ─────────────────────────────────────────
// Every error a validation found, in the order the rules ran.
// ─────────────────────────────────────────────────────────────────────

/**
 * Collects the errors of one validation, field by field and rule by rule,
 * and answers the questions callers ask of them: is the data valid, what
 * failed on this field, which fields failed, what are the messages per
 * field. Results combine without changing either side. It is the
 * kariricode/contract ValidationResult, so a consumer reads `$isValid` and
 * `$errors` without depending on this package; isValid() answers the same.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable; merge() and with() return new results.
 *
 * Side effects: none.
 *
 * Example:
 * ```php
 * use KaririCode\Validator\Core\Result\ValidationResult;
 * use KaririCode\Validator\Core\Result\ValidationError;
 *
 * $result = new ValidationResult(new ValidationError(field: 'email', errorCode: 'string.email', message: 'Invalid email.'));
 * assert(!$result->isValid());
 * assert($result->messages() === ['email' => ['Invalid email.']]);
 * ```
 *
 * References: ADR-002 (collect-all); SPEC-001 §6;
 * kariricode/contract ADR-010.
 *
 * @api
 */
final readonly class ValidationResult implements ValidationResultContract
{
    /** @var list<ValidationError> */
    public array $errors;

    /** True exactly when there is no error (Spec 4.6.1 E-042). */
    public bool $isValid;

    public function __construct(ValidationError ...$errors)
    {
        $this->errors = array_values($errors);
        $this->isValid = $this->errors === [];
    }

    public function isValid(): bool
    {
        return $this->isValid;
    }

    public function errorCount(): int
    {
        return count($this->errors);
    }

    /**
     * Return every typed validation error for exactly the named field, preserving order.
     *
     * Preconditions: The field name is matched exactly as recorded; an unknown name yields an empty
     * list.
     *
     * Thread-safety: Immutable.
     *
     * Side effects: none.
     *
     * References: ADR-002; SPEC-001 §6.
     *
     * @return list<ValidationError>
     */
    public function errorsFor(string $field): array
    {
        return array_values(array_filter($this->errors, static fn(ValidationError $error): bool => $error->field === $field));
    }

    /**
     * Return the first recorded failure for a field, or null when that field has none.
     *
     * Preconditions: Field names are matched exactly.
     *
     * Thread-safety: Immutable.
     *
     * Side effects: none.
     *
     * References: ADR-002; SPEC-001 §6.
     */
    public function firstErrorFor(string $field): ?ValidationError
    {
        return $this->errorsFor($field)[0] ?? null;
    }

    /**
     * List distinct failed field names in their first-failure order.
     *
     * Preconditions: none; canonical integer keys in the message projection
     * are converted back to string field names.
     *
     * Thread-safety: Immutable.
     *
     * Side effects: none.
     *
     * References: ADR-002; SPEC-001 §6.
     *
     * @return list<string>
     */
    public function failedFields(): array
    {
        return array_map(strval(...), array_keys($this->messages()));
    }

    /**
     * Project localized messages by failed field for presentation.
     *
     * Preconditions: Messages retain their failure order inside each field; fields appear as first
     * encountered. PHP canonicalizes numeric string array keys to integers;
     * use failedFields() for a list of string names.
     *
     * Thread-safety: Immutable.
     *
     * Side effects: none.
     *
     * References: ADR-005; SPEC-001 §6.
     *
     * @return array<array-key, list<string>> field => messages, fields in the order they failed
     */
    public function messages(): array
    {
        $messages = [];

        foreach ($this->errors as $error) {
            $messages[$error->field][] = $error->message;
        }

        return $messages;
    }

    /**
     * Combine errors from two results without deduplicating them.
     *
     * Preconditions: The current result contributes first, followed by the other result in its
     * original order.
     *
     * Thread-safety: Immutable.
     *
     * Side effects: none; neither original result changes.
     *
     * References: ADR-002; SPEC-001 §6.
     */
    public function merge(self $other): self
    {
        return new self(...$this->errors, ...$other->errors);
    }

    public function with(ValidationError $error): self
    {
        return new self(...$this->errors, ...[$error]);
    }
}
