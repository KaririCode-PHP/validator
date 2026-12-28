<?php

declare(strict_types=1);

namespace KaririCode\Validator\Tests\Unit\Core\Rule;

use KaririCode\Validator\Contract\ValidationRule;
use KaririCode\Validator\Core\Rule\Brazilian\CepRule;
use KaririCode\Validator\Core\Rule\Brazilian\CnpjRule;
use KaririCode\Validator\Core\Rule\Brazilian\CpfRule;
use KaririCode\Validator\Core\Rule\Brazilian\PisRule;
use KaririCode\Validator\Core\Rule\Financial\BicRule;
use KaririCode\Validator\Core\Rule\Financial\IbanRule;
use KaririCode\Validator\Core\Rule\Financial\LuhnRule;
use KaririCode\Validator\Tests\Support\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

// ── Unit: DocumentRulesTest ──────────────────────────────────────────
// Check digits: card numbers, IBAN, BIC, CPF, CNPJ (alphanumeric too), CEP, PIS.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(LuhnRule::class)]
#[CoversClass(IbanRule::class)]
#[CoversClass(BicRule::class)]
#[CoversClass(CpfRule::class)]
#[CoversClass(CnpjRule::class)]
#[CoversClass(CepRule::class)]
#[CoversClass(PisRule::class)]
final class DocumentRulesTest extends RuleTestCase
{
    /**
     * @return iterable<string, array{ValidationRule, mixed}>
     */
    public static function acceptedDocuments(): iterable
    {
        yield 'luhn: card with spaces' => [new LuhnRule(), '4111 1111 1111 1111'];
        yield 'luhn: card with hyphens' => [new LuhnRule(), '4111-1111-1111-1111'];
        yield 'luhn: integer' => [new LuhnRule(), 4111111111111111];
        yield 'luhn: odd length' => [new LuhnRule(), '79927398713'];
        yield 'luhn: eight digits' => [new LuhnRule(), '00000000'];

        yield 'iban: grouped' => [new IbanRule(), 'DE89 3704 0044 0532 0130 00'];
        yield 'iban: compact' => [new IbanRule(), 'GB82WEST12345698765432'];
        yield 'iban: lower case' => [new IbanRule(), 'gb82west12345698765432'];
        yield 'iban: shortest country (15)' => [new IbanRule(), 'NO9386011117947'];
        yield 'iban: 15 characters, computed' => [new IbanRule(), self::iban('XX', str_repeat('7', 11))];
        yield 'iban: 34 characters, computed' => [new IbanRule(), self::iban('XX', str_repeat('A1', 15))];

        yield 'bic: 8 characters' => [new BicRule(), 'DEUTDEFF'];
        yield 'bic: with branch' => [new BicRule(), 'DEUTDEFF500'];
        yield 'bic: lower case, padded' => [new BicRule(), ' deutdeff '];

        yield 'cpf: formatted' => [new CpfRule(), '529.982.247-25'];
        yield 'cpf: bare' => [new CpfRule(), '52998224725'];
        yield 'cpf: partly formatted' => [new CpfRule(), '529982247-25'];
        yield 'cpf: another' => [new CpfRule(), '111.444.777-35'];
        yield 'cpf: first check digit zero (remainder 10)' => [new CpfRule(), '10000000108'];

        yield 'cnpj: numeric, formatted' => [new CnpjRule(), '11.222.333/0001-81'];
        yield 'cnpj: numeric, bare' => [new CnpjRule(), '11222333000181'];
        yield 'cnpj: alphanumeric, RFB example' => [new CnpjRule(), '12.ABC.345/01DE-35'];
        yield 'cnpj: alphanumeric, bare' => [new CnpjRule(), '12ABC34501DE35'];
        yield 'cnpj: letter in the order' => [new CnpjRule(), '12.345.678/000A-08'];
        yield 'cnpj: letters I, O and Q' => [new CnpjRule(), self::cnpj('IOQ123456789')];
        yield 'cnpj: first check digit zero' => [new CnpjRule(), '11000000000108'];
        yield 'cnpj: second check digit zero' => [new CnpjRule(), '00011000000430'];
        yield 'cnpj: check digit 9 (remainder 2)' => [new CnpjRule(), self::cnpjWithRemainderTwo()];

        yield 'cep: formatted' => [new CepRule(), '63100-000'];
        yield 'cep: bare' => [new CepRule(), '01001000'];

        yield 'pis: formatted' => [new PisRule(), '123.45678.90-0'];
        yield 'pis: bare' => [new PisRule(), '12345678900'];
        yield 'pis: check digit zero (remainder 0)' => [new PisRule(), '10000000040'];
        yield 'pis: check digit zero (remainder 1)' => [new PisRule(), self::pisWithRemainder(1)];
        yield 'pis: check digit 9 (remainder 2)' => [new PisRule(), self::pisWithRemainder(2)];
        yield 'pis: check digit from 11 minus the remainder' => [new PisRule(), '12056412545'];
    }

