<?php

declare(strict_types=1);

namespace KaririCode\Validator\Contract;

// ── Contract: ValidationContext ──────────────────────────────────────
// What a rule may read besides the value: the field, the data, its parameters.
// ─────────────────────────────────────────────────────────────────────

/**
 * Gives a rule the name of the field it checks, every field of the data
 * (for cross-field rules), the validation group, and the parameters of
 * this use of the rule, with readers that check a parameter's type. A
 * parameter that is missing or of the wrong type is the application's
 * mistake: the typed readers throw the corresponding parameter exception instead of
 * letting a rule cast it.
 *
 * Preconditions: field paths use dots for nesting ("address.city"); a
 * key that contains dots itself is matched first.
 *
 * Thread-safety: immutable; the with methods return copies.
 *
 * Side effects: none.
 *
 * Example:
 * ```php
 * use KaririCode\Validator\Contract\ValidationContext;
 * use KaririCode\Validator\Core\RuleContext;
 *
 * $context = new RuleContext(data: ['age' => 20], parameters: ['min' => 18, 'other' => 'age']);
 * assert($context instanceof ValidationContext);
 * assert($context->intParameter('min') === 18);
 * assert($context->fieldValue($context->stringParameter('other')) === 20);
 * ```
 *
 * References: ADR-001; SPEC-001 §4.
 *
 * @api
 */
interface ValidationContext
{
    public string $field { get; }

    /** @var array<array-key, mixed> */
    public array $data { get; }

    /** @var array<string, mixed> */
    public array $parameters { get; }

    public ?string $group { get; }

    /**
     * Derive a rule context for a different field without losing cross-field data.
     *
     * Preconditions: Field names use dotted path semantics; the group and parameters are preserved.
     *
     * Thread-safety: Immutable.
     *
     * Side effects: none; the original remains unchanged.
     *
     * References: ADR-001; SPEC-001 §4.
     */
    public function withField(string $field): static;

    /**
     * Derive a context whose explicit rule parameters override the existing names.
     *
     * Preconditions: Parameters are keyed by name; other existing names remain available.
     *
     * Thread-safety: Immutable.
     *
     * Side effects: none; the original remains unchanged.
     *
     * References: ADR-001; SPEC-001 §4.
     *
     * @param array<string, mixed> $parameters
     */
    public function withParameters(array $parameters): static;

    /**
     * Distinguish a supplied parameter from an absent one, including supplied null.
     *
     * Preconditions: none.
     *
     * Thread-safety: Immutable.
     *
     * Side effects: none.
     *
     * References: ADR-001; SPEC-001 §4.
     */
    public function hasParameter(string $name): bool;

    /**
     * Read an untyped rule parameter without coercing its value.
     *
     * Preconditions: The default applies only when the name is absent; an explicit null is not replaced.
     *
     * Thread-safety: Immutable.
     *
     * Side effects: none.
     *
     * References: ADR-001; SPEC-001 §4.
     */
    public function parameter(string $name, mixed $default = null): mixed;

    /**
     * Read the parameter or its typed default without a coercion.
     *
     * Preconditions: Only an actual int is accepted, not a numeric string. An absent name with no
     * non-null default throws MissingRuleParameterException; a supplied value of the wrong type
     * throws InvalidRuleParameterException.
     *
     * Thread-safety: Immutable.
     *
     * Side effects: none.
     *
     * References: ADR-004; ADR-011; SPEC-001 §4.
     */
    public function intParameter(string $name, ?int $default = null): int;

    /**
     * Read the parameter or its typed default without a coercion.
     *
     * Preconditions: Only an int or a finite float is accepted. An absent name with no non-null
     * default throws MissingRuleParameterException; a supplied value of the wrong type throws
     * InvalidRuleParameterException.
     *
     * Thread-safety: Immutable.
     *
     * Side effects: none.
     *
     * References: ADR-004; ADR-011; SPEC-001 §4.
     */
    public function numberParameter(string $name, int|float|null $default = null): int|float;

    /**
     * Read the parameter or its typed default without a coercion.
     *
     * Preconditions: Only an actual string is accepted, including the empty string. An absent name
     * with no non-null default throws MissingRuleParameterException; a supplied value of the wrong
     * type throws InvalidRuleParameterException.
     *
     * Thread-safety: Immutable.
     *
     * Side effects: none.
     *
     * References: ADR-004; ADR-011; SPEC-001 §4.
     */
    public function stringParameter(string $name, ?string $default = null): string;

    /**
     * Read an explicitly supplied array parameter without converting its keys or values.
     *
     * Preconditions: The name must exist and its value must be an array; absence or wrong type
     * throws the specific parameter exception.
     *
     * Thread-safety: Immutable.
     *
     * Side effects: none.
     *
     * References: ADR-004; ADR-011; SPEC-001 §4.
     *
     * @return array<array-key, mixed>
     */
    public function arrayParameter(string $name): array;

    /**
     * Distinguish the absent field from a present field with a null value.
     *
     * Preconditions: Dotted paths are resolved as in DataPath, with the literal key considered first.
     *
     * Thread-safety: Immutable.
     *
     * Side effects: none.
     *
     * References: SPEC-001 §4.
     */
    public function hasField(string $path): bool;

    /**
     * Read a field by path, including values outside the field currently validated.
     *
     * Preconditions: A literal dotted key takes precedence; a missing field returns null. Use
     * hasField() to disambiguate.
     *
     * Thread-safety: Immutable.
     *
     * Side effects: none.
     *
     * References: ADR-001; SPEC-001 §4.
     */
    public function fieldValue(string $path): mixed;
}
