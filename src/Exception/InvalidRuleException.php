<?php

declare(strict_types=1);

namespace KaririCode\Validator\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;
use KaririCode\Exception\ErrorCode;

// ── Exception: InvalidRuleException ──────────────────────────────────
// A rule is defined, registered or configured wrongly (codes 3201–3207).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports a mistake in how rules are written down: an alias registered
 * twice or never registered, a rule definition that is neither an alias,
 * a ValidationRule nor [rule, parameters], a parameter a rule needs and
 * did not get or got with the wrong type, a parameter name the rule does
 * not read, named arguments on #[Validate]. These are the application's
 * mistakes, never the input's, so they are thrown instead of reported in
 * the ValidationResult.
 *
 * Preconditions: built only through the named constructors.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     throw InvalidRuleException::unknownAlias('emial');
 *
 * References: ADR-004; SPEC-001 §5.
 *
 * @api
 */
final class InvalidRuleException extends ConfigurationBase implements ValidatorException
{
    /** The alias of a rule that is registered twice or not at all. */
    public private(set) ?string $alias = null;

    /** The field whose rule is wrong. */
    public private(set) ?string $field = null;

    /** The rule parameter that is missing or wrong. */
    public private(set) ?string $parameter = null;

    /** The least value the parameter takes. */
    public private(set) ?int $minimum = null;

    /** The debug type of the value the parameter was given. */
    public private(set) ?string $givenType = null;

    /** The name of a rule given a parameter it does not take. */
    public private(set) ?string $ruleName = null;

    /** The date format a date bound must follow. */
    public private(set) ?string $format = null;

    /** The composite rule that was given no rules. */
    public private(set) ?string $ruleClass = null;

    /** @var list<string> The parameters that rule takes. */
    public private(set) array $known = [];

    /** The attribute that was given named arguments. */
    public private(set) ?string $attribute = null;

    /** @var list<string> The named arguments the attribute does not take. */
    public private(set) array $names = [];

    /**
     * @deprecated 4.1.0 Private in 5.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-010).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function duplicateAlias(string $alias): self
    {
        $duplicate = new self(ValidatorCode::DuplicateRuleAlias, 'A rule is already registered under the alias ' . self::quote($alias) . '.');
        $duplicate->alias = $alias;

        return $duplicate;
    }

    public static function unknownAlias(string $alias): self
    {
        $unknown = new self(ValidatorCode::UnknownRuleAlias, 'No rule is registered under the alias ' . self::quote($alias) . '.');
        $unknown->alias = $alias;

        return $unknown;
    }

    public static function emptyAlias(): self
    {
        return new self(ValidatorCode::InvalidRuleDefinition, 'A rule alias must not be empty.');
    }

    public static function rulesNotAList(string $field): self
    {
        $invalid = new self(ValidatorCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': the rules of a field are a list.');
        $invalid->field = $field;

        return $invalid;
    }

    public static function ruleMalformed(string $field): self
    {
        $invalid = new self(ValidatorCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': a rule is an alias, a ValidationRule, or [alias or rule, parameters].');
        $invalid->field = $field;

        return $invalid;
    }

    public static function ruleNameMissing(string $field): self
    {
        $invalid = new self(ValidatorCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': the first item names the rule, by alias or as a ValidationRule.');
        $invalid->field = $field;

        return $invalid;
    }

    public static function ruleParametersNotAMap(string $field): self
    {
        $invalid = new self(ValidatorCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ': the parameters of a rule are a map of names to values.');
        $invalid->field = $field;

        return $invalid;
    }

    public static function missingParameter(string $field, string $parameter): self
    {
        $missing = new self(ValidatorCode::MissingRuleParameter, 'A rule on field ' . self::quote($field) . ' needs the parameter ' . self::quote($parameter) . '.');
        $missing->field = $field;
        $missing->parameter = $parameter;

        return $missing;
    }

    public static function missingBounds(string $field): self
    {
        $missing = new self(ValidatorCode::MissingRuleParameter, 'A rule on field ' . self::quote($field) . ' needs the parameter "min", "max" or both.');
        $missing->field = $field;

        return $missing;
    }

    public static function parameterNotAnInteger(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(ValidatorCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be an integer, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotANumber(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(ValidatorCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be a finite number, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotAString(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(ValidatorCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be a string, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotAnArray(string $field, string $parameter, string $givenType): self
    {
        $invalid = new self(ValidatorCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be an array, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterBelowMinimum(string $field, string $parameter, int $minimum): self
    {
        $invalid = new self(ValidatorCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be an integer of {$minimum} or more.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->minimum = $minimum;

        return $invalid;
    }

    public static function schemesInvalid(string $field, string $givenType): self
    {
        $invalid = new self(ValidatorCode::InvalidRuleParameter, 'The parameter "schemes" of a rule on field ' . self::quote($field) . " must be a non-empty list of scheme names, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = 'schemes';
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function keyInvalid(string $field, string $givenType): self
    {
        $invalid = new self(ValidatorCode::InvalidRuleParameter, 'The parameter "key" of a rule on field ' . self::quote($field) . " must be an integer or a string, {$givenType} given.");
        $invalid->field = $field;
        $invalid->parameter = 'key';
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function choicesEmpty(string $field): self
    {
        $invalid = new self(ValidatorCode::InvalidRuleParameter, 'The parameter "choices" of a rule on field ' . self::quote($field) . ' must be a non-empty list.');
        $invalid->field = $field;
        $invalid->parameter = 'choices';

        return $invalid;
    }

    public static function ipVersionInvalid(string $field): self
    {
        $invalid = new self(ValidatorCode::InvalidRuleParameter, 'The parameter "version" of a rule on field ' . self::quote($field) . ' must be 4 or 6.');
        $invalid->field = $field;
        $invalid->parameter = 'version';

        return $invalid;
    }

    public static function typeNameUnknown(string $field): self
    {
        $invalid = new self(ValidatorCode::InvalidRuleParameter, 'The parameter "type" of a rule on field ' . self::quote($field) . ' must be string, int, float, bool, array, object, null, numeric, scalar or callable.');
        $invalid->field = $field;
        $invalid->parameter = 'type';

        return $invalid;
    }

    public static function patternEmpty(string $field): self
    {
        $invalid = new self(ValidatorCode::InvalidRuleParameter, 'The parameter "pattern" of a rule on field ' . self::quote($field) . ' must be a regular expression.');
        $invalid->field = $field;
        $invalid->parameter = 'pattern';

        return $invalid;
    }

    public static function patternInvalid(string $field): self
    {
        $invalid = new self(ValidatorCode::InvalidRuleParameter, 'The parameter "pattern" of a rule on field ' . self::quote($field) . ' must be a regular expression that compiles.');
        $invalid->field = $field;
        $invalid->parameter = 'pattern';

        return $invalid;
    }

    public static function affixEmpty(string $field, string $parameter): self
    {
        $invalid = new self(ValidatorCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . ' must be a non-empty string.');
        $invalid->field = $field;
        $invalid->parameter = $parameter;

        return $invalid;
    }

    public static function classUnknown(string $field): self
    {
        $invalid = new self(ValidatorCode::InvalidRuleParameter, 'The parameter "class" of a rule on field ' . self::quote($field) . ' must be an existing class, interface or enum.');
        $invalid->field = $field;
        $invalid->parameter = 'class';

        return $invalid;
    }

    public static function dateBoundInvalid(string $field, string $parameter, string $format): self
    {
        $invalid = new self(ValidatorCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . ' must be a date in the format ' . self::quote($format) . ' or a DateTimeInterface.');
        $invalid->field = $field;
        $invalid->parameter = $parameter;
        $invalid->format = $format;

        return $invalid;
    }

    public static function compositeWithoutRules(string $ruleClass): self
    {
        $empty = new self(ValidatorCode::InvalidRuleDefinition, "{$ruleClass} needs at least one rule.");
        $empty->ruleClass = $ruleClass;

        return $empty;
    }

    /**
     * @param list<string> $known the parameter names the rule reads
     */
    public static function parameterNotTaken(string $field, string $ruleName, array $known): self
    {
        $accepted = $known === [] ? 'no parameters' : implode(', ', array_map(self::quote(...), $known));

        $unknown = new self(ValidatorCode::UnknownRuleParameter, 'The rule ' . self::quote($ruleName) . ' on field ' . self::quote($field) . " was given a parameter it does not take; it takes {$accepted}.");
        $unknown->field = $field;
        $unknown->ruleName = $ruleName;
        $unknown->known = $known;

        return $unknown;
    }

