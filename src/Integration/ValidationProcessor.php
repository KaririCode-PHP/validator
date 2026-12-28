<?php

declare(strict_types=1);

namespace KaririCode\Validator\Integration;

use KaririCode\Contract\Processor\Processor;
use KaririCode\Contract\Validator\Validator;
use KaririCode\Validator\Core\ValidatorEngine;
use KaririCode\Validator\Exception\UnsupportedInputException;
use KaririCode\Validator\Exception\ValidationException;
use KaririCode\Validator\Core\Result\ValidationResult;

// ── Integration: ValidationProcessor ─────────────────────────────────
// A validation step for kariricode/processor-pipeline and other contract consumers.
// ─────────────────────────────────────────────────────────────────────

/**
 * Validates an array of fields against a fixed rule map behind the
 * kariricode/contract ports: as a Processor it passes valid input through
 * unchanged and throws ValidationException with the result otherwise, so
 * a pipeline stops at invalid input; as a Validator it returns the
 * ValidationResult.
 *
 * Preconditions: the input is an array of fields; anything else throws
 * UnsupportedInputException. Fields outside the rule map are not checked and
 * stay in the output: copy the validated fields before writing them anywhere.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none beyond the engine's observer.
 *
 * Example:
 * ```php
 * use KaririCode\Validator\Core\ValidatorEngine;
 * use KaririCode\Validator\Integration\ValidationProcessor;
 * use KaririCode\Validator\Exception\ValidationException;
 *
 * $processor = new ValidationProcessor(new ValidatorEngine(), ['email' => ['required', 'email']]);
 * assert($processor->process(['email' => 'ana@example.com']) === ['email' => 'ana@example.com']);
 * try {
 *     $processor->process(['email' => 'invalid']);
 *     throw new LogicException('Expected validation failure.');
 * } catch (ValidationException $failure) {
 *     assert(!$failure->result->isValid());
 * }
 * ```
 *
 * References: kariricode/contract Processor and Validator; ADR-002.
 *
 * @api
 */
final readonly class ValidationProcessor implements Processor, Validator
{
    /**
     * @param array<array-key, mixed> $fieldRules field path => list of rule definitions
     */
    public function __construct(
        private ValidatorEngine $engine,
        private array $fieldRules,
        private ?string $group = null,
    ) {}

    /**
     * Provide the fail-closed Processor boundary for a pipeline.
     *
     * Preconditions: Input must be an array of fields. Invalid values throw ValidationException with
     * the result, and other types throw UnsupportedInputException.
     *
     * Thread-safety: Depends on the engine registry and observer; the adapter itself is immutable.
     *
     * Side effects: Invokes engine validation and its optional observer; accepted input is returned
     * unchanged.
     *
     * References: ADR-006; SPEC-001 §10.
     */
    #[\Override]
    public function process(mixed $input): mixed
    {
        $result = $this->validate($input);

        return $result->isValid() ? $input : throw ValidationException::failed($result);
    }

    /**
     * Return an ordinary validation result for a consumer of the Validator port.
     *
     * Preconditions: Input must be an array; an unsupported type throws. Invalid values are returned
     * as failures, rather than converted into an exception.
     *
     * Thread-safety: Depends on the engine collaborators; the adapter itself is immutable.
     *
     * Side effects: Invokes engine validation and its optional observer.
     *
     * References: ADR-006; SPEC-001 §10.
     */
    #[\Override]
    public function validate(mixed $input): ValidationResult
    {
        if (!is_array($input)) {
            throw UnsupportedInputException::notAnArray(get_debug_type($input));
        }

        return $this->engine->validate(data: $input, fieldRules: $this->fieldRules, group: $this->group);
    }
}
