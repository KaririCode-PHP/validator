<?php

declare(strict_types=1);

namespace KaririCode\Validator\Exception;

use KaririCode\Exception\ValidationException as ValidationBase;

/**
 * Reports processor input that is not an array of fields.
 *
 * Preconditions: built only through the named constructors.
 * Thread-safety: created per failure.
 * Side effects: none.
 * Example:
 * ```php
 * use KaririCode\Validator\Exception\UnsupportedInputException;
 *
 * $failure = UnsupportedInputException::notAnArray('string');
 * assert($failure->getCode() === 3240);
 * ```
 *
 * References: ADR-004, ADR-010; SPEC-001 §5.
 * @api
 */
final class UnsupportedInputException extends ValidationBase implements ValidatorException
{
    /** The debug type of the input the processor cannot take. */
    public private(set) string $givenType = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ValidatorCode::UnsupportedInput, message: $message);
    }

    public static function notAnArray(string $type): self
    {
        $unsupported = new self("The validation processor expects an array of fields, {$type} given.");
        $unsupported->givenType = $type;

        return $unsupported;
    }
}
