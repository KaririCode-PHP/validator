<?php

declare(strict_types=1);

namespace KaririCode\Validator\Core;

use KaririCode\Validator\Exception\UnknownRuleAliasException;
use KaririCode\Validator\Exception\DuplicateRuleAliasException;
use KaririCode\Validator\Contract\RuleRegistry;
use KaririCode\Validator\Contract\ValidationRule;
use KaririCode\Validator\Exception\InvalidRuleException;
use KaririCode\Validator\Core\Rule\Brazilian\CepRule;
use KaririCode\Validator\Core\Rule\Brazilian\CnpjRule;
use KaririCode\Validator\Core\Rule\Brazilian\CpfRule;
use KaririCode\Validator\Core\Rule\Brazilian\PisRule;
use KaririCode\Validator\Core\Rule\Collection\CountRule;
use KaririCode\Validator\Core\Rule\Collection\KeyExistsRule;
use KaririCode\Validator\Core\Rule\Collection\UniqueElementsRule;
use KaririCode\Validator\Core\Rule\Comparison\BetweenRule;
use KaririCode\Validator\Core\Rule\Comparison\EqualToRule;
use KaririCode\Validator\Core\Rule\Comparison\GreaterThanOrEqualRule;
use KaririCode\Validator\Core\Rule\Comparison\GreaterThanRule;
use KaririCode\Validator\Core\Rule\Comparison\LessThanOrEqualRule;
use KaririCode\Validator\Core\Rule\Comparison\LessThanRule;
use KaririCode\Validator\Core\Rule\Comparison\NotEqualToRule;
use KaririCode\Validator\Core\Rule\CrossField\DifferentFromRule;
use KaririCode\Validator\Core\Rule\CrossField\RequiredWithoutRule;
use KaririCode\Validator\Core\Rule\CrossField\RequiredWithRule;
use KaririCode\Validator\Core\Rule\CrossField\SameAsRule;
use KaririCode\Validator\Core\Rule\Date\DateAfterRule;
use KaririCode\Validator\Core\Rule\Date\DateBeforeRule;
use KaririCode\Validator\Core\Rule\Date\DateBetweenRule;
use KaririCode\Validator\Core\Rule\Date\DateFormatRule;
use KaririCode\Validator\Core\Rule\Financial\BicRule;
use KaririCode\Validator\Core\Rule\Financial\IbanRule;
use KaririCode\Validator\Core\Rule\Financial\LuhnRule;
use KaririCode\Validator\Core\Rule\Logic\ChoiceRule;
use KaririCode\Validator\Core\Rule\Logic\NotNullRule;
use KaririCode\Validator\Core\Rule\Logic\NullableRule;
use KaririCode\Validator\Core\Rule\Logic\RequiredRule;
use KaririCode\Validator\Core\Rule\Numeric\DecimalRule;
use KaririCode\Validator\Core\Rule\Numeric\IntegerRule;
use KaririCode\Validator\Core\Rule\Numeric\NegativeOrZeroRule;
use KaririCode\Validator\Core\Rule\Numeric\NegativeRule;
use KaririCode\Validator\Core\Rule\Numeric\PositiveRule;
use KaririCode\Validator\Core\Rule\Numeric\RangeRule;
use KaririCode\Validator\Core\Rule\String\AlphanumericRule;
use KaririCode\Validator\Core\Rule\String\AlphaRule;
use KaririCode\Validator\Core\Rule\String\EmailRule;
use KaririCode\Validator\Core\Rule\String\EndsWithRule;
use KaririCode\Validator\Core\Rule\String\HostnameRule;
use KaririCode\Validator\Core\Rule\String\IpRule;
use KaririCode\Validator\Core\Rule\String\JsonRule;
use KaririCode\Validator\Core\Rule\String\LengthRule;
use KaririCode\Validator\Core\Rule\String\NotEmptyRule;
use KaririCode\Validator\Core\Rule\String\PatternRule;
use KaririCode\Validator\Core\Rule\String\SlugRule;
use KaririCode\Validator\Core\Rule\String\StartsWithRule;
use KaririCode\Validator\Core\Rule\String\UlidRule;
use KaririCode\Validator\Core\Rule\String\UrlRule;
use KaririCode\Validator\Core\Rule\String\UuidRule;
use KaririCode\Validator\Core\Rule\Type\InstanceOfRule;
use KaririCode\Validator\Core\Rule\Type\TypeRule;

// ── Core: InMemoryRuleRegistry ───────────────────────────────────────
// The RuleRegistry the engine uses unless given another.
// ─────────────────────────────────────────────────────────────────────

