<?php

declare(strict_types=1);

namespace KaririCode\Validator\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

/**
 * Reports a malformed rule definition or empty rule composition.
 *
 * Preconditions: built only through the named constructors.
 * Thread-safety: created per failure.
 * Side effects: none.
 * Example:
 * ```php
 * use KaririCode\Validator\Exception\InvalidRuleException;
 *
 * $failure = InvalidRuleException::rulesNotAList('name');
 * assert($failure->getCode() === 3203);
 * ```
 *
 * References: ADR-004, ADR-010; SPEC-001 §5.
 * @api
 */
final class InvalidRuleException extends ConfigurationBase implements ValidatorException
{
    /** The field whose rule is wrong. */
    public private(set) ?string $field = null;

    /** The composite rule that was given no rules. */
    public private(set) ?string $ruleClass = null;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ValidatorCode::InvalidRuleDefinition, message: $message);
    }

    public static function emptyAlias(): self
    {
        return new self('A rule alias must not be empty.');
    }

    public static function rulesNotAList(string $field): self
    {
        $invalid = new self('Invalid rule definition for field ' . self::quote($field) . ': the rules of a field are a list.');
        $invalid->field = $field;

        return $invalid;
    }

    public static function ruleMalformed(string $field): self
    {
        $invalid = new self('Invalid rule definition for field ' . self::quote($field) . ': a rule is an alias, a ValidationRule, or [alias or rule, parameters].');
        $invalid->field = $field;

        return $invalid;
    }

    public static function ruleNameMissing(string $field): self
    {
        $invalid = new self('Invalid rule definition for field ' . self::quote($field) . ': the first item names the rule, by alias or as a ValidationRule.');
        $invalid->field = $field;

        return $invalid;
    }

    public static function ruleParametersNotAMap(string $field): self
    {
        $invalid = new self('Invalid rule definition for field ' . self::quote($field) . ': the parameters of a rule are a map of names to values.');
        $invalid->field = $field;

        return $invalid;
    }

    public static function compositeWithoutRules(string $ruleClass): self
    {
        $empty = new self("{$ruleClass} needs at least one rule.");
        $empty->ruleClass = $ruleClass;

        return $empty;
    }
}
