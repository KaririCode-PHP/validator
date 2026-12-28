<?php

declare(strict_types=1);

namespace KaririCode\Validator\Core;

use KaririCode\Validator\Exception\UnknownRuleParameterException;
use Closure;
use KaririCode\Validator\Configuration\ValidatorConfiguration;
use KaririCode\Validator\Contract\DeclaresParameters;
use KaririCode\Validator\Contract\MessageResolver;
use KaririCode\Validator\Contract\RuleRegistry;
use KaririCode\Validator\Contract\ValidationRule;
use KaririCode\Validator\Event\ValidationCompletedEvent;
use KaririCode\Validator\Event\ValidationStartedEvent;
use KaririCode\Validator\Exception\InvalidRuleException;
use KaririCode\Validator\Core\Result\ValidationError;
use KaririCode\Validator\Core\Result\ValidationResult;
use KaririCode\Validator\Core\Result\Violation;
use KaririCode\Validator\Core\Rule\Logic\NullableRule;

// ── Core: ValidatorEngine ────────────────────────────────────────────
// Runs the rules of each field and collects every failure.
// ─────────────────────────────────────────────────────────────────────

/**
 * Validates an array of fields against a rule map: for each field, it
 * reads the value by its dotted path, applies the field's rules in order
 * with their parameters, and records a ValidationError with a resolved
 * message for every rule that fails. By default every rule runs
 * (collect-all); failFast stops a field at its first error and
 * maxErrorsPerField caps the errors per field. A field whose rules
 * include 'nullable' and whose value is null passes without running the
 * others. The observer receives a ValidationStartedEvent and a
 * ValidationCompletedEvent when a call returns a result.
 *
 * Preconditions: a rule definition is an alias, a ValidationRule, or a
 * list [alias or rule, parameters]; anything else is an
 * InvalidRuleException. Unknown aliases, missing parameters and parameter
 * names a DeclaresParameters rule does not read also raise their specific
 * configuration failures. Only the fields of the map are checked; any other
 * field of the data is not reported.
 *
 * Thread-safety: the engine reads the registry during validation; configure
 * its mutable registry before sharing, and use stateless rules and observer.
 *
 * Side effects: the optional observer receives a start event and, if
 * validation completes normally, a completion event. Configuration or
 * observer exceptions can prevent the completion event.
 *
 * Example:
 * ```php
 * use KaririCode\Validator\Core\ValidatorEngine;
 *
 * $result = (new ValidatorEngine())->validate(
 *     ['email' => 'ana@example.com', 'age' => 17],
 *     ['email' => ['required', 'email'], 'age' => ['integer', ['range', ['min' => 18]]]],
 * );
 * assert(!$result->isValid());
 * assert($result->failedFields() === ['age']);
 * ```
 *
 * References: ADR-001; ADR-002; ADR-006; ADR-009; SPEC-001.
 *
 * @api
 */
