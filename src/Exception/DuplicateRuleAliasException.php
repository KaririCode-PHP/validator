<?php

declare(strict_types=1);

namespace KaririCode\Validator\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

/**
 * Rejects a rule alias that is already registered.
 *
 * Preconditions: built only through the named constructors.
 * Thread-safety: created per failure.
 * Side effects: none.
 * Example:
 * ```php
 * use KaririCode\Validator\Exception\DuplicateRuleAliasException;
 *
 * $failure = DuplicateRuleAliasException::duplicateAlias('email');
 * assert($failure->getCode() === 3201);
 * ```
 *
 * References: ADR-004, ADR-010; SPEC-001 §5.
 * @api
 */
final class DuplicateRuleAliasException extends ConfigurationBase implements ValidatorException
{
    /** The alias of a rule that is registered twice or not at all. */
    public private(set) ?string $alias = null;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ValidatorCode::DuplicateRuleAlias, message: $message);
    }

    public static function duplicateAlias(string $alias): self
    {
        $duplicate = new self('A rule is already registered under the alias ' . self::quote($alias) . '.');
        $duplicate->alias = $alias;

        return $duplicate;
    }
}
