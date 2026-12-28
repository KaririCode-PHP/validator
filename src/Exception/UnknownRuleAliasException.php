<?php

declare(strict_types=1);

namespace KaririCode\Validator\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

/**
 * Reports an alias with no registered rule.
 *
 * Preconditions: built only through the named constructors.
 * Thread-safety: created per failure.
 * Side effects: none.
 * Example:
 * ```php
 * use KaririCode\Validator\Exception\UnknownRuleAliasException;
 *
 * $failure = UnknownRuleAliasException::unknownAlias('emial');
 * assert($failure->getCode() === 3202);
 * ```
 *
 * References: ADR-004, ADR-010; SPEC-001 §5.
 * @api
 */
final class UnknownRuleAliasException extends ConfigurationBase implements ValidatorException
{
    /** The alias of a rule that is registered twice or not at all. */
    public private(set) ?string $alias = null;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ValidatorCode::UnknownRuleAlias, message: $message);
    }

    public static function unknownAlias(string $alias): self
    {
        $unknown = new self('No rule is registered under the alias ' . self::quote($alias) . '.');
        $unknown->alias = $alias;

        return $unknown;
    }
}
