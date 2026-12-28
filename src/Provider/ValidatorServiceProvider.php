<?php

declare(strict_types=1);

namespace KaririCode\Validator\Provider;

use KaririCode\Validator\Exception\InvalidBindingException;
use Closure;
use KaririCode\Contract\DI\BindableContainer;
use KaririCode\Contract\DI\ServiceProvider;
use KaririCode\Contract\Inspection\PropertyInspector;
use KaririCode\Validator\Configuration\ValidatorConfiguration;
use KaririCode\Validator\Contract\MessageResolver;
use KaririCode\Validator\Contract\RuleRegistry;
use KaririCode\Validator\Core\AttributeValidator;
use KaririCode\Validator\Core\DefaultMessageResolver;
use KaririCode\Validator\Core\InMemoryRuleRegistry;
use KaririCode\Validator\Core\ValidatorEngine;
use KaririCode\Validator\Exception\ConfigurationException;

// ── Provider: ValidatorServiceProvider ───────────────────────────────
// Registers the validator in a kariricode/contract container.
// ─────────────────────────────────────────────────────────────────────

/**
 * Binds, as singletons, the rule registry with the built-in rules, the
 * message resolver for the configured locale, the engine, and the
 * AttributeValidator. The AttributeValidator takes the PropertyInspector
 * the container holds, so bind one (kariricode/property-inspector's
 * ReflectionPropertyInspector) before resolving it.
 *
 * Preconditions: services are resolved after register(); a binding that
 * resolves to the wrong type throws InvalidBindingException.
 *
 * Thread-safety: immutable; the container owns the instances.
 *
 * Side effects: register() adds bindings to the container.
 *
 * Example:
 * ```php
 * // illustrative — install kariricode/dependency-injection ^5.0 in the application.
 * use KaririCode\Validator\Provider\ValidatorServiceProvider;
 * use KaririCode\Validator\Configuration\ValidatorConfiguration;
 * use KaririCode\DependencyInjection\Core\Container;
 * use KaririCode\Validator\Core\ValidatorEngine;
 *
 * $container = new Container();
 * $provider = new ValidatorServiceProvider(new ValidatorConfiguration(defaultLocale: 'pt_BR'));
 * $provider->register($container);
 * $engine = $container->get(ValidatorEngine::class);
 * assert($engine instanceof ValidatorEngine);
 * assert($engine->validate(['email' => 'ana@example.com'], ['email' => ['email']])->isValid());
 * ```
 *
 * References: kariricode/contract DI\ServiceProvider; ADR-006.
 *
 * @api
 */
final readonly class ValidatorServiceProvider implements ServiceProvider
{
    public function __construct(
        private ValidatorConfiguration $configuration = new ValidatorConfiguration(),
        private ?Closure $observer = null,
    ) {}

    /**
     * Install the validator services as lazy singleton bindings.
     *
     * Preconditions: The container must implement the binding and resolution ports; bind
     * PropertyInspector before resolving AttributeValidator. A configured service of the wrong type
     * throws InvalidBindingException when resolved.
     *
     * Thread-safety: The container owns synchronization and singleton lifetimes; register during
     * application setup.
     *
     * Side effects: Adds four service bindings to the container; resolving them belongs to the
     * container.
     *
     * References: ADR-003; ADR-006; SPEC-001 §10.
     */
    #[\Override]
    public function register(BindableContainer $container): void
    {
        $container->bind(abstract: RuleRegistry::class, concrete: static fn(): RuleRegistry => InMemoryRuleRegistry::withDefaults(), singleton: true);
        $container->bind(abstract: MessageResolver::class, concrete: fn(): MessageResolver => DefaultMessageResolver::fromConfiguration($this->configuration), singleton: true);
        $container->bind(abstract: ValidatorEngine::class, concrete: fn(): ValidatorEngine => $this->engine($container), singleton: true);
        $container->bind(abstract: AttributeValidator::class, concrete: static fn(): AttributeValidator => new AttributeValidator(
            engine: self::service($container, ValidatorEngine::class),
            inspector: self::service($container, PropertyInspector::class),
        ), singleton: true);
    }

    #[\Override]
    public function boot(): void {}

    private function engine(BindableContainer $container): ValidatorEngine
    {
        return new ValidatorEngine(
            registry: self::service($container, RuleRegistry::class),
            configuration: $this->configuration,
            messages: self::service($container, MessageResolver::class),
            observer: $this->observer,
        );
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private static function service(BindableContainer $container, string $id): object
    {
        /** @var mixed $service Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $service = $container->get($id);

        return $service instanceof $id ? $service : throw InvalidBindingException::invalidBinding(id: $id, type: get_debug_type($service));
    }
}
