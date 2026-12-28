<?php

declare(strict_types=1);

namespace KaririCode\Validator\Core;

use DateTimeInterface;
use KaririCode\Validator\Configuration\ValidatorConfiguration;
use KaririCode\Validator\Contract\MessageResolver;

// ── Core: DefaultMessageResolver ─────────────────────────────────────
// Messages from a catalog per locale, with English and the rule as fallbacks.
// ─────────────────────────────────────────────────────────────────────

/**
 * Resolves an error code to the message of the requested locale, then to
 * the English one, then to the fallback the rule reported, and fills the
 * {placeholders}: strings and numbers as written, booleans as true and
 * false, lists of scalars joined with commas, dates as Y-m-d (with the
 * time when it is not midnight), and null as an empty string. Values of other types leave their
 * placeholder untouched.
 *
 * Preconditions: messages map locales to maps of error codes to strings.
 *
 * Thread-safety: immutable; withMessages() returns a copy.
 *
 * Side effects: none.
 *
 * Example:
 * ```php
 * use KaririCode\Validator\Core\DefaultMessageResolver;
 *
 * $resolver = (new DefaultMessageResolver('pt_BR'))->withMessages('pt_BR', ['custom.even' => 'O campo {field} deve ser par.']);
 * assert($resolver->resolve('custom.even', '', ['field' => 'n']) === 'O campo n deve ser par.');
 * ```
 *
 * References: ADR-005.
 *
 * @api
 */
final readonly class DefaultMessageResolver implements MessageResolver
{
    /**
     * @param array<string, array<string, string>> $messages locale => error code => message
     */
    public function __construct(
        public string $locale = 'en',
        public array $messages = MessageCatalog::MESSAGES,
    ) {}

    /**
     * Create a resolver with the configured locale and custom message overrides.
     *
     * Preconditions: Configuration has validated its locale and message-map shape.
     *
     * Thread-safety: The returned resolver is immutable.
     *
     * Side effects: none.
     *
     * References: ADR-005; SPEC-001 §8.
     */
    public static function fromConfiguration(ValidatorConfiguration $configuration): self
    {
        $resolver = new self($configuration->defaultLocale);

        foreach ($configuration->customMessages as $locale => $messages) {
            $resolver = $resolver->withMessages($locale, $messages);
        }

        return $resolver;
    }

    /**
     * Create an independent resolver with locale-specific error-code overrides.
     *
     * Preconditions: Messages map error codes to strings; matching codes for that locale are
     * replaced, and other locales and codes are retained.
     *
     * Thread-safety: Immutable.
     *
     * Side effects: none; the original catalog stays intact.
     *
     * References: ADR-005; SPEC-001 §6.
     *
     * @param array<string, string> $messages error code => message
     */
    public function withMessages(string $locale, array $messages): self
    {
        $catalog = $this->messages;
        $catalog[$locale] = [...$catalog[$locale] ?? [], ...$messages];

        return new self($this->locale, $catalog);
    }

    /**
     * Try the requested or configured locale, then English, then the rule fallback.
     *
     * {@inheritDoc}
     * References: ADR-005; SPEC-001 §6.
     */
    #[\Override]
    public function resolve(string $errorCode, string $fallback, array $parameters = [], ?string $locale = null): string
    {
        $message = $this->messages[$locale ?? $this->locale][$errorCode] ?? $this->messages['en'][$errorCode] ?? $fallback;
        $replacements = [];

        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($parameters as $name => $value) {
            $text = self::text($value);

            if ($text !== null) {
                $replacements['{' . $name . '}'] = $text;
            }
        }

        return strtr($message, $replacements);
    }

    private static function text(mixed $value): ?string
    {
        return match (true) {
            is_scalar($value) => self::scalar($value),
            $value === null => '',
            $value instanceof DateTimeInterface => $value->format($value->format('His') === '000000' ? 'Y-m-d' : 'Y-m-d H:i:s'),
            is_array($value) && array_is_list($value) => self::join($value),
            default => null,
        };
    }

    /**
     * @param list<mixed> $values
     */
    private static function join(array $values): ?string
    {
        $texts = [];

        foreach ($values as $value) {
            if (!is_scalar($value)) {
                return null;
            }

            $texts[] = self::scalar($value);
        }

        return implode(', ', $texts);
    }

    private static function scalar(bool|int|float|string $value): string
    {
        return is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
    }
}
