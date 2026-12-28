<?php

declare(strict_types=1);

namespace KaririCode\Validator\Tests\Unit\Core\Result;

use KaririCode\Contract\Result\ValidationError as ValidationErrorContract;
use KaririCode\Contract\Result\ValidationResult as ValidationResultContract;
use KaririCode\Validator\Core\Result\ValidationError;
use KaririCode\Validator\Core\Result\ValidationResult;
use KaririCode\Validator\Core\Result\Violation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Unit: ValidationResultTest ───────────────────────────────────────
// The result and its parts: queries, combination, immutability.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(ValidationResult::class)]
#[CoversClass(ValidationError::class)]
#[CoversClass(Violation::class)]
final class ValidationResultTest extends TestCase
{
    #[Test]
    public function anEmptyResultIsValid(): void
    {
        $result = new ValidationResult();

        self::assertTrue($result->isValid());
        self::assertSame(0, $result->errorCount());
        self::assertSame([], $result->errors);
        self::assertSame([], $result->failedFields());
        self::assertSame([], $result->messages());
        self::assertNull($result->firstErrorFor('email'));
    }

    #[Test]
    public function theResultAndItsErrorsAreTheContractTypes(): void
    {
        $error = new ValidationError('email', 'string.email', 'Bad email.');
        $result = new ValidationResult($error);

        self::assertContains(ValidationResultContract::class, class_implements(ValidationResult::class));
        self::assertContains(ValidationErrorContract::class, class_implements(ValidationError::class));
        self::assertFalse($result->isValid);
        self::assertFalse($result->isValid());
        self::assertTrue((new ValidationResult())->isValid);
        self::assertFalse((new ValidationResult())->with($error)->isValid);
        self::assertFalse((new ValidationResult())->merge($result)->isValid);
        self::assertSame('string.email', $error->code);
        self::assertSame($error->errorCode, $error->code);
    }

    #[Test]
    public function aConsumerTypedAgainstTheContractReadsEveryError(): void
    {
        $messages = static function (ValidationResultContract $result): array {
            $byField = [];

            foreach ($result->errors as $error) {
                $byField[$error->field][] = $error->code . ': ' . $error->message;
            }

            return $byField;
        };

        $result = new ValidationResult(
            new ValidationError('email', 'required', 'The email is required.'),
            new ValidationError('email', 'string.email', 'The email must be a valid email address.'),
        );

        self::assertSame(['email' => ['required: The email is required.', 'string.email: The email must be a valid email address.']], $messages($result));
    }

    #[Test]
    public function messageMapPreservesPhpArrayKeysAndFailedFieldsPreserveStrings(): void
    {
        $first = new ValidationError('3', 'first', 'First.');
        $second = new ValidationError('03', 'second', 'Second.');
        $again = new ValidationError('3', 'again', 'Again.');
        $negative = new ValidationError('-2', 'negative', 'Negative.');
        $result = new ValidationResult($first, $second, $again, $negative);

        self::assertSame(['3', '03', '-2'], $result->failedFields());
        self::assertSame([3 => ['First.', 'Again.'], '03' => ['Second.'], -2 => ['Negative.']], $result->messages());
        self::assertSame([$first, $again], $result->errorsFor('3'));
    }

    #[Test]
    public function errorsAreQueriedByField(): void
    {
        $email = new ValidationError('email', 'string.email', 'Bad email.', ['field' => 'email']);
        $short = new ValidationError('password', 'string.length_min', 'Too short.');
        $weak = new ValidationError('password', 'custom.weak', 'Too weak.');
        $result = new ValidationResult($email, $short, $weak);

        self::assertFalse($result->isValid());
        self::assertSame(3, $result->errorCount());
        self::assertSame([$short, $weak], $result->errorsFor('password'));
        self::assertSame([$email], $result->errorsFor('email'));
        self::assertSame($short, $result->firstErrorFor('password'));
        self::assertSame(['email', 'password'], $result->failedFields());
        self::assertSame(['email' => ['Bad email.'], 'password' => ['Too short.', 'Too weak.']], $result->messages());
        self::assertSame(['field' => 'email'], $email->parameters);
        self::assertSame([], $short->parameters);
    }

    #[Test]
    public function resultsCombineIntoNewResults(): void
    {
        $first = new ValidationResult(new ValidationError('a', 'x', 'A.'));
        $second = new ValidationResult(new ValidationError('b', 'y', 'B.'));
        $extra = new ValidationError('c', 'z', 'C.');

        self::assertSame(['a', 'b'], $first->merge($second)->failedFields());
        self::assertSame(['a', 'c'], $first->with($extra)->failedFields());
        self::assertSame(['a'], $first->failedFields());
        self::assertSame([0, 1], array_keys((new ValidationResult(...['k1' => $extra, 'k2' => $extra]))->errors));
    }

    #[Test]
    public function aViolationCarriesItsCodeMessageAndPlaceholders(): void
    {
        $violation = new Violation(code: 'numeric.decimal', message: 'At most {places}.', parameters: ['places' => 2]);

        self::assertSame(['numeric.decimal', 'At most {places}.', ['places' => 2]], [$violation->code, $violation->message, $violation->parameters]);
        self::assertSame([], (new Violation('c', 'm'))->parameters);
    }
}
