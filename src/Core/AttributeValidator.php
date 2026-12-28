<?php

declare(strict_types=1);

namespace KaririCode\Validator\Core;

use KaririCode\Contract\Inspection\PropertyInspector;
use KaririCode\Validator\Attribute\Validate;
use KaririCode\Validator\Attribute\ValidationGroup;
use KaririCode\Validator\Core\Result\ValidationResult;

// ── Core: AttributeValidator ─────────────────────────────────────────
// Validates an object by the #[Validate] attributes on its properties.
// ─────────────────────────────────────────────────────────────────────

/**
 * Reads an object's #[Validate] attributes through a kariricode/contract
 * PropertyInspector (kariricode/property-inspector 4 implements it) and
 * validates the property values with the engine. With a group, only the
 * properties in that group are validated. Cross-field rules see the
 * properties that carry #[Validate].
 *
 * Preconditions: the inspector decides what an unreadable property means;
 * kariricode/property-inspector's ReflectionPropertyInspector throws for
 * an uninitialized one.
 *
 * Thread-safety: immutable; one AttributeRules per call.
 *
 * Side effects: none beyond the inspector's reads and the engine's
 * observer.
 *
 * Example:
 * ```php
 * // illustrative — install the suggested kariricode/property-inspector ^4.0 package.
 * use KaririCode\Validator\Core\AttributeValidator;
 * use KaririCode\Validator\Core\ValidatorEngine;
 * use KaririCode\PropertyInspector\Core\ReflectionPropertyInspector;
 * use KaririCode\Validator\Attribute\Validate;
 *
 * final readonly class Registration
 * {
 *     public function __construct(#[Validate('required', 'email')] public string $email) {}
 * }
 *
 * $validator = new AttributeValidator(new ValidatorEngine(), new ReflectionPropertyInspector());
 * assert($validator->validate(new Registration('ana@example.com'))->isValid());
 * assert(!$validator->validate(new Registration('invalid'))->isValid());
 * ```
 *
 * References: kariricode/property-inspector ADR-008 and ADR-009; ADR-003.
 *
 * @api
 */
final readonly class AttributeValidator
{
    public function __construct(
        private ValidatorEngine $engine,
        private PropertyInspector $inspector,
    ) {}

    /**
     * Read the declared property rules and validate the selected operation group.
     *
     * Preconditions: The injected inspector must be able to read the annotated properties. Null
     * group validates all; a named group also includes ungrouped properties.
     *
     * Thread-safety: A fresh AttributeRules instance is used per call; thread safety of the
     * inspector and engine collaborators remains required.
     *
     * Side effects: The inspector reads the object and the engine may emit events; neither changes
     * its property values.
     *
     * References: ADR-003; SPEC-001 §7.
     */
    public function validate(object $object, ?string $group = null): ValidationResult
    {
        $rules = new AttributeRules();
        $this->inspector->inspect(object: $object, attributeClass: Validate::class, handler: $rules);

        if ($group !== null) {
            $this->inspector->inspect(object: $object, attributeClass: ValidationGroup::class, handler: $rules);
        }

        return $this->engine->validate(data: $rules->values($group), fieldRules: $rules->fieldRules($group), group: $group);
    }
}
