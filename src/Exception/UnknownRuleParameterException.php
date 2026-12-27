<?php

declare(strict_types=1);

namespace KaririCode\Validator\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

/**
 * Rejects a parameter the configured rule does not read.
 *
 * Preconditions: built only through the named constructors.
 * Thread-safety: created per failure.
 * Side effects: none.
 * Example:
 * ```php
 * use KaririCode\Validator\Exception\UnknownRuleParameterException;
 *
 * $failure = UnknownRuleParameterException::parameterNotTaken(field: 'email', ruleName: 'email', known: []);
 * assert($failure->getCode() === 3207);
 * ```
 *
 * References: ADR-004, ADR-010; SPEC-001 §5.
 * @api
 */
final class UnknownRuleParameterException extends ConfigurationBase implements ValidatorException
{
    /** The field whose rule is wrong. */
    public private(set) ?string $field = null;

    /** The name of a rule given a parameter it does not take. */
    public private(set) ?string $ruleName = null;

    /** @var list<string> The parameters that rule takes. */
    public private(set) array $known = [];

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ValidatorCode::UnknownRuleParameter, message: $message);
    }

    /**
     * @param list<string> $known the parameter names the rule reads
     */
    public static function parameterNotTaken(string $field, string $ruleName, array $known): self
    {
        $accepted = $known === [] ? 'no parameters' : implode(', ', array_map(self::quote(...), $known));

        $unknown = new self('The rule ' . self::quote($ruleName) . ' on field ' . self::quote($field) . " was given a parameter it does not take; it takes {$accepted}.");
        $unknown->field = $field;
        $unknown->ruleName = $ruleName;
        $unknown->known = $known;

        return $unknown;
    }
}
