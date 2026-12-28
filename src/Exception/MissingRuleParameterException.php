<?php

declare(strict_types=1);

namespace KaririCode\Validator\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

/**
 * Reports an absent parameter required by the rule.
 *
 * Preconditions: built only through the named constructors.
 * Thread-safety: created per failure.
 * Side effects: none.
 * Example:
 * ```php
 * use KaririCode\Validator\Exception\MissingRuleParameterException;
 *
 * $failure = MissingRuleParameterException::missingParameter('age', 'min');
 * assert($failure->getCode() === 3204);
 * ```
 *
 * References: ADR-004, ADR-010; SPEC-001 §5.
 * @api
 */
final class MissingRuleParameterException extends ConfigurationBase implements ValidatorException
{
    /** The field whose rule is wrong. */
    public private(set) ?string $field = null;

    /** The rule parameter that is missing or wrong. */
    public private(set) ?string $parameter = null;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ValidatorCode::MissingRuleParameter, message: $message);
    }

    public static function missingParameter(string $field, string $parameter): self
    {
        $missing = new self('A rule on field ' . self::quote($field) . ' needs the parameter ' . self::quote($parameter) . '.');
        $missing->field = $field;
        $missing->parameter = $parameter;

        return $missing;
    }

    public static function missingBounds(string $field): self
    {
        $missing = new self('A rule on field ' . self::quote($field) . ' needs the parameter "min", "max" or both.');
        $missing->field = $field;

        return $missing;
    }
}
