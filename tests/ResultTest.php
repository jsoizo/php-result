<?php

declare(strict_types=1);

use Jsoizo\Result\Failure;
use Jsoizo\Result\Result;
use Jsoizo\Result\ResultException;
use Jsoizo\Result\Success;
use PHPUnit\Framework\Assert;

/**
 * @param list<Result<mixed, mixed>> $results
 * @param callable(mixed ...): mixed $transform
 * @return Result<mixed, mixed>
 */
function accumulateN(array $results, callable $transform): Result
{
    /** @var Result<mixed, mixed> */
    return Result::{'accumulate' . count($results)}(...[...$results, $transform]);
}

describe('Result::catch', function (): void {
    it('calls the callback once and wraps what it returns in a Success', function (): void {
        $calls = 0;
        $result = Result::catch(function () use (&$calls): int {
            $calls++;

            return 42;
        });

        expect($result)->toBeInstanceOf(Success::class);
        expect($result->getOrElse(0))->toBe(42);
        expect($calls)->toBe(1);
    });

    it('catches an exception and returns it in a Failure', function (): void {
        $exception = new RuntimeException('oops');
        $result = Result::catch(fn () => throw $exception);

        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->getErrorOrNull())->toBe($exception);
    });

    it('catches an Error by default', function (): void {
        $error = new Error('fatal');
        $result = Result::catch(fn () => throw $error);

        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->getErrorOrNull())->toBe($error);
    });

    it('catches matching exception class and returns Failure', function (): void {
        $exception = new RuntimeException('oops');
        $result = Result::catch(fn () => throw $exception, RuntimeException::class);

        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->getError())->toBe($exception);
    });

    it('catches subclass of the given exception class', function (): void {
        $exception = new InvalidArgumentException('bad input');
        $result = Result::catch(fn () => throw $exception, LogicException::class);

        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->getError())->toBe($exception);
    });

    it('rethrows the original exception when it does not match the given class', function (): void {
        $exception = new TypeError('bug');

        try {
            Result::catch(fn () => throw $exception, RuntimeException::class);
        } catch (TypeError $caught) {
            expect($caught)->toBe($exception);

            return;
        }

        Assert::fail('Expected TypeError to be rethrown');
    });
});

describe('Result::fromNullable', function (): void {
    it('returns Success without invoking onNull for a non-null value', function (): void {
        $calls = 0;
        $result = Result::fromNullable('value', function () use (&$calls): string {
            $calls++;

            return 'missing';
        });

        expect($calls)->toBe(0);
        expect($result)->toBeInstanceOf(Success::class);
        expect($result->getOrNull())->toBe('value');
    });

    it('returns Failure with the error that onNull produces once for null', function (): void {
        $calls = 0;
        $result = Result::fromNullable(null, function () use (&$calls): string {
            $calls++;

            return 'missing';
        });

        expect($calls)->toBe(1);
        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->getErrorOrNull())->toBe('missing');
    });

    it('treats falsy non-null values as Success', function (mixed $value): void {
        $result = Result::fromNullable($value, fn () => 'missing');

        expect($result)->toBeInstanceOf(Success::class);
        expect($result->getOrElse('fallback'))->toBe($value);
    })->with([
        'empty string' => [''],
        'zero int' => [0],
        'zero float' => [0.0],
        'false' => [false],
        'empty array' => [[]],
    ]);
});