final readonly class ValidatorEngine
{
    public RuleRegistry $registry;

    public ValidatorConfiguration $configuration;

    public MessageResolver $messages;

    private ?Closure $observer;

    public function __construct(
        ?RuleRegistry $registry = null,
        ?ValidatorConfiguration $configuration = null,
        ?MessageResolver $messages = null,
        ?Closure $observer = null,
    ) {
        $this->configuration = $configuration ?? new ValidatorConfiguration();
        $this->registry = $registry ?? InMemoryRuleRegistry::withDefaults();
        $this->messages = $messages ?? DefaultMessageResolver::fromConfiguration($this->configuration);
        $this->observer = $observer;
    }

    /**
     * Apply the configured rule map and collect validation errors in evaluation order.
     *
     * Preconditions: Rules are resolved before testing each field; the map contains a list of
     * supported definitions per field. Invalid rule configuration throws a ValidatorException,
     * rather than returning an ordinary failure. A null value with the nullable rule skips every
     * rule for that field.
     *
     * Thread-safety: The registry must be configured before sharing; rules and observers must be
     * safe for the intended scope.
     *
     * Side effects: The observer receives a start event and a completion event only when execution
     * reaches those points; a configuration or observer exception can prevent completion. The engine
     * does not modify input.
     *
     * References: ADR-001; ADR-002; ADR-006; ADR-009; SPEC-001 §5.
     *
     * @param array<array-key, mixed> $data       the fields to validate
     * @param array<array-key, mixed> $fieldRules field path => list of rule definitions
     */
    public function validate(array $data, array $fieldRules, ?string $group = null): ValidationResult
    {
        $startedAt = hrtime(true);
        $fields = array_map(strval(...), array_keys($fieldRules));
        $this->emit(new ValidationStartedEvent(fields: $fields, group: $group, timestamp: microtime(true)));
        $context = new RuleContext(data: $data, group: $group);
        $errors = [];

        /** @var mixed $rules Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($fieldRules as $field => $rules) {
            array_push($errors, ...$this->validateField($context->withField((string) $field), $rules));
        }

        $result = new ValidationResult(...$errors);
        $this->emit(new ValidationCompletedEvent(result: $result, durationMs: (hrtime(true) - $startedAt) / 1_000_000));

        return $result;
    }

    /**
     * @return list<ValidationError>
     */
    private function validateField(RuleContext $context, mixed $rules): array
    {
        $definitions = $this->definitions($context->field, $rules);
        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $value = $context->fieldValue($context->field);

        if ($value === null && array_any($definitions, static fn(array $definition): bool => $definition[0] instanceof NullableRule)) {
            return [];
        }

        $errors = [];

        foreach ($definitions as [$rule, $parameters]) {
            $ruleContext = $context->withParameters($parameters);

            if ($rule->validate($value, $ruleContext)) {
                continue;
            }

            $errors[] = $this->error($rule->violation($ruleContext), $ruleContext);

            if ($this->fieldIsDone(count($errors))) {
                break;
            }
        }

        return $errors;
    }

    /**
     * @return list<array{ValidationRule, array<string, mixed>}>
     */
    private function definitions(string $field, mixed $rules): array
    {
        if (!is_array($rules) || !array_is_list($rules)) {
            throw InvalidRuleException::rulesNotAList($field);
        }

        return array_map(fn(mixed $definition): array => $this->definition($field, $definition), $rules);
    }

    /**
     * @return array{ValidationRule, array<string, mixed>}
     */
    private function definition(string $field, mixed $definition): array
    {
        if ($definition instanceof ValidationRule) {
            return [$definition, []];
        }

        if (is_string($definition)) {
            return [$this->registry->resolve($definition), []];
        }

        if (!is_array($definition) || !array_is_list($definition) || count($definition) > 2) {
            throw InvalidRuleException::ruleMalformed($field);
        }

        /** @var mixed $named Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $named = $definition[0] ?? null;
        $rule = $this->rule($field, $named);
        $parameters = $this->parameters($field, $definition[1] ?? []);
        $this->refuseUnknownParameters(field: $field, rule: $rule, ruleName: is_string($named) ? $named : get_debug_type($rule), parameters: $parameters);

        return [$rule, $parameters];
    }

    private function rule(string $field, mixed $rule): ValidationRule
    {
        if (is_string($rule)) {
            return $this->registry->resolve($rule);
        }

        return $rule instanceof ValidationRule ? $rule : throw InvalidRuleException::ruleNameMissing($field);
    }

    /**
     * @return array<string, mixed>
     */
    private function parameters(string $field, mixed $parameters): array
    {
        if (!is_array($parameters) || array_filter(array_keys($parameters), is_int(...)) !== []) {
            throw InvalidRuleException::ruleParametersNotAMap($field);
        }

        /** @var array<string, mixed> $parameters the analysers do not narrow the keys of an array from a filter of its keys (E-077) */
        return $parameters;
    }

    /**
     * @param string               $ruleName   the alias the definition used, or the rule's class
     * @param array<string, mixed> $parameters
     */
    private function refuseUnknownParameters(string $field, ValidationRule $rule, string $ruleName, array $parameters): void
    {
        if (!$rule instanceof DeclaresParameters) {
            return;
        }

        $known = $rule->parameterNames();

        foreach (array_keys($parameters) as $name) {
            if (!in_array(needle: $name, haystack: $known, strict: true)) {
                throw UnknownRuleParameterException::parameterNotTaken(field: $field, ruleName: $ruleName, known: $known);
            }
        }
    }

    private function fieldIsDone(int $errors): bool
    {
        $limit = $this->configuration->maxErrorsPerField;

        return $this->configuration->failFast || ($limit > 0 && $errors >= $limit);
    }

    private function error(Violation $violation, RuleContext $context): ValidationError
    {
        $parameters = [...$context->parameters, ...$violation->parameters];

        return new ValidationError(
            field: $context->field,
            errorCode: $violation->code,
            message: $this->messages->resolve(errorCode: $violation->code, fallback: $violation->message, parameters: [...$parameters, 'field' => $context->field]),
            parameters: $parameters,
        );
    }

    private function emit(ValidationStartedEvent|ValidationCompletedEvent $event): void
    {
        if ($this->observer !== null) {
            ($this->observer)($event);
        }
    }
}