/**
 * Keeps rules by alias in memory. withDefaults() registers the 52
 * built-in rules that take their configuration from parameters; the five
 * composite rules (each, callback, composite, conditional,
 * at_least_one_of) wrap other rules or closures, so they are built in
 * code and registered under an alias of the application's choice.
 *
 * Preconditions: an alias is a non-empty string, registered once.
 *
 * Thread-safety: register before sharing; resolution only reads.
 *
 * Side effects: register() adds to the registry.
 *
 * Example:
 * ```php
 * use KaririCode\Validator\Core\InMemoryRuleRegistry;
 * use KaririCode\Validator\Core\Rule\Logic\CallbackRule;
 * use KaririCode\Validator\Core\RuleContext;
 *
 * $registry = InMemoryRuleRegistry::withDefaults();
 * $registry->register('even', new CallbackRule(static fn(mixed $v): bool => is_int($v) && $v % 2 === 0));
 * assert($registry->has('email'));
 * assert($registry->resolve('even')->validate(4, new RuleContext()));
 * ```
 *
 * References: ADR-001; SPEC-002.
 *
 * @api
 */
final class InMemoryRuleRegistry implements RuleRegistry
{
    /** @var array<array-key, ValidationRule> PHP canonicalizes numeric string keys. */
    private array $rules = [];

    /**
     * Create an independent registry with the built-in named rules.
     *
     * Preconditions: none.
     *
     * Thread-safety: Each call creates a new registry; register custom rules before sharing.
     *
     * Side effects: none outside the new instance.
     *
     * References: ADR-001; SPEC-002.
     */
    public static function withDefaults(): self
    {
        $registry = new self();

        foreach (self::defaults() as $alias => $rule) {
            $registry->register($alias, $rule);
        }

        return $registry;
    }

    /**
     * Reject an empty or duplicate alias with VAL_3203 or VAL_3201 respectively.
     *
     * {@inheritDoc}
     * References: ADR-001; SPEC-001 §9.
     */
    #[\Override]
    public function register(string $alias, ValidationRule $rule): void
    {
        if ($alias === '') {
            throw InvalidRuleException::emptyAlias();
        }

        if (isset($this->rules[$alias])) {
            throw DuplicateRuleAliasException::duplicateAlias($alias);
        }

        $this->rules[$alias] = $rule;
    }

    /**
     * Return the same registered instance; an absent alias throws VAL_3202.
     *
     * {@inheritDoc}
     * References: ADR-001; SPEC-001 §9.
     */
    #[\Override]
    public function resolve(string $alias): ValidationRule
    {
        return $this->rules[$alias] ?? throw UnknownRuleAliasException::unknownAlias($alias);
    }

    #[\Override]
    public function has(string $alias): bool
    {
        return isset($this->rules[$alias]);
    }

    /**
     * {@inheritDoc}
     *
     * Registration order is preserved; canonical integer array keys are
     * converted back to strings.
     */
    #[\Override]
    public function aliases(): array
    {
        return array_map(strval(...), array_keys($this->rules));
    }

    /**
     * @return array<string, ValidationRule>
     */
    private static function defaults(): array
    {
        return [
            'required' => new RequiredRule(),
            'not_null' => new NotNullRule(),
            'nullable' => new NullableRule(),
            'choice' => new ChoiceRule(),
            'email' => new EmailRule(),
            'url' => new UrlRule(),
            'length' => new LengthRule(),
            'pattern' => new PatternRule(),
            'not_empty' => new NotEmptyRule(),
            'alpha' => new AlphaRule(),
            'alphanumeric' => new AlphanumericRule(),
            'uuid' => new UuidRule(),
            'ulid' => new UlidRule(),
            'ip' => new IpRule(),
            'json' => new JsonRule(),
            'hostname' => new HostnameRule(),
            'slug' => new SlugRule(),
            'starts_with' => new StartsWithRule(),
            'ends_with' => new EndsWithRule(),
            'integer' => new IntegerRule(),
            'decimal' => new DecimalRule(),
            'positive' => new PositiveRule(),
            'negative' => new NegativeRule(),
            'negative_or_zero' => new NegativeOrZeroRule(),
            'range' => new RangeRule(),
            'equal_to' => new EqualToRule(),
            'not_equal_to' => new NotEqualToRule(),
            'greater_than' => new GreaterThanRule(),
            'greater_than_or_equal' => new GreaterThanOrEqualRule(),
            'less_than' => new LessThanRule(),
            'less_than_or_equal' => new LessThanOrEqualRule(),
            'between' => new BetweenRule(),
            'date_format' => new DateFormatRule(),
            'date_before' => new DateBeforeRule(),
            'date_after' => new DateAfterRule(),
            'date_between' => new DateBetweenRule(),
            'type' => new TypeRule(),
            'instance_of' => new InstanceOfRule(),
            'count' => new CountRule(),
            'unique' => new UniqueElementsRule(),
            'key_exists' => new KeyExistsRule(),
            'same_as' => new SameAsRule(),
            'different_from' => new DifferentFromRule(),
            'required_with' => new RequiredWithRule(),
            'required_without' => new RequiredWithoutRule(),
            'luhn' => new LuhnRule(),
            'iban' => new IbanRule(),
            'bic' => new BicRule(),
            'cpf' => new CpfRule(),
            'cnpj' => new CnpjRule(),
            'cep' => new CepRule(),
            'pis' => new PisRule(),
        ];
    }
}