describe('Result::fold', function (): void {
    it('applies only onSuccess for Success', function (): void {
        $calls = [];
        $value = Result::success(42)->fold(
            function ($error) use (&$calls): string {
                $calls[] = 'onFailure';

                return 'unreachable';
            },
            function ($value) use (&$calls): string {
                $calls[] = 'onSuccess';

                return "Value: {$value}";
            }
        );

        expect($value)->toBe('Value: 42');
        expect($calls)->toBe(['onSuccess']);
    });

    it('applies only onFailure for Failure', function (): void {
        $calls = [];
        $value = Result::failure('oops')->fold(
            function ($error) use (&$calls): string {
                $calls[] = 'onFailure';

                return "Error: {$error}";
            },
            function ($value) use (&$calls): string {
                $calls[] = 'onSuccess';

                return 'unreachable';
            }
        );

        expect($value)->toBe('Error: oops');
        expect($calls)->toBe(['onFailure']);
    });

    it('binds onFailure and onSuccess by name in either order', function (): void {
        $success = Result::success(10);
        $failure = Result::failure('err');

        $successValue = $success->fold(
            onFailure: fn ($e) => 0,
            onSuccess: fn ($v) => $v * 2
        );
        $failureValue = $failure->fold(
            onSuccess: fn ($v) => $v * 2,
            onFailure: fn ($e) => -1
        );

        expect($successValue)->toBe(20);
        expect($failureValue)->toBe(-1);
    });
});

describe('Result::binding', function (): void {
    it('chains successful Results', function (): void {
        $result = Result::binding(function () {
            /** @var int $x */
            $x = yield Result::success(10);
            /** @var int $y */
            $y = yield Result::success(20);
            /** @var int $z */
            $z = yield Result::success(12);

            return $x + $y + $z;
        });

        expect($result)->toBeInstanceOf(Success::class);
        expect($result->getOrElse(0))->toBe(42);
    });

    it('short-circuits on first Failure', function (): void {
        $secondCalled = false;
        $result = Result::binding(function () use (&$secondCalled) {
            /** @var int $x */
            $x = yield Result::success(10);
            /** @var int $y */
            $y = yield Result::failure('error');
            $secondCalled = true;
            /** @var int $z */
            $z = yield Result::success(12);

            return $x + $y + $z;
        });

        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->getErrorOrElse(''))->toBe('error');
        expect($secondCalled)->toBeFalse();
    });

    it('returns Failure when first Result fails', function (): void {
        $result = Result::binding(function () {
            /** @var int $x */
            $x = yield Result::failure('first error');
            /** @var int $y */
            $y = yield Result::success(20);

            return $x + $y;
        });

        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->getErrorOrElse(''))->toBe('first error');
    });

    it('returns Success with the return value when the generator yields nothing', function (): void {
        /** @var list<Result<int, string>> $steps */
        $steps = [];
        $result = Result::binding(function () use ($steps) {
            yield from $steps;

            return 42;
        });

        expect($result)->toBeInstanceOf(Success::class);
        expect($result->getOrElse(0))->toBe(42);
    });

    it('throws when generator yields null', function (): void {
        // @phpstan-ignore-next-line argument.type (Testing invalid generator yield)
        expect(fn () => Result::binding(function () {
            $x = yield Result::success(1);
            yield;

            return $x;
        }))->toThrow(
            ResultException::class,
            'binding() generator must yield Result instances, got: null'
        );
    });

    it('throws when generator yields non-Result value', function (): void {
        // @phpstan-ignore-next-line argument.type (Testing invalid generator yield)
        expect(fn () => Result::binding(function () {
            $x = yield Result::success(1);
            yield 42;

            return $x;
        }))->toThrow(
            ResultException::class,
            'binding() generator must yield Result instances, got: int'
        );
    });

    it('throws when callable does not return a Generator', function (): void {
        // @phpstan-ignore-next-line argument.type (Testing invalid callable return)
        expect(fn () => Result::binding(fn () => 42))->toThrow(
            ResultException::class,
            'binding() callable must return a Generator, got: int'
        );
    });

    it('propagates exceptions thrown inside the generator', function (): void {
        expect(fn () => Result::binding(function () {
            $x = yield Result::success(1);

            throw new RuntimeException('boom');
        }))->toThrow(RuntimeException::class, 'boom');
    });
});

