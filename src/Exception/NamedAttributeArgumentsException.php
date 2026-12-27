<?php

declare(strict_types=1);

namespace KaririCode\Validator\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

/**
 * Rejects named arguments the validation attribute does not accept.
 *
 * Preconditions: built only through the named constructors.
 * Thread-safety: created per failure.
 * Side effects: none.
 * Example:
 * ```php
 * use KaririCode\Validator\Exception\NamedAttributeArgumentsException;
 *
 * $failure = NamedAttributeArgumentsException::namedArguments('Validate', ['min']);
 * assert($failure->getCode() === 3206);
 * ```
 *
 * References: ADR-004, ADR-010; SPEC-001 §5.
 * @api
 */
final class NamedAttributeArgumentsException extends ConfigurationBase implements ValidatorException
{
    /** The attribute that was given named arguments. */
    public private(set) ?string $attribute = null;

    /** @var list<string> The named arguments the attribute does not take. */
    public private(set) array $names = [];

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ValidatorCode::NamedAttributeArguments, message: $message);
    }

    /**
     * @param list<string> $names
     */
    public static function namedArguments(string $attribute, array $names): self
    {
        $invalid = new self("#[{$attribute}] takes no named arguments (" . implode(', ', $names) . "); pass parameters as ['alias', ['parameter' => value]].");
        $invalid->attribute = $attribute;
        $invalid->names = $names;

        return $invalid;
    }
}
