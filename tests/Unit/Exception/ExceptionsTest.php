<?php

declare(strict_types=1);

namespace KaririCode\Validator\Tests\Unit\Exception;

use Closure;
use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\Validation;
use KaririCode\Validator\Configuration\ValidatorConfiguration;
use KaririCode\Validator\Exception\ConfigurationException;
use KaririCode\Validator\Exception\InvalidRuleException;
use KaririCode\Validator\Exception\UnsupportedInputException;
use KaririCode\Validator\Exception\ValidationException;
use KaririCode\Validator\Exception\ValidatorCode;
use KaririCode\Validator\Exception\ValidatorException;
use KaririCode\Validator\Core\Result\ValidationError;
use KaririCode\Validator\Core\Result\ValidationResult;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

// ── Unit: ExceptionsTest ─────────────────────────────────────────────
// Each named constructor: its code, its family, its message, its data.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(ValidatorCode::class)]
#[CoversClass(InvalidRuleException::class)]
#[CoversClass(ConfigurationException::class)]
#[CoversClass(ValidationException::class)]
#[CoversClass(UnsupportedInputException::class)]
#[CoversClass(ValidatorConfiguration::class)]
final class ExceptionsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(): Throwable, ValidatorCode, class-string, string}>
     */
    public static function exceptions(): iterable
    {
        yield 'duplicate alias' => [static fn(): Throwable => InvalidRuleException::duplicateAlias('email'), ValidatorCode::DuplicateRuleAlias, Configuration::class, 'A rule is already registered under the alias "email".'];
        yield 'unknown alias' => [static fn(): Throwable => InvalidRuleException::unknownAlias("ema\nil"), ValidatorCode::UnknownRuleAlias, Configuration::class, 'No rule is registered under the alias "ema\\nil".'];
        yield 'invalid definition' => [static fn(): Throwable => InvalidRuleException::invalidDefinition('name', 'a reason'), ValidatorCode::InvalidRuleDefinition, Configuration::class, 'Invalid rule definition for field "name": a reason.'];
        yield 'empty alias' => [static fn(): Throwable => InvalidRuleException::emptyAlias(), ValidatorCode::InvalidRuleDefinition, Configuration::class, 'A rule alias must not be empty.'];
        yield 'no rules' => [static fn(): Throwable => InvalidRuleException::noRules('CompositeRule'), ValidatorCode::InvalidRuleDefinition, Configuration::class, 'CompositeRule needs at least one rule.'];
        yield 'missing parameter' => [static fn(): Throwable => InvalidRuleException::missingParameter('age', 'min'), ValidatorCode::MissingRuleParameter, Configuration::class, 'A rule on field "age" needs the parameter "min".'];
        yield 'missing bounds' => [static fn(): Throwable => InvalidRuleException::missingBounds('age'), ValidatorCode::MissingRuleParameter, Configuration::class, 'A rule on field "age" needs the parameter "min", "max" or both.'];
        yield 'invalid parameter' => [static fn(): Throwable => InvalidRuleException::invalidParameter(field: 'age', parameter: 'min', expected: 'an integer', given: 'string'), ValidatorCode::InvalidRuleParameter, Configuration::class, 'The parameter "min" of a rule on field "age" must be an integer, string given.'];
        yield 'invalid parameter, nothing given' => [static fn(): Throwable => InvalidRuleException::invalidParameter(field: 'age', parameter: 'choices', expected: 'a non-empty list'), ValidatorCode::InvalidRuleParameter, Configuration::class, 'The parameter "choices" of a rule on field "age" must be a non-empty list.'];
        yield 'unknown parameter' => [static fn(): Throwable => InvalidRuleException::unknownParameter(field: 'password', rule: 'length', parameter: 'minimum', known: ['min', 'max']), ValidatorCode::UnknownRuleParameter, Configuration::class, 'The rule "length" on field "password" has no parameter "minimum"; it takes "min", "max".'];
        yield 'unknown parameter, none taken' => [static fn(): Throwable => InvalidRuleException::unknownParameter(field: 'email', rule: 'email', parameter: "str\nict", known: []), ValidatorCode::UnknownRuleParameter, Configuration::class, 'The rule "email" on field "email" has no parameter "str\\nict"; it takes no parameters.'];
        yield 'rulesNotAList' => [static fn(): Throwable => InvalidRuleException::rulesNotAList('a.b'), ValidatorCode::InvalidRuleDefinition, Configuration::class, 'Invalid rule definition for field "a.b": the rules of a field are a list.'];
        yield 'ruleMalformed' => [static fn(): Throwable => InvalidRuleException::ruleMalformed('a.b'), ValidatorCode::InvalidRuleDefinition, Configuration::class, 'Invalid rule definition for field "a.b": a rule is an alias, a ValidationRule, or [alias or rule, parameters].'];
        yield 'ruleNameMissing' => [static fn(): Throwable => InvalidRuleException::ruleNameMissing('a.b'), ValidatorCode::InvalidRuleDefinition, Configuration::class, 'Invalid rule definition for field "a.b": the first item names the rule, by alias or as a ValidationRule.'];
        yield 'ruleParametersNotAMap' => [static fn(): Throwable => InvalidRuleException::ruleParametersNotAMap('a.b'), ValidatorCode::InvalidRuleDefinition, Configuration::class, 'Invalid rule definition for field "a.b": the parameters of a rule are a map of names to values.'];
        yield 'parameterNotAnInteger' => [static fn(): Throwable => InvalidRuleException::parameterNotAnInteger(field: 'f', parameter: 'times', givenType: 'string'), ValidatorCode::InvalidRuleParameter, Configuration::class, 'The parameter "times" of a rule on field "f" must be an integer, string given.'];
        yield 'parameterNotANumber' => [static fn(): Throwable => InvalidRuleException::parameterNotANumber(field: 'f', parameter: 'rate', givenType: 'string'), ValidatorCode::InvalidRuleParameter, Configuration::class, 'The parameter "rate" of a rule on field "f" must be a finite number, string given.'];
        yield 'parameterNotAString' => [static fn(): Throwable => InvalidRuleException::parameterNotAString(field: 'f', parameter: 'separator', givenType: 'int'), ValidatorCode::InvalidRuleParameter, Configuration::class, 'The parameter "separator" of a rule on field "f" must be a string, int given.'];
        yield 'parameterNotAnArray' => [static fn(): Throwable => InvalidRuleException::parameterNotAnArray(field: 'f', parameter: 'map', givenType: 'string'), ValidatorCode::InvalidRuleParameter, Configuration::class, 'The parameter "map" of a rule on field "f" must be an array, string given.'];
        yield 'parameterBelowMinimum' => [static fn(): Throwable => InvalidRuleException::parameterBelowMinimum(field: 'f', parameter: 'times', minimum: 0), ValidatorCode::InvalidRuleParameter, Configuration::class, 'The parameter "times" of a rule on field "f" must be an integer of 0 or more.'];
        yield 'schemesInvalid' => [static fn(): Throwable => InvalidRuleException::schemesInvalid(field: 'f', givenType: 'string'), ValidatorCode::InvalidRuleParameter, Configuration::class, 'The parameter "schemes" of a rule on field "f" must be a non-empty list of scheme names, string given.'];
        yield 'keyInvalid' => [static fn(): Throwable => InvalidRuleException::keyInvalid(field: 'f', givenType: 'string'), ValidatorCode::InvalidRuleParameter, Configuration::class, 'The parameter "key" of a rule on field "f" must be an integer or a string, string given.'];
        yield 'choicesEmpty' => [static fn(): Throwable => InvalidRuleException::choicesEmpty('f'), ValidatorCode::InvalidRuleParameter, Configuration::class, 'The parameter "choices" of a rule on field "f" must be a non-empty list.'];
        yield 'ipVersionInvalid' => [static fn(): Throwable => InvalidRuleException::ipVersionInvalid('f'), ValidatorCode::InvalidRuleParameter, Configuration::class, 'The parameter "version" of a rule on field "f" must be 4 or 6.'];
        yield 'typeNameUnknown' => [static fn(): Throwable => InvalidRuleException::typeNameUnknown('f'), ValidatorCode::InvalidRuleParameter, Configuration::class, 'The parameter "type" of a rule on field "f" must be string, int, float, bool, array, object, null, numeric, scalar or callable.'];
        yield 'patternEmpty' => [static fn(): Throwable => InvalidRuleException::patternEmpty('f'), ValidatorCode::InvalidRuleParameter, Configuration::class, 'The parameter "pattern" of a rule on field "f" must be a regular expression.'];
        yield 'patternInvalid' => [static fn(): Throwable => InvalidRuleException::patternInvalid('f'), ValidatorCode::InvalidRuleParameter, Configuration::class, 'The parameter "pattern" of a rule on field "f" must be a regular expression that compiles.'];
        yield 'affixEmpty' => [static fn(): Throwable => InvalidRuleException::affixEmpty(field: 'f', parameter: 'separator'), ValidatorCode::InvalidRuleParameter, Configuration::class, 'The parameter "separator" of a rule on field "f" must be a non-empty string.'];
        yield 'classUnknown' => [static fn(): Throwable => InvalidRuleException::classUnknown('f'), ValidatorCode::InvalidRuleParameter, Configuration::class, 'The parameter "class" of a rule on field "f" must be an existing class, interface or enum.'];
        yield 'dateBoundInvalid' => [static fn(): Throwable => InvalidRuleException::dateBoundInvalid(field: 'f', parameter: 'after', format: 'Y-m-d'), ValidatorCode::InvalidRuleParameter, Configuration::class, 'The parameter "after" of a rule on field "f" must be a date in the format "Y-m-d" or a DateTimeInterface.'];
        yield 'compositeWithoutRules' => [static fn(): Throwable => InvalidRuleException::compositeWithoutRules('CompositeRule'), ValidatorCode::InvalidRuleDefinition, Configuration::class, 'CompositeRule needs at least one rule.'];
        yield 'parameterNotTaken' => [static fn(): Throwable => InvalidRuleException::parameterNotTaken(field: 'f', ruleName: 'string.repeat', known: ['times', 'separator']), ValidatorCode::UnknownRuleParameter, Configuration::class, 'The rule "string.repeat" on field "f" was given a parameter it does not take; it takes "times", "separator".'];
        yield 'parameterNotTaken, none taken' => [static fn(): Throwable => InvalidRuleException::parameterNotTaken(field: 'f', ruleName: 'string.lower', known: []), ValidatorCode::UnknownRuleParameter, Configuration::class, 'The rule "string.lower" on field "f" was given a parameter it does not take; it takes no parameters.'];
        yield 'named arguments' => [static fn(): Throwable => InvalidRuleException::namedArguments('Validate', ['min']), ValidatorCode::NamedAttributeArguments, Configuration::class, "#[Validate] takes no named arguments (min); pass parameters as ['alias', ['parameter' => value]]."];
        yield 'invalid setting' => [static fn(): Throwable => ConfigurationException::invalidSetting('failFast', 'is wrong'), ValidatorCode::InvalidSetting, Configuration::class, 'The validator setting "failFast" is wrong.'];
        yield 'defaultLocaleEmpty' => [static fn(): Throwable => ConfigurationException::defaultLocaleEmpty(), ValidatorCode::InvalidSetting, Configuration::class, 'The validator setting "defaultLocale" must not be empty.'];
        yield 'maxErrorsPerFieldNegative' => [static fn(): Throwable => ConfigurationException::maxErrorsPerFieldNegative(), ValidatorCode::InvalidSetting, Configuration::class, 'The validator setting "maxErrorsPerField" must be 0 (no limit) or more.'];
        yield 'customMessagesMalformed' => [static fn(): Throwable => ConfigurationException::customMessagesMalformed(), ValidatorCode::InvalidSetting, Configuration::class, 'The validator setting "customMessages" must map locales to maps of error codes to strings.'];
        yield 'invalid binding' => [static fn(): Throwable => ConfigurationException::invalidBinding('App\\Service', 'string'), ValidatorCode::InvalidBinding, Configuration::class, 'The container resolves "App\\\\Service" to string, which is not an instance of it.'];
        yield 'validation failed' => [static fn(): Throwable => ValidationException::failed(new ValidationResult(new ValidationError('a', 'x', 'm'), new ValidationError('b', 'y', 'n'), new ValidationError('a', 'z', 'o'))), ValidatorCode::ValidationFailed, Validation::class, '3 validation error(s) on "a", "b".'];
        yield 'unsupported input' => [static fn(): Throwable => UnsupportedInputException::notAnArray('string'), ValidatorCode::UnsupportedInput, Validation::class, 'The validation processor expects an array of fields, string given.'];
    }

    /**
     * @param Closure(): Throwable $build
     * @param class-string         $family
     */
    #[Test]
    #[DataProvider('exceptions')]
    public function eachExceptionCarriesItsCodeFamilyAndMessage(Closure $build, ValidatorCode $code, string $family, string $message): void
    {
        $exception = $build();
        self::assertInstanceOf(ValidatorException::class, $exception);
        self::assertInstanceOf($family, $exception);
        self::assertSame($code, $exception->errorCode);
        self::assertSame($code->value, $exception->getCode());
        self::assertSame("[VAL_{$code->value}] {$message}", $exception->getMessage());
    }

    #[Test]
    public function aValidationExceptionCarriesTheResult(): void
    {
        $result = new ValidationResult(new ValidationError('email', 'string.email', 'Bad.'));

        self::assertSame($result, ValidationException::failed($result)->result);
    }

    /**
     * What a handler reads instead of the message (Specification 4.8.1 §8.4; ADR-010).
     *
     * @return iterable<string, array{Closure(): Throwable, array<string, mixed>}>
     */
    public static function failureData(): iterable
    {
        yield 'duplicateAlias' => [static fn(): Throwable => InvalidRuleException::duplicateAlias('trim'), ['alias' => 'trim']];
        yield 'unknownAlias' => [static fn(): Throwable => InvalidRuleException::unknownAlias('trim'), ['alias' => 'trim']];
        yield 'emptyAlias' => [static fn(): Throwable => InvalidRuleException::emptyAlias(), []];
        yield 'missingParameter' => [static fn(): Throwable => InvalidRuleException::missingParameter('f', 'times'), ['field' => 'f', 'parameter' => 'times']];
        yield 'missingBounds' => [static fn(): Throwable => InvalidRuleException::missingBounds('f'), ['field' => 'f']];
        yield 'rulesNotAList' => [static fn(): Throwable => InvalidRuleException::rulesNotAList('a.b'), ['field' => 'a.b']];
        yield 'ruleMalformed' => [static fn(): Throwable => InvalidRuleException::ruleMalformed('a.b'), ['field' => 'a.b']];
        yield 'ruleNameMissing' => [static fn(): Throwable => InvalidRuleException::ruleNameMissing('a.b'), ['field' => 'a.b']];
        yield 'ruleParametersNotAMap' => [static fn(): Throwable => InvalidRuleException::ruleParametersNotAMap('a.b'), ['field' => 'a.b']];
        yield 'parameterNotAnInteger' => [static fn(): Throwable => InvalidRuleException::parameterNotAnInteger(field: 'f', parameter: 'times', givenType: 'string'), ['field' => 'f', 'parameter' => 'times', 'givenType' => 'string']];
        yield 'parameterNotANumber' => [static fn(): Throwable => InvalidRuleException::parameterNotANumber(field: 'f', parameter: 'rate', givenType: 'string'), ['field' => 'f', 'parameter' => 'rate', 'givenType' => 'string']];
        yield 'parameterNotAString' => [static fn(): Throwable => InvalidRuleException::parameterNotAString(field: 'f', parameter: 'separator', givenType: 'int'), ['field' => 'f', 'parameter' => 'separator', 'givenType' => 'int']];
        yield 'parameterNotAnArray' => [static fn(): Throwable => InvalidRuleException::parameterNotAnArray(field: 'f', parameter: 'map', givenType: 'string'), ['field' => 'f', 'parameter' => 'map', 'givenType' => 'string']];
        yield 'parameterBelowMinimum' => [static fn(): Throwable => InvalidRuleException::parameterBelowMinimum(field: 'f', parameter: 'times', minimum: 0), ['field' => 'f', 'parameter' => 'times', 'minimum' => 0]];
        yield 'schemesInvalid' => [static fn(): Throwable => InvalidRuleException::schemesInvalid(field: 'f', givenType: 'string'), ['field' => 'f', 'parameter' => 'schemes', 'givenType' => 'string']];
        yield 'keyInvalid' => [static fn(): Throwable => InvalidRuleException::keyInvalid(field: 'f', givenType: 'string'), ['field' => 'f', 'parameter' => 'key', 'givenType' => 'string']];
        yield 'choicesEmpty' => [static fn(): Throwable => InvalidRuleException::choicesEmpty('f'), ['field' => 'f', 'parameter' => 'choices']];
        yield 'ipVersionInvalid' => [static fn(): Throwable => InvalidRuleException::ipVersionInvalid('f'), ['field' => 'f', 'parameter' => 'version']];
        yield 'typeNameUnknown' => [static fn(): Throwable => InvalidRuleException::typeNameUnknown('f'), ['field' => 'f', 'parameter' => 'type']];
        yield 'patternEmpty' => [static fn(): Throwable => InvalidRuleException::patternEmpty('f'), ['field' => 'f', 'parameter' => 'pattern']];
        yield 'patternInvalid' => [static fn(): Throwable => InvalidRuleException::patternInvalid('f'), ['field' => 'f', 'parameter' => 'pattern']];
        yield 'affixEmpty' => [static fn(): Throwable => InvalidRuleException::affixEmpty(field: 'f', parameter: 'separator'), ['field' => 'f', 'parameter' => 'separator']];
        yield 'classUnknown' => [static fn(): Throwable => InvalidRuleException::classUnknown('f'), ['field' => 'f', 'parameter' => 'class']];
        yield 'dateBoundInvalid' => [static fn(): Throwable => InvalidRuleException::dateBoundInvalid(field: 'f', parameter: 'after', format: 'Y-m-d'), ['field' => 'f', 'parameter' => 'after', 'format' => 'Y-m-d']];
        yield 'compositeWithoutRules' => [static fn(): Throwable => InvalidRuleException::compositeWithoutRules('CompositeRule'), ['ruleClass' => 'CompositeRule']];
        yield 'parameterNotTaken' => [static fn(): Throwable => InvalidRuleException::parameterNotTaken(field: 'f', ruleName: 'string.repeat', known: ['times', 'separator']), ['field' => 'f', 'ruleName' => 'string.repeat', 'known' => ['times', 'separator']]];
        yield 'parameterNotTaken, none taken' => [static fn(): Throwable => InvalidRuleException::parameterNotTaken(field: 'f', ruleName: 'string.lower', known: []), ['field' => 'f', 'ruleName' => 'string.lower']];
        yield 'namedArguments' => [static fn(): Throwable => InvalidRuleException::namedArguments(attribute: 'Validate', names: ['times']), ['attribute' => 'Validate', 'names' => ['times']]];
        yield 'invalidBinding' => [static fn(): Throwable => ConfigurationException::invalidBinding(id: 'App\\Service', type: 'array'), ['serviceId' => 'App\\Service', 'resolvedType' => 'array']];
        yield 'notAnArray' => [static fn(): Throwable => UnsupportedInputException::notAnArray('string'), ['givenType' => 'string']];
        yield 'defaultLocaleEmpty' => [static fn(): Throwable => ConfigurationException::defaultLocaleEmpty(), ['setting' => 'defaultLocale']];
        yield 'maxErrorsPerFieldNegative' => [static fn(): Throwable => ConfigurationException::maxErrorsPerFieldNegative(), ['setting' => 'maxErrorsPerField']];
        yield 'customMessagesMalformed' => [static fn(): Throwable => ConfigurationException::customMessagesMalformed(), ['setting' => 'customMessages']];
    }

    /**
     * @param Closure(): Throwable $build
     * @param array<string, mixed>  $data
     */
    #[Test]
    #[DataProvider('failureData')]
    public function eachFailureCarriesItsData(Closure $build, array $data): void
    {
        $failure = $build();
        $carried = [];

        foreach (new \ReflectionObject($failure)->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            $value = $property->getValue($failure);

            if ($property->getDeclaringClass()->getName() === $failure::class && null !== $value && '' !== $value && [] !== $value) {
                $carried[$property->getName()] = $value;
            }
        }

        self::assertSame($data, $carried);
    }

    #[Test]
    public function theFactoriesThatTakeATextOrRepeatAParameterAreDeprecated(): void
    {
        foreach (['invalidDefinition', 'invalidParameter', 'unknownParameter', 'noRules'] as $method) {
            self::assertMatchesRegularExpression('/@deprecated 4\\.1\\.0 Removed in 5\\.0\\.0/', (string) new \ReflectionMethod(InvalidRuleException::class, $method)->getDocComment(), $method);
        }
    }

    #[Test]
    public function theSettingFactoryThatTakesATextIsDeprecated(): void
    {
        self::assertMatchesRegularExpression('/@deprecated 4\.1\.0 Removed in 5\.0\.0/', (string) new \ReflectionMethod(ConfigurationException::class, 'invalidSetting')->getDocComment());
    }

    #[Test]
    public function theInheritedConstructorsAreDeprecated(): void
    {
        foreach ([ConfigurationException::class, InvalidRuleException::class, UnsupportedInputException::class] as $class) {
            self::assertMatchesRegularExpression('/@deprecated 4\\.1\\.0 Private in 5\\.0\\.0/', (string) new \ReflectionMethod($class, '__construct')->getDocComment(), $class);
        }
    }

    #[Test]
    public function theCodeTableNamesItsPrefixAndBlock(): void
    {
        self::assertSame('VAL', ValidatorCode::prefix());
        self::assertSame([3200, 3299], [ValidatorCode::block()->first, ValidatorCode::block()->last]);
    }

    /**
     * @return iterable<string, array{Closure(): ValidatorConfiguration, non-empty-string}>
     */
    public static function badSettings(): iterable
    {
        $catalog = '"customMessages" must map locales to maps of error codes to strings.';
        yield 'empty locale' => [static fn(): ValidatorConfiguration => new ValidatorConfiguration(defaultLocale: ''), '"defaultLocale" must not be empty.'];
        yield 'negative limit' => [static fn(): ValidatorConfiguration => new ValidatorConfiguration(maxErrorsPerField: -1), '"maxErrorsPerField" must be 0 (no limit) or more.'];
        yield 'messages not per locale' => [static fn(): ValidatorConfiguration => new ValidatorConfiguration(customMessages: ['custom.even' => 'Even.']), $catalog];
        yield 'locale as an integer' => [static fn(): ValidatorConfiguration => new ValidatorConfiguration(customMessages: [['custom.even' => 'Even.']]), $catalog];
        yield 'code as an integer' => [static fn(): ValidatorConfiguration => new ValidatorConfiguration(customMessages: ['en' => ['Even.']]), $catalog];
        yield 'message not a string' => [static fn(): ValidatorConfiguration => new ValidatorConfiguration(customMessages: ['en' => ['custom.even' => 1]]), $catalog];
    }

    /**
     * @param Closure(): ValidatorConfiguration $build
     * @param non-empty-string                  $ending
     */
    #[Test]
    #[DataProvider('badSettings')]
    public function invalidSettingsAreRefused(Closure $build, string $ending): void
    {
        try {
            $build();
            self::fail('The setting was accepted.');
        } catch (ConfigurationException $exception) {
            self::assertSame(ValidatorCode::InvalidSetting, $exception->errorCode);
            self::assertStringEndsWith($ending, $exception->getMessage());
        }
    }

    #[Test]
    public function theConfigurationHasCollectAllDefaults(): void
    {
        $configuration = new ValidatorConfiguration();

        self::assertSame(['en', false, 0, []], [$configuration->defaultLocale, $configuration->failFast, $configuration->maxErrorsPerField, $configuration->customMessages]);
        self::assertSame(['en' => ['a' => 'b', 'c' => 'd'], 'es' => ['e' => 'f']], (new ValidatorConfiguration(customMessages: ['en' => ['a' => 'b', 'c' => 'd'], 'es' => ['e' => 'f']]))->customMessages);
    }
}