    /**
     * @return iterable<string, array{ValidationRule, mixed}>
     */
    public static function rejectedDocuments(): iterable
    {
        yield 'luhn: odd length, wrong digit' => [new LuhnRule(), '79927398710'];
        yield 'luhn: wrong digit' => [new LuhnRule(), '4111111111111112'];
        yield 'luhn: seven digits' => [new LuhnRule(), '0000000'];
        yield 'luhn: letters' => [new LuhnRule(), '4111x11111111111'];
        yield 'luhn: tab' => [new LuhnRule(), "4111\t1111 1111 1111"];
        yield 'luhn: array' => [new LuhnRule(), [4111111111111111]];
        yield 'luhn: float' => [new LuhnRule(), 4111.0];
        yield 'luhn: trailing newline' => [new LuhnRule(), '4111111111111111' . "\n"];
        yield 'luhn: trailing null byte' => [new LuhnRule(), '4111111111111111' . "\0"];

        yield 'iban: 14 characters, computed' => [new IbanRule(), self::iban('XX', str_repeat('7', 10))];
        yield 'iban: 35 characters, computed' => [new IbanRule(), self::iban('XX', str_repeat('A1', 15) . '1')];
        yield 'iban: wrong check' => [new IbanRule(), 'DE89370400440532013001'];
        yield 'iban: digit in country' => [new IbanRule(), 'D189370400440532013000'];
        yield 'iban: integer' => [new IbanRule(), 89370400440532013000];
        yield 'iban: trailing null byte' => [new IbanRule(), 'DE89370400440532013000' . "\0"];

        yield 'bic: 7 characters' => [new BicRule(), 'DEUTDEF'];
        yield 'bic: 9 characters' => [new BicRule(), 'DEUTDEFF5'];
        yield 'bic: digit in party prefix' => [new BicRule(), 'DEU1DEFF'];
        yield 'bic: digit in country' => [new BicRule(), 'DEUTD1FF'];
        yield 'bic: integer' => [new BicRule(), 12345678];

        yield 'cpf: wrong second digit' => [new CpfRule(), '529.982.247-26'];
        yield 'cpf: wrong first digit' => [new CpfRule(), '529.982.247-35'];
        yield 'cpf: repeated digit' => [new CpfRule(), '111.111.111-11'];
        yield 'cpf: zeros' => [new CpfRule(), '00000000000'];
        yield 'cpf: leading letter' => [new CpfRule(), 'a529.982.247-25'];
        yield 'cpf: trailing space' => [new CpfRule(), '529.982.247-25 '];
        yield 'cpf: ten digits' => [new CpfRule(), '5299822472'];
        yield 'cpf: integer' => [new CpfRule(), 52998224725];
        yield 'cpf: trailing newline' => [new CpfRule(), '529.982.247-25' . "\n"];
        yield 'cpf: trailing null byte' => [new CpfRule(), '529.982.247-25' . "\0"];

        yield 'cnpj: wrong second digit' => [new CnpjRule(), '11.222.333/0001-82'];
        yield 'cnpj: wrong first digit' => [new CnpjRule(), '11.222.333/0001-91'];
        yield 'cnpj: alphanumeric, wrong digit' => [new CnpjRule(), '12.ABC.345/01DE-36'];
        yield 'cnpj: lower-case letters' => [new CnpjRule(), '12.abc.345/01de-35'];
        yield 'cnpj: letter as check digit' => [new CnpjRule(), '11.222.333/0001-8A'];
        yield 'cnpj: zeros' => [new CnpjRule(), '00000000000000'];
        yield 'cnpj: trailing space' => [new CnpjRule(), '11.222.333/0001-81 '];
        yield 'cnpj: thirteen characters' => [new CnpjRule(), '1122233300018'];
        yield 'cnpj: integer' => [new CnpjRule(), 11222333000181];
        yield 'cnpj: trailing newline' => [new CnpjRule(), '11.222.333/0001-81' . "\n"];
        yield 'cnpj: trailing null byte' => [new CnpjRule(), '11.222.333/0001-81' . "\0"];

        yield 'cep: zeros, formatted' => [new CepRule(), '00000-000'];
        yield 'cep: zeros, bare' => [new CepRule(), '00000000'];
        yield 'cep: hyphen misplaced' => [new CepRule(), '6310-0000'];
        yield 'cep: nine digits' => [new CepRule(), '63100-0000'];
        yield 'cep: leading space' => [new CepRule(), ' 63100-000'];
        yield 'cep: integer' => [new CepRule(), 63100000];
        yield 'cep: trailing newline' => [new CepRule(), '63100-000' . "\n"];
        yield 'cep: trailing null byte' => [new CepRule(), '63100-000' . "\0"];

        yield 'pis: zeros' => [new PisRule(), '00000000000'];
        yield 'pis: wrong digit' => [new PisRule(), '12345678906'];
        yield 'pis: repeated digit' => [new PisRule(), '11111111111'];
        yield 'pis: ten digits' => [new PisRule(), '1234567890'];
        yield 'pis: integer' => [new PisRule(), 12345678900];
        yield 'pis: trailing newline' => [new PisRule(), '123.45678.90-0' . "\n"];
        yield 'pis: trailing null byte' => [new PisRule(), '123.45678.90-0' . "\0"];
    }

