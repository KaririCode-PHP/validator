<?php

declare(strict_types=1);

namespace KaririCode\Validator\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

/**
 * Reports an unusable validator configuration setting.
 *
 * Preconditions: built only through the named constructors.
 * Thread-safety: created per failure.
 * Side effects: none.
 * Example:
 * ```php
 * use KaririCode\Validator\Exception\ConfigurationException;
 *
 * $failure = ConfigurationException::defaultLocaleEmpty();
 * assert($failure->getCode() === 3220);
 * ```
 *
 * References: ADR-004, ADR-010; SPEC-001 §5.
 * @api
 */
final class ConfigurationException extends ConfigurationBase implements ValidatorException
{
    /** The setting whose value the configuration refuses. */
    public private(set) string $setting = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: ValidatorCode::InvalidSetting, message: $message);
    }

    public static function defaultLocaleEmpty(): self
    {
        $invalid = new self('The validator setting "defaultLocale" must not be empty.');
        $invalid->setting = 'defaultLocale';

        return $invalid;
    }

    public static function maxErrorsPerFieldNegative(): self
    {
        $invalid = new self('The validator setting "maxErrorsPerField" must be 0 (no limit) or more.');
        $invalid->setting = 'maxErrorsPerField';

        return $invalid;
    }

    public static function customMessagesMalformed(): self
    {
        $invalid = new self('The validator setting "customMessages" must map locales to maps of error codes to strings.');
        $invalid->setting = 'customMessages';

        return $invalid;
    }
}
