<?php

declare(strict_types=1);

namespace KaririCode\Validator\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

/**
 * Reports a rule parameter outside its supported type or domain.
 *
 * Preconditions: built only through the named constructors.
 * Thread-safety: created per failure.
 * Side effects: none.
 * Example:
 * ```php
 * use KaririCode\Validator\Exception\InvalidRuleParameterException;
 *
 * $failure = InvalidRuleParameterException::parameterNotAnInteger(field: 'age', parameter: 'min', givenType: 'string');
 * assert($failure->getCode() === 3205);
 * ```
 *
 * References: ADR-004, ADR-010; SPEC-001 §5.
 * @api
 */
final class InvalidRuleParameterException extends ConfigurationBase implements ValidatorException
{
    /** The field whose rule is wrong. */
    public private(set) ?string $field = null;

    /** The rule parameter that is missing or wrong. */
    public private(set) ?string $parameter = null;

    /** The least value the parameter takes. */
    public private(set) ?int $minimum = null;

    /** The debug type of the value the parameter was given. */
    public private(set) ?string $givenType = null;

    /** The date format a date bound must follow. */
    public private(set) ?string $format = null;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ValidatorCode::InvalidRuleParameter, message: $message);
    }

    public static function parameterNotAnInteger(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self('The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be an integer, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotANumber(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self('The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be a finite number, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotAString(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self('The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be a string, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotAnArray(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self('The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be an array, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterBelowMinimum(string $field, string $parameter, int $minimum): self
    {
        $invalid = new self('The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be an integer of {$minimum} or more.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->minimum = $minimum;

        return $invalid;
    }

    public static function schemesInvalid(string $field, string $givenType): self
    {
        $invalid = new self('The parameter "schemes" of a rule on field ' . self::quote($field) . " must be a non-empty list of scheme names, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = 'schemes';
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function keyInvalid(string $field, string $givenType): self
    {
        $invalid = new self('The parameter "key" of a rule on field ' . self::quote($field) . " must be an integer or a string, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = 'key';
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function choicesEmpty(string $field): self
    {
        $invalid = new self('The parameter "choices" of a rule on field ' . self::quote($field) . ' must be a non-empty list.');
        $invalid->field = $field;
        $invalid->parameter = 'choices';

        return $invalid;
    }

    public static function ipVersionInvalid(string $field): self
    {
        $invalid = new self('The parameter "version" of a rule on field ' . self::quote($field) . ' must be 4 or 6.');
        $invalid->field = $field;
        $invalid->parameter = 'version';

        return $invalid;
    }

    public static function typeNameUnknown(string $field): self
    {
        $invalid = new self('The parameter "type" of a rule on field ' . self::quote($field) . ' must be string, int, float, bool, array, object, null, numeric, scalar or callable.');
        $invalid->field = $field;
        $invalid->parameter = 'type';

        return $invalid;
    }

    public static function patternEmpty(string $field): self
    {
        $invalid = new self('The parameter "pattern" of a rule on field ' . self::quote($field) . ' must be a regular expression.');
        $invalid->field = $field;
        $invalid->parameter = 'pattern';

        return $invalid;
    }

    public static function patternInvalid(string $field): self
    {
        $invalid = new self('The parameter "pattern" of a rule on field ' . self::quote($field) . ' must be a regular expression that compiles.');
        $invalid->field = $field;
        $invalid->parameter = 'pattern';

        return $invalid;
    }

    public static function affixEmpty(string $field, string $parameter): self
    {
        $invalid = new self('The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . ' must be a non-empty string.');
        $invalid->field = $field;
        $invalid->parameter = $parameter;

        return $invalid;
    }

    public static function classUnknown(string $field): self
    {
        $invalid = new self('The parameter "class" of a rule on field ' . self::quote($field) . ' must be an existing class, interface or enum.');
        $invalid->field = $field;
        $invalid->parameter = 'class';

        return $invalid;
    }

    public static function dateBoundInvalid(string $field, string $parameter, string $format): self
    {
        $invalid = new self('The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . ' must be a date in the format ' . self::quote($format) . ' or a DateTimeInterface.');
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->format = $format;

        return $invalid;
    }
}