    #[Test]
    #[DataProvider('acceptedDocuments')]
    public function aValidDocumentIsAccepted(ValidationRule $rule, mixed $value): void
    {
        self::assertRule(true, $rule, $value);
    }

    #[Test]
    #[DataProvider('rejectedDocuments')]
    #[Group('fail-closed')]
    public function anInvalidDocumentIsRejected(ValidationRule $rule, mixed $value): void
    {
        self::assertRule(false, $rule, $value);
    }

    #[Test]
    public function violationsNameTheirCodes(): void
    {
        self::assertViolation('financial.luhn', new LuhnRule());
        self::assertViolation('financial.iban', new IbanRule());
        self::assertViolation('financial.bic', new BicRule());
        self::assertViolation('brazilian.cpf', new CpfRule());
        self::assertViolation('brazilian.cnpj', new CnpjRule());
        self::assertViolation('brazilian.cep', new CepRule());
        self::assertViolation('brazilian.pis', new PisRule());
    }

    /** An IBAN with correct ISO 7064 MOD 97-10 check digits, whatever its length. */
    private static function iban(string $country, string $bban): string
    {
        $digits = '';

        foreach (str_split($bban . $country . '00') as $character) {
            $digits .= ctype_alpha($character) ? (string) (ord($character) - 55) : $character;
        }

        $remainder = 0;

        foreach (str_split($digits) as $digit) {
            $remainder = ($remainder * 10 + (int) $digit) % 97;
        }

        return $country . str_pad((string) (98 - $remainder), 2, '0', STR_PAD_LEFT) . $bban;
    }

    /** A CNPJ with correct check digits for a twelve-character base. */
    private static function cnpj(string $base): string
    {
        foreach ([12, 13] as $length) {
            $sum = 0;

            foreach (str_split($base) as $index => $character) {
                $sum += (ord($character) - 48) * [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2][$index + 13 - $length];
            }

            $base .= (string) ($sum % 11 < 2 ? 0 : 11 - $sum % 11);
        }

        return $base;
    }

    /** The first PIS from 10000000000 up whose weighted sum leaves the remainder given. */
    private static function pisWithRemainder(int $remainder): string
    {
        for ($base = 1000000000; ; ++$base) {
            $digits = (string) $base;
            $sum = 0;

            foreach ([3, 2, 9, 8, 7, 6, 5, 4, 3, 2] as $index => $weight) {
                $sum += (int) $digits[$index] * $weight;
            }

            if ($sum % 11 === $remainder) {
                return $digits . ($remainder < 2 ? '0' : (string) (11 - $remainder));
            }
        }
    }

    /** The first numeric CNPJ from 100000000000 up whose first check digit comes from remainder 2. */
    private static function cnpjWithRemainderTwo(): string
    {
        for ($base = 100000000000; ; ++$base) {
            $sum = 0;

            foreach (str_split((string) $base) as $index => $digit) {
                $sum += (int) $digit * [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2][$index];
            }

            if ($sum % 11 === 2) {
                return self::cnpj((string) $base);
            }
        }
    }
}
