<?php

declare(strict_types=1);

namespace KaririCode\Validator\Attribute;

use Attribute;

// ── Attribute: ValidationGroup ───────────────────────────────────────
// Places a property in validation groups.
// ─────────────────────────────────────────────────────────────────────

/**
 * Names the groups a property's #[Validate] rules belong to, so one DTO
 * serves several operations: validating with group 'create' skips the
 * properties marked only 'update'. A property without this attribute is
 * validated in every group.
 *
 * Preconditions: names compare exactly. The group given to
 * AttributeValidator::validate() is not checked against the declared ones, so
 * a misspelled one skips, without an error, the properties that name a group.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 * ```php
 * use KaririCode\Validator\Attribute\ValidationGroup;
 * use KaririCode\Validator\Attribute\Validate;
 *
 * final class Account
 * {
 *     #[Validate('required', 'uuid')]
 *     #[ValidationGroup('update')]
 *     public ?string $id = null;
 * }
 * $property = new ReflectionProperty(Account::class, 'id');
 * $group = $property->getAttributes(ValidationGroup::class)[0]->newInstance();
 * assert($group->groups === ['update']);
 * ```
 *
 * References: SPEC-001 §7.
 *
 * @api
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class ValidationGroup
{
    /** @var list<string> */
    public array $groups;

    public function __construct(string ...$groups)
    {
        $this->groups = array_values($groups);
    }
}
