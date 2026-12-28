<?php

declare(strict_types=1);

namespace KaririCode\Validator\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

/**
 * Reports a validator container entry resolved to the wrong type.
 *
 * Preconditions: built only through the named constructors.
 * Thread-safety: created per failure.
 * Side effects: none.
 * Example:
 * ```php
 * use KaririCode\Validator\Exception\InvalidBindingException;
 *
 * $failure = InvalidBindingException::invalidBinding('App\\Service', 'string');
 * assert($failure->getCode() === 3221);
 * ```
 *
 * References: ADR-004, ADR-010; SPEC-001 §5.
 * @api
 */
final class InvalidBindingException extends ConfigurationBase implements ValidatorException
{
    /** The container entry that resolved to the wrong type. */
    public private(set) string $serviceId = '';

    /** The debug type the container returned for it. */
    public private(set) string $resolvedType = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ValidatorCode::InvalidBinding, message: $message);
    }

    public static function invalidBinding(string $id, string $type): self
    {
        $invalid = new self('The container resolves ' . self::quote($id) . " to {$type}, which is not an instance of it.");
        $invalid->serviceId = $id;
        $invalid->resolvedType = $type;

        return $invalid;
    }
}
