<?php

declare(strict_types=1);

namespace KaririCode\Validator\Tests\Unit\Core\Rule;

use ArrayObject;
use KaririCode\Validator\Contract\DeclaresParameters;
use KaririCode\Validator\Core\InMemoryRuleRegistry;
use KaririCode\Validator\Exception\ValidatorException;
use KaririCode\Validator\Tests\Support\RecordingContext;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;

// ── Unit: DeclaredParametersTest ─────────────────────────────────────
// Every aliased rule declares exactly the parameter names it reads.
// ─────────────────────────────────────────────────────────────────────

final class DeclaredParametersTest extends TestCase
{
    /** Values that reach every branch where a rule reads a parameter. */
    private const array SAMPLES = [
        'ana@example.com', '2024-03-12', '12/03/2024', 'abc', '', 42, 2.5, -3, 0, true, null, ['a' => 1], [1, 2, 2],
    ];

    /** Answers the rules check, so none stops before reading the rest. */
    private const array VALUES = [
        'choices' => ['a', 'b'], 'pattern' => '/a/', 'type' => 'string', 'class' => stdClass::class, 'key' => 'a',
        'other' => 'other', 'before' => '2030-01-01', 'after' => '2000-01-01', 'schemes' => ['https'],
    ];

    /**
     * @return iterable<string, array{string}>
     */
    public static function aliases(): iterable
    {
        foreach (InMemoryRuleRegistry::withDefaults()->aliases() as $alias) {
            yield $alias => [$alias];
        }
    }

    #[Test]
    #[DataProvider('aliases')]
    public function aRuleDeclaresTheParametersItReads(string $alias): void
    {
        $rule = InMemoryRuleRegistry::withDefaults()->resolve($alias);
        self::assertInstanceOf(DeclaresParameters::class, $rule);

        /** @var ArrayObject<string, true> $read */
        $read = new ArrayObject();

        foreach (self::SAMPLES as $value) {
            $context = new RecordingContext(names: $read, values: self::VALUES);

            try {
                $rule->validate($value, $context);
                $rule->violation($context);
            } catch (ValidatorException) {
                // A refused answer still shows which names the rule asked for.
            }
        }

        $declared = $rule->parameterNames();
        $asked = array_keys($read->getArrayCopy());
        sort($declared);
        sort($asked);

        self::assertSame($asked, $declared);
        self::assertSame($rule->parameterNames(), array_values(array_unique($rule->parameterNames())));
    }
}