describe('Result::accumulate', function (): void {
    it('returns Success with empty list for empty input', function (): void {
        /** @var list<Result<int, string>> $results */
        $results = [];
        $result = Result::accumulate($results);

        expect($result)->toBeInstanceOf(Success::class);
        expect($result->getOrElse(['fallback']))->toBe([]);
    });

    it('returns Success with values when all Results are Success', function (): void {
        $result = Result::accumulate([
            Result::success(1),
            Result::success(2),
            Result::success(3),
        ]);

        expect($result)->toBeInstanceOf(Success::class);
        expect($result->getOrElse([]))->toBe([1, 2, 3]);
    });

    it('returns a list of errors even when a single Result fails', function (): void {
        $result = Result::accumulate([
            Result::success(1),
            Result::failure('error'),
            Result::success(3),
        ]);

        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->getErrorOrElse([]))->toBe(['error']);
    });

    it('collects all errors in input order', function (): void {
        $result = Result::accumulate([
            Result::failure('first'),
            Result::success(2),
            Result::failure('second'),
        ]);

        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->getErrorOrElse([]))->toBe(['first', 'second']);
    });

    it('throws when an element is not a Result instance', function (): void {
        // @phpstan-ignore-next-line argument.type (Testing invalid list element)
        expect(fn () => Result::accumulate([Result::success(1), 'oops']))->toThrow(
            ResultException::class,
            'accumulate() expects Result instances, got: string'
        );
    });
});

describe('Result::sequence', function (): void {
    it('returns Success with empty list for empty input', function (): void {
        /** @var list<Result<int, string>> $results */
        $results = [];
        $result = Result::sequence($results);

        expect($result)->toBeInstanceOf(Success::class);
        expect($result->getOrElse(['fallback']))->toBe([]);
    });

    it('returns Success with values in input order when all Results are Success', function (): void {
        $result = Result::sequence([
            Result::success(1),
            Result::success(2),
            Result::success(3),
        ]);

        expect($result)->toBeInstanceOf(Success::class);
        expect($result->getOrElse([]))->toBe([1, 2, 3]);
    });

    it('returns the first error unwrapped when Results fail', function (): void {
        $result = Result::sequence([
            Result::success(1),
            Result::failure('first'),
            Result::success(3),
            Result::failure('second'),
        ]);

        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->getErrorOrElse('fallback'))->toBe('first');
    });

    it('throws when an element is not a Result instance', function (): void {
        // @phpstan-ignore-next-line argument.type (Testing invalid list element)
        expect(fn () => Result::sequence([Result::success(1), 'oops']))->toThrow(
            ResultException::class,
            'sequence() expects Result instances, got: string'
        );
    });

    it('throws when an element after the first Failure is not a Result instance', function (): void {
        // @phpstan-ignore-next-line argument.type (Testing invalid list element)
        expect(fn () => Result::sequence([Result::failure('boom'), 'oops']))->toThrow(
            ResultException::class,
            'sequence() expects Result instances, got: string'
        );
    });
});

describe('Result::accumulate2 to accumulate9', function (): void {
    it('calls transform once with the values in argument order when all are Success', function (int $arity): void {
        $values = range(1, $arity);
        $calls = [];
        $result = accumulateN(array_map(Result::success(...), $values), function (mixed ...$args) use (&$calls): array {
            $calls[] = $args;

            return $args;
        });

        expect($result)->toBeInstanceOf(Success::class);
        expect($result->getOrNull())->toBe($values);
        expect($calls)->toBe([$values]);
    })->with(range(2, 9));

    it('collects every error in argument order when all fail', function (int $arity): void {
        $errors = array_map(static fn (int $i): string => "e{$i}", range(1, $arity));
        $result = accumulateN(array_map(Result::failure(...), $errors), fn (mixed ...$args): array => $args);

        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->getErrorOrNull())->toBe($errors);
    })->with(range(2, 9));

    it('collects only the errors of the failed Results without calling transform', function (int $arity): void {
        $results = [];
        $expected = [];
        foreach (range(1, $arity) as $i) {
            if ($i % 2 === 0) {
                $results[] = Result::failure("e{$i}");
                $expected[] = "e{$i}";
            } else {
                $results[] = Result::success($i);
            }
        }

        $called = false;
        $result = accumulateN($results, function (mixed ...$args) use (&$called): array {
            $called = true;

            return $args;
        });

        expect($called)->toBeFalse();
        expect($result->getErrorOrNull())->toBe($expected);
    })->with(range(2, 9));
});