    /**
     * @param list<string> $names
     */
    public static function namedArguments(string $attribute, array $names): self
    {
        $invalid = new self(ValidatorCode::NamedAttributeArguments, "#[{$attribute}] takes no named arguments (" . implode(', ', $names) . "); pass parameters as ['alias', ['parameter' => value]].");
        $invalid->attribute = $attribute;
        $invalid->names = $names;

        return $invalid;
    }

    /**
     * @deprecated 4.1.0 Removed in 5.0.0: use the named constructor of the rule, such as rulesNotAList() (Specification 4.8.1 §8.4; ADR-010).
     */
    public static function invalidDefinition(string $field, string $reason): self
    {
        $invalid = new self(ValidatorCode::InvalidRuleDefinition, 'Invalid rule definition for field ' . self::quote($field) . ": {$reason}.");
        $invalid->field = $field;

        return $invalid;
    }

    /**
     * @deprecated 4.1.0 Removed in 5.0.0: use the named constructor of the rule, such as parameterNotAnInteger(), which does not repeat the rejected value (E-047) (Specification 4.8.1 §8.4; ADR-010).
     */
    public static function invalidParameter(string $field, string $parameter, string $expected, string $given = ''): self
    {
        $given = $given === '' ? '' : ", {$given} given";

        $invalid = new self(ValidatorCode::InvalidRuleParameter, 'The parameter ' . self::quote($parameter) . ' of a rule on field ' . self::quote($field) . " must be {$expected}{$given}.");
        $invalid->field = $field;
        $invalid->parameter = $parameter;

        return $invalid;
    }

    /**
     * @deprecated 4.1.0 Removed in 5.0.0: use parameterNotTaken(), which does not repeat the rejected parameter (Specification 4.8.1 §8.4, E-047; ADR-010).
     *
     * @param list<string> $known the parameter names the rule reads
     */
    public static function unknownParameter(string $field, string $rule, string $parameter, array $known): self
    {
        $accepted = $known === [] ? 'no parameters' : implode(', ', array_map(self::quote(...), $known));

        $unknown = new self(ValidatorCode::UnknownRuleParameter, 'The rule ' . self::quote($rule) . ' on field ' . self::quote($field) . ' has no parameter ' . self::quote($parameter) . "; it takes {$accepted}.");
        $unknown->field = $field;
        $unknown->ruleName = $rule;
        $unknown->parameter = $parameter;
        $unknown->known = $known;

        return $unknown;
    }

    /**
     * @deprecated 4.1.0 Removed in 5.0.0: use compositeWithoutRules() (Specification 4.8.1 §8.4; ADR-010).
     */
    public static function noRules(string $rule): self
    {
        $empty = new self(ValidatorCode::InvalidRuleDefinition, "{$rule} needs at least one rule.");
        $empty->ruleClass = $rule;

        return $empty;
    }
}
