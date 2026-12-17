<?php

declare(strict_types=1);

namespace KaririCode\Validator\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;
use KaririCode\Exception\ErrorCode;

// ── Exception: ConfigurationException ────────────────────────────────
// A validator setting or container binding is unusable (codes 3220–3221).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports a ValidatorConfiguration value the engine cannot work with (an
 * empty locale, a negative error limit, a message catalog that is not a
 * map of locales to maps of error codes to strings), or a container that
 * resolves one of the provider's services to the wrong type.
 *
 * Preconditions: built only through the named constructor.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     throw ConfigurationException::invalidSetting('maxErrorsPerField', 'must be 0 (no limit) or more');
 *
 * References: ADR-004.
 *
 * @api
 */
final class ConfigurationException extends ConfigurationBase implements ValidatorException
{
    /** The setting whose value the configuration refuses. */
    public private(set) string $setting = '';

    /** The container entry that resolved to the wrong type. */
    public private(set) string $serviceId = '';

    /** The debug type the container returned for it. */
    public private(set) string $resolvedType = '';

    /**
     * @deprecated 4.1.0 Private in 5.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-010).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function invalidBinding(string $id, string $type): self
    {
        $invalid = new self(ValidatorCode::InvalidBinding, 'The container resolves ' . self::quote($id) . " to {$type}, which is not an instance of it.");
        $invalid->serviceId = $id;
        $invalid->resolvedType = $type;

        return $invalid;
    }

    public static function defaultLocaleEmpty(): self
    {
        $invalid = new self(ValidatorCode::InvalidSetting, 'The validator setting "defaultLocale" must not be empty.');
        $invalid->setting = 'defaultLocale';

        return $invalid;
    }

    public static function maxErrorsPerFieldNegative(): self
    {
        $invalid = new self(ValidatorCode::InvalidSetting, 'The validator setting "maxErrorsPerField" must be 0 (no limit) or more.');
        $invalid->setting = 'maxErrorsPerField';

        return $invalid;
    }

    public static function customMessagesMalformed(): self
    {
        $invalid = new self(ValidatorCode::InvalidSetting, 'The validator setting "customMessages" must map locales to maps of error codes to strings.');
        $invalid->setting = 'customMessages';

        return $invalid;
    }

    /**
     * @deprecated 4.1.0 Removed in 5.0.0: use the named constructor of the setting, such as defaultLocaleEmpty() (Specification 4.8.1 §8.4; ADR-010).
     */
    public static function invalidSetting(string $setting, string $reason): self
    {
        $invalid = new self(ValidatorCode::InvalidSetting, 'The validator setting ' . self::quote($setting) . " {$reason}.");
        $invalid->setting = $setting;

        return $invalid;
    }
}
