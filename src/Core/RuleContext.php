<?php

declare(strict_types=1);

namespace KaririCode\Validator\Core;

use KaririCode\Validator\Exception\InvalidRuleParameterException;
use KaririCode\Validator\Exception\MissingRuleParameterException;
use KaririCode\Validator\Contract\ValidationContext;

// ── Core: RuleContext ────────────────────────────────────────────────
// The ValidationContext the engine hands to each rule.
// ─────────────────────────────────────────────────────────────────────

/**
 * Carries the data under validation, the field being checked, the group
 * and the parameters of the rule being applied, and checks parameter
 * types for the rules. The engine builds one per validation and derives
 * a copy per field and per rule.
 *
 * Preconditions: data is the whole input, so cross-field rules can read
 * other fields.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none; the typed readers throw a specific parameter exception for a
 * parameter that is missing or of the wrong type.
 *
 * Example:
 * ```php
 * use KaririCode\Validator\Core\RuleContext;
 *
 * $context = (new RuleContext(data: ['age' => 20]))->withField('age')->withParameters(['min' => 18]);
 * assert($context->intParameter('min') === 18);
 * assert($context->fieldValue('age') === 20);
 * ```
 *
 * References: ADR-001; SPEC-001 §4.
 *
 * @api
 */
final readonly class RuleContext implements ValidationContext
{
    /**
     * @param array<array-key, mixed> $data
     * @param array<string, mixed>    $parameters
     */
    public function __construct(
        public array $data = [],
        public string $field = '',
        public array $parameters = [],
        public ?string $group = null,
    ) {}

    /**
     * Preserve the whole input, group and parameters when selecting a field.
     *
     * {@inheritDoc}
     * References: SPEC-001 §4; ADR-011.
     */
    #[\Override]
    public function withField(string $field): static
    {
        return new self(data: $this->data, field: $field, parameters: $this->parameters, group: $this->group);
    }

    /**
     * The supplied parameter map wins on duplicate names; other parameters remain.
     *
     * {@inheritDoc}
     * References: SPEC-001 §4; ADR-011.
     */
    #[\Override]
    public function withParameters(array $parameters): static
    {
        return new self(data: $this->data, field: $this->field, parameters: [...$this->parameters, ...$parameters], group: $this->group);
    }

    /**
     * An explicit null counts as supplied.
     *
     * {@inheritDoc}
     * References: SPEC-001 §4; ADR-011.
     */
    #[\Override]
    public function hasParameter(string $name): bool
    {
        return array_key_exists($name, $this->parameters);
    }

    /**
     * An explicit null is returned unchanged rather than replaced by the default.
     *
     * {@inheritDoc}
     * References: SPEC-001 §4; ADR-011.
     */
    #[\Override]
    public function parameter(string $name, mixed $default = null): mixed
    {
        return array_key_exists($name, $this->parameters) ? $this->parameters[$name] : $default;
    }

    /**
     * Refuses non-integers with VAL_3205; a missing parameter without a default is VAL_3204.
     *
     * {@inheritDoc}
     * References: SPEC-001 §4; ADR-011.
     */
    #[\Override]
    public function intParameter(string $name, ?int $default = null): int
    {
        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $value = $this->required($name, $default);

        return is_int($value) ? $value : throw InvalidRuleParameterException::parameterNotAnInteger(field: $this->field, parameter: $name, givenType: get_debug_type($value));
    }

    /**
     * Rejects non-finite floats and other nonnumeric values with VAL_3205.
     *
     * {@inheritDoc}
     * References: SPEC-001 §4; ADR-011.
     */
    #[\Override]
    public function numberParameter(string $name, int|float|null $default = null): int|float
    {
        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $value = $this->required($name, $default);

        return is_int($value) || (is_float($value) && is_finite($value)) ? $value : throw InvalidRuleParameterException::parameterNotANumber(field: $this->field, parameter: $name, givenType: get_debug_type($value));
    }

    /**
     * An explicit null or non-string is refused rather than cast.
     *
     * {@inheritDoc}
     * References: SPEC-001 §4; ADR-011.
     */
    #[\Override]
    public function stringParameter(string $name, ?string $default = null): string
    {
        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $value = $this->required($name, $default);

        return is_string($value) ? $value : throw InvalidRuleParameterException::parameterNotAString(field: $this->field, parameter: $name, givenType: get_debug_type($value));
    }

    /**
     * Accepts both lists and maps; a missing name is VAL_3204, and a non-array value is VAL_3205.
     *
     * {@inheritDoc}
     * References: SPEC-001 §4; ADR-011.
     */
    #[\Override]
    public function arrayParameter(string $name): array
    {
        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $value = $this->required($name, null);

        return is_array($value) ? $value : throw InvalidRuleParameterException::parameterNotAnArray(field: $this->field, parameter: $name, givenType: get_debug_type($value));
    }

    /**
     * A present null value counts as found.
     *
     * {@inheritDoc}
     * References: SPEC-001 §4; ADR-011.
     */
    #[\Override]
    public function hasField(string $path): bool
    {
        return DataPath::exists($this->data, $path);
    }

    /**
     * Returns null for either absent fields or present null values.
     *
     * {@inheritDoc}
     * References: SPEC-001 §4; ADR-011.
     */
    #[\Override]
    public function fieldValue(string $path): mixed
    {
        return DataPath::value($this->data, $path);
    }

    private function required(string $name, mixed $default): mixed
    {
        if (array_key_exists($name, $this->parameters)) {
            return $this->parameters[$name];
        }

        return $default ?? throw MissingRuleParameterException::missingParameter(field: $this->field, parameter: $name);
    }

}
