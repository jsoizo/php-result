<?php

declare(strict_types=1);

namespace Jsoizo\Result;

/**
 * The outcome of an operation that can fail.
 *
 * A Result is a Success that holds a value or a Failure that holds an error.
 * Return a Result instead of throwing when callers are expected to handle the
 * failure.
 *
 * Example:
 * ```php
 * $parsePort = fn (string $input): Result => is_numeric($input)
 *     ? Result::success((int) $input)
 *     : Result::failure("not a number: $input");
 *
 * $next = $parsePort('8080')->map(fn (int $port) => $port + 1); // => Result::success(8081)
 * $failed = $parsePort('http')->map(fn (int $port) => $port + 1); // => Result::failure('not a number: http')
 * $port = $failed->getOrElse(80); // => 80
 * ```
 *
 * @template-covariant T The type of the success value
 * @template-covariant E The type of the error value
 *
 * @phpstan-sealed Success<T, E>|Failure<T, E>
 *
 * @see Success
 * @see Failure
 */
abstract readonly class Result
{
    /**
     * Creates a Success that holds the given value.
     *
     * @template TValue
     * @param TValue $value
     * @return Success<TValue, never>
     */
    #[\NoDiscard]
    public static function success(mixed $value): Success
    {
        /** @var Success<TValue, never> */
        return new Success($value);
    }

    /**
     * Creates a Failure that holds the given error.
     *
     * @template TError
     * @param TError $error
     * @return Failure<never, TError>
     */
    #[\NoDiscard]
    public static function failure(mixed $error): Failure
    {
        /** @var Failure<never, TError> */
        return new Failure($error);
    }

    /**
     * Calls $fn and returns what $fn returns in a Success, or the Throwable that $fn throws in a Failure.
     *
     * By default every Throwable is captured, including Error. With $exceptionClass,
     * only instances of that class or interface are captured.
     *
     * Example:
     * ```php
     * $decode = fn (string $json): Result => Result::catch(
     *     fn () => json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR),
     *     \JsonException::class,
     * );
     *
     * $data = $decode('{"id": 1}'); // => Result::success(['id' => 1])
     * $caught = $decode('{')->getErrorOrNull() instanceof \JsonException; // => true
     * ```
     *
     * @template TValue
     * @template TException of \Throwable = \Throwable
     * @param callable(): TValue $fn
     * @param class-string<TException> $exceptionClass
     * @return Result<TValue, TException>
     * @throws \Throwable If the thrown exception is not an instance of $exceptionClass
     */
    public static function catch(callable $fn, string $exceptionClass = \Throwable::class): Result
    {
        try {
            return self::success($fn());
        } catch (\Throwable $e) {
            if (!$e instanceof $exceptionClass) {
                throw $e;
            }

            return self::failure($e);
        }
    }

    /**
     * Returns $value in a Success, or the error that $onNull returns in a Failure if $value is null.
     *
     * Only null counts as absent. Falsy values such as '', 0, false, and [] become a
     * Success.
     *
     * Example:
     * ```php
     * $ages = ['bob' => 0];
     * $find = fn (string $name): ?int => $ages[$name] ?? null;
     * $notFound = fn () => 'no such user';
     *
     * $bob = Result::fromNullable($find('bob'), $notFound); // => Result::success(0)
     * $carol = Result::fromNullable($find('carol'), $notFound); // => Result::failure('no such user')
     * ```
     *
     * @template TValue
     * @template TError
     * @param TValue|null $value
     * @param callable(): TError $onNull
     * @return Result<TValue, TError>
     */
    #[\NoDiscard]
    public static function fromNullable(mixed $value, callable $onNull): Result
    {
        if ($value === null) {
            return self::failure($onNull());
        }

        return self::success($value);
    }

    /**
     * Runs the generator that $fn returns until it returns or yields a Failure.
     *
     * Inside the generator, a yield of a Success evaluates to its value. The first
     * yield of a Failure stops the generator, and binding() returns that Failure.
     * If no Failure is yielded, binding() returns what the generator returns in a
     * Success. Use it to write a chain of flatMap() calls as sequential code.
     *
     * Example:
     * ```php
     * $half = fn (int $n): Result => $n % 2 === 0 ? Result::success(intdiv($n, 2)) : Result::failure("$n is odd");
     * $quarter = fn (int $n): Result => Result::binding(function () use ($half, $n) {
     *     $a = yield $half($n);
     *     assert(is_int($a)); // PHPStan types a yielded value as mixed
     *     $b = yield $half($a); // stops here if $a is odd
     *
     *     return $b;
     * });
     *
     * $ok = $quarter(12); // => Result::success(3)
     * $stopped = $quarter(6); // => Result::failure('3 is odd')
     * ```
     *
     * @template TValue
     * @template TError
     * @param callable(): \Generator<int, Result<mixed, TError>, mixed, TValue> $fn
     * @return Result<TValue, TError>
     * @throws ResultException If $fn does not return a Generator, or the generator yields a non-Result value
     */
    #[\NoDiscard]
    public static function binding(callable $fn): Result
    {
        $generator = $fn();

        // @phpstan-ignore instanceof.alwaysTrue (guards callables that violate the PHPDoc return type at runtime)
        if (!$generator instanceof \Generator) {
            throw new ResultException(
                'binding() callable must return a Generator, got: ' . get_debug_type($generator)
            );
        }

        while ($generator->valid()) {
            $result = $generator->current();

            if ($result instanceof Failure) {
                return $result;
            }

            if ($result instanceof Success) {
                $generator->send($result->get());
            } else {
                throw new ResultException(
                    'binding() generator must yield Result instances, got: '
                    . get_debug_type($result)
                );
            }
        }

        return self::success($generator->getReturn());
    }

    /**
     * Converts a list of Results into one Result, collecting every error.
     *
     * Returns a Success with the values in input order if every Result is a Success.
     * Otherwise returns a Failure with all the errors in input order. An empty list
     * gives a Success with an empty list.
     *
     * Example:
     * ```php
     * $valid = Result::accumulate([Result::success(1), Result::success(2)]); // => Result::success([1, 2])
     * $invalid = Result::accumulate([Result::success(1), Result::failure('a'), Result::failure('b')]);
     * // => Result::failure(['a', 'b'])
     * ```
     *
     * @template T1
     * @template E1
     * @param list<Result<T1, E1>> $results
     * @return Result<list<T1>, non-empty-list<E1>>
     * @throws ResultException If any element of $results is not a Result instance
     */
    #[\NoDiscard]
    public static function accumulate(array $results): Result
    {
        $values = [];
        $errors = [];

        foreach ($results as $result) {
            // @phpstan-ignore instanceof.alwaysTrue (guards list elements that violate the PHPDoc param type at runtime)
            if (!$result instanceof Result) {
                throw new ResultException(
                    'accumulate() expects Result instances, got: ' . get_debug_type($result)
                );
            }

            if ($result->isFailure()) {
                $errors[] = $result->getError();

                continue;
            }

            $values[] = $result->get();
        }

        if ($errors !== []) {
            return self::failure($errors);
        }

        return self::success($values);
    }

    /**
     * Converts a list of Results into one Result, returning the first error.
     *
     * Returns a Success with the values in input order if every Result is a Success.
     * Otherwise returns a Failure with the error of the first Failure in input order.
     * An empty list gives a Success with an empty list. Use accumulate() to get
     * every error instead.
     *
     * Example:
     * ```php
     * $valid = Result::sequence([Result::success(1), Result::success(2)]); // => Result::success([1, 2])
     * $invalid = Result::sequence([Result::success(1), Result::failure('a'), Result::failure('b')]);
     * // => Result::failure('a')
     * ```
     *
     * @template T1
     * @template E1
     * @param list<Result<T1, E1>> $results
     * @return Result<list<T1>, E1>
     * @throws ResultException If any element of $results is not a Result instance, including one after the first Failure
     */
    #[\NoDiscard]
    public static function sequence(array $results): Result
    {
        foreach ($results as $result) {
            // @phpstan-ignore instanceof.alwaysTrue (guards list elements that violate the PHPDoc param type at runtime)
            if (!$result instanceof Result) {
                throw new ResultException(
                    'sequence() expects Result instances, got: ' . get_debug_type($result)
                );
            }
        }

        $values = [];

        foreach ($results as $result) {
            if ($result->isFailure()) {
                return self::failure($result->getError());
            }

            $values[] = $result->get();
        }

        return self::success($values);
    }

    /**
     * Combines two Results with $transform, collecting every error.
     *
     * If both are Success, calls $transform with their values in argument order and
     * returns what $transform returns in a Success. Otherwise returns a Failure with
     * the errors in argument order, and $transform is not called.
     *
     * Example:
     * ```php
     * $describe = fn (string $name, int $age) => "$name ($age)";
     *
     * $label = Result::accumulate2(Result::success('Alice'), Result::success(30), $describe);
     * // => Result::success('Alice (30)')
     * $errors = Result::accumulate2(Result::failure('no name'), Result::failure('no age'), $describe);
     * // => Result::failure(['no name', 'no age'])
     * ```
     *
     * @template T1
     * @template T2
     * @template E1
     * @template U
     * @param Result<T1, E1> $r1
     * @param Result<T2, E1> $r2
     * @param callable(T1, T2): U $transform
     * @return Result<U, non-empty-list<E1>>
     */
    #[\NoDiscard]
    public static function accumulate2(Result $r1, Result $r2, callable $transform): Result
    {
        $errors = self::collectErrors($r1, $r2);

        if ($errors !== []) {
            return self::failure($errors);
        }

        return self::success($transform($r1->get(), $r2->get()));
    }

    /**
     * Combines three Results with $transform, collecting every error.
     *
     * Works like accumulate2().
     *
     * @template T1
     * @template T2
     * @template T3
     * @template E1
     * @template U
     * @param Result<T1, E1> $r1
     * @param Result<T2, E1> $r2
     * @param Result<T3, E1> $r3
     * @param callable(T1, T2, T3): U $transform
     * @return Result<U, non-empty-list<E1>>
     */
    #[\NoDiscard]
    public static function accumulate3(Result $r1, Result $r2, Result $r3, callable $transform): Result
    {
        $errors = self::collectErrors($r1, $r2, $r3);

        if ($errors !== []) {
            return self::failure($errors);
        }

        return self::success($transform($r1->get(), $r2->get(), $r3->get()));
    }

    /**
     * Combines four Results with $transform, collecting every error.
     *
     * Works like accumulate2().
     *
     * @template T1
     * @template T2
     * @template T3
     * @template T4
     * @template E1
     * @template U
     * @param Result<T1, E1> $r1
     * @param Result<T2, E1> $r2
     * @param Result<T3, E1> $r3
     * @param Result<T4, E1> $r4
     * @param callable(T1, T2, T3, T4): U $transform
     * @return Result<U, non-empty-list<E1>>
     */
    #[\NoDiscard]
    public static function accumulate4(Result $r1, Result $r2, Result $r3, Result $r4, callable $transform): Result
    {
        $errors = self::collectErrors($r1, $r2, $r3, $r4);

        if ($errors !== []) {
            return self::failure($errors);
        }

        return self::success($transform($r1->get(), $r2->get(), $r3->get(), $r4->get()));
    }

    /**
     * Combines five Results with $transform, collecting every error.
     *
     * Works like accumulate2().
     *
     * @template T1
     * @template T2
     * @template T3
     * @template T4
     * @template T5
     * @template E1
     * @template U
     * @param Result<T1, E1> $r1
     * @param Result<T2, E1> $r2
     * @param Result<T3, E1> $r3
     * @param Result<T4, E1> $r4
     * @param Result<T5, E1> $r5
     * @param callable(T1, T2, T3, T4, T5): U $transform
     * @return Result<U, non-empty-list<E1>>
     */
    #[\NoDiscard]
    public static function accumulate5(Result $r1, Result $r2, Result $r3, Result $r4, Result $r5, callable $transform): Result
    {
        $errors = self::collectErrors($r1, $r2, $r3, $r4, $r5);

        if ($errors !== []) {
            return self::failure($errors);
        }

        return self::success($transform($r1->get(), $r2->get(), $r3->get(), $r4->get(), $r5->get()));
    }

    /**
     * Combines six Results with $transform, collecting every error.
     *
     * Works like accumulate2().
     *
     * @template T1
     * @template T2
     * @template T3
     * @template T4
     * @template T5
     * @template T6
     * @template E1
     * @template U
     * @param Result<T1, E1> $r1
     * @param Result<T2, E1> $r2
     * @param Result<T3, E1> $r3
     * @param Result<T4, E1> $r4
     * @param Result<T5, E1> $r5
     * @param Result<T6, E1> $r6
     * @param callable(T1, T2, T3, T4, T5, T6): U $transform
     * @return Result<U, non-empty-list<E1>>
     */
    #[\NoDiscard]
    public static function accumulate6(Result $r1, Result $r2, Result $r3, Result $r4, Result $r5, Result $r6, callable $transform): Result
    {
        $errors = self::collectErrors($r1, $r2, $r3, $r4, $r5, $r6);

        if ($errors !== []) {
            return self::failure($errors);
        }

        return self::success($transform($r1->get(), $r2->get(), $r3->get(), $r4->get(), $r5->get(), $r6->get()));
    }

    /**
     * Combines seven Results with $transform, collecting every error.
     *
     * Works like accumulate2().
     *
     * @template T1
     * @template T2
     * @template T3
     * @template T4
     * @template T5
     * @template T6
     * @template T7
     * @template E1
     * @template U
     * @param Result<T1, E1> $r1
     * @param Result<T2, E1> $r2
     * @param Result<T3, E1> $r3
     * @param Result<T4, E1> $r4
     * @param Result<T5, E1> $r5
     * @param Result<T6, E1> $r6
     * @param Result<T7, E1> $r7
     * @param callable(T1, T2, T3, T4, T5, T6, T7): U $transform
     * @return Result<U, non-empty-list<E1>>
     */
    #[\NoDiscard]
    public static function accumulate7(Result $r1, Result $r2, Result $r3, Result $r4, Result $r5, Result $r6, Result $r7, callable $transform): Result
    {
        $errors = self::collectErrors($r1, $r2, $r3, $r4, $r5, $r6, $r7);

        if ($errors !== []) {
            return self::failure($errors);
        }

        return self::success($transform($r1->get(), $r2->get(), $r3->get(), $r4->get(), $r5->get(), $r6->get(), $r7->get()));
    }

    /**
     * Combines eight Results with $transform, collecting every error.
     *
     * Works like accumulate2().
     *
     * @template T1
     * @template T2
     * @template T3
     * @template T4
     * @template T5
     * @template T6
     * @template T7
     * @template T8
     * @template E1
     * @template U
     * @param Result<T1, E1> $r1
     * @param Result<T2, E1> $r2
     * @param Result<T3, E1> $r3
     * @param Result<T4, E1> $r4
     * @param Result<T5, E1> $r5
     * @param Result<T6, E1> $r6
     * @param Result<T7, E1> $r7
     * @param Result<T8, E1> $r8
     * @param callable(T1, T2, T3, T4, T5, T6, T7, T8): U $transform
     * @return Result<U, non-empty-list<E1>>
     */
    #[\NoDiscard]
    public static function accumulate8(Result $r1, Result $r2, Result $r3, Result $r4, Result $r5, Result $r6, Result $r7, Result $r8, callable $transform): Result
    {
        $errors = self::collectErrors($r1, $r2, $r3, $r4, $r5, $r6, $r7, $r8);

        if ($errors !== []) {
            return self::failure($errors);
        }

        return self::success($transform($r1->get(), $r2->get(), $r3->get(), $r4->get(), $r5->get(), $r6->get(), $r7->get(), $r8->get()));
    }

    /**
     * Combines nine Results with $transform, collecting every error.
     *
     * Works like accumulate2().
     *
     * @template T1
     * @template T2
     * @template T3
     * @template T4
     * @template T5
     * @template T6
     * @template T7
     * @template T8
     * @template T9
     * @template E1
     * @template U
     * @param Result<T1, E1> $r1
     * @param Result<T2, E1> $r2
     * @param Result<T3, E1> $r3
     * @param Result<T4, E1> $r4
     * @param Result<T5, E1> $r5
     * @param Result<T6, E1> $r6
     * @param Result<T7, E1> $r7
     * @param Result<T8, E1> $r8
     * @param Result<T9, E1> $r9
     * @param callable(T1, T2, T3, T4, T5, T6, T7, T8, T9): U $transform
     * @return Result<U, non-empty-list<E1>>
     */
    #[\NoDiscard]
    public static function accumulate9(Result $r1, Result $r2, Result $r3, Result $r4, Result $r5, Result $r6, Result $r7, Result $r8, Result $r9, callable $transform): Result
    {
        $errors = self::collectErrors($r1, $r2, $r3, $r4, $r5, $r6, $r7, $r8, $r9);

        if ($errors !== []) {
            return self::failure($errors);
        }

        return self::success($transform($r1->get(), $r2->get(), $r3->get(), $r4->get(), $r5->get(), $r6->get(), $r7->get(), $r8->get(), $r9->get()));
    }

    /**
     * @template E1
     * @param Result<mixed, E1> ...$results
     * @return list<E1>
     */
    private static function collectErrors(Result ...$results): array
    {
        $errors = [];

        foreach ($results as $result) {
            if ($result instanceof Failure) {
                $errors[] = $result->getError();
            }
        }

        return $errors;
    }

    /**
     * Returns true if this is a Success.
     *
     * @phpstan-assert-if-true Success<T, E> $this
     * @phpstan-assert-if-false Failure<T, E> $this
     * @return bool
     */
    #[\NoDiscard]
    abstract public function isSuccess(): bool;

    /**
     * Returns true if this is a Failure.
     *
     * @phpstan-assert-if-true Failure<T, E> $this
     * @phpstan-assert-if-false Success<T, E> $this
     * @return bool
     */
    #[\NoDiscard]
    abstract public function isFailure(): bool;

    /**
     * Returns the success value, or $default if this is a Failure.
     *
     * $default is evaluated before the call. Use getOr() to compute the fallback
     * only for a Failure.
     *
     * @template D
     * @param D $default
     * @return T|D
     */
    #[\NoDiscard]
    abstract public function getOrElse(mixed $default): mixed;

    /**
     * Returns the success value, or what $fn returns for the error if this is a Failure.
     *
     * @template T1
     * @param callable(E): T1 $fn
     * @return T|T1
     */
    abstract public function getOr(callable $fn): mixed;

    /**
     * Returns the success value, or throws if this is a Failure.
     *
     * A Failure throws its error if the error is a Throwable, or a ResultException
     * otherwise.
     *
     * @return T
     * @throws \Throwable If this is a Failure
     */
    abstract public function get(): mixed;

    /**
     * Calls $fn with the success value and returns what $fn returns in a Success.
     *
     * A Failure is returned unchanged, and $fn is not called.
     *
     * @template U
     * @param callable(T): U $fn
     * @return Result<U, E>
     */
    #[\NoDiscard]
    abstract public function map(callable $fn): Result;

    /**
     * Calls $fn with the error and returns what $fn returns in a Failure.
     *
     * A Success is returned unchanged, and $fn is not called.
     *
     * @template E1
     * @param callable(E): E1 $fn
     * @return Result<T, E1>
     */
    #[\NoDiscard]
    abstract public function mapError(callable $fn): Result;

    /**
     * Calls $fn with the success value and returns the Result that $fn returns.
     *
     * A Failure is returned unchanged, and $fn is not called. Use it to chain
     * operations that can each fail.
     *
     * Example:
     * ```php
     * $parse = fn (string $s): Result => is_numeric($s)
     *     ? Result::success((int) $s)
     *     : Result::failure("not a number: $s");
     * $even = fn (int $n): Result => $n % 2 === 0 ? Result::success($n) : Result::failure("$n is odd");
     *
     * $ok = $parse('4')->flatMap($even); // => Result::success(4)
     * $odd = $parse('5')->flatMap($even); // => Result::failure('5 is odd')
     * $invalid = $parse('five')->flatMap($even); // => Result::failure('not a number: five')
     * ```
     *
     * @template T1
     * @template E1
     * @param callable(T): Result<T1, E1> $fn
     * @return Result<T1, E|E1>
     */
    #[\NoDiscard]
    abstract public function flatMap(callable $fn): Result;

    /**
     * Returns the error, or $default if this is a Success.
     *
     * $default is evaluated before the call. Use getErrorOr() to compute the
     * fallback only for a Success.
     *
     * @template D
     * @param D $default
     * @return E|D
     */
    #[\NoDiscard]
    abstract public function getErrorOrElse(mixed $default): mixed;

    /**
     * Returns the error, or what $fn returns for the success value if this is a Success.
     *
     * @template E1
     * @param callable(T): E1 $fn
     * @return E|E1
     */
    abstract public function getErrorOr(callable $fn): mixed;

    /**
     * Returns the error, or throws a ResultException if this is a Success.
     *
     * @return E
     * @throws ResultException If this is a Success
     */
    abstract public function getError(): mixed;

    /**
     * Calls $onFailure with the error or $onSuccess with the success value, and returns what that callback returns.
     *
     * The other callback is not called.
     *
     * Example:
     * ```php
     * $onFailure = fn (string $error) => "failed: $error";
     * $onSuccess = fn (int $value) => "got $value";
     *
     * $ok = Result::success(42)->fold($onFailure, $onSuccess); // => 'got 42'
     * $failed = Result::failure('timeout')->fold($onFailure, $onSuccess); // => 'failed: timeout'
     * ```
     *
     * @template U
     * @param callable(E): U $onFailure
     * @param callable(T): U $onSuccess
     * @return U
     */
    abstract public function fold(callable $onFailure, callable $onSuccess): mixed;

    /**
     * Calls $fn with the error and returns what $fn returns in a Success.
     *
     * A Success is returned unchanged, and $fn is not called.
     *
     * @template T1
     * @param callable(E): T1 $fn
     * @return Result<T|T1, never>
     */
    #[\NoDiscard]
    abstract public function recover(callable $fn): Result;

    /**
     * Calls $fn with the error and returns the Result that $fn returns.
     *
     * A Success is returned unchanged, and $fn is not called. Use it to try a
     * fallback that can itself fail, or to change the error type.
     *
     * Example:
     * ```php
     * $fromCache = fn (string $error): Result => $error === 'timeout'
     *     ? Result::success('cached')
     *     : Result::failure("no fallback for $error");
     *
     * $recovered = Result::failure('timeout')->recoverWith($fromCache); // => Result::success('cached')
     * $failed = Result::failure('denied')->recoverWith($fromCache); // => Result::failure('no fallback for denied')
     * ```
     *
     * @template T1
     * @template E1
     * @param callable(E): Result<T1, E1> $fn
     * @return Result<T|T1, E1>
     */
    #[\NoDiscard]
    abstract public function recoverWith(callable $fn): Result;

    /**
     * Calls $fn with the success value and returns the Result unchanged.
     *
     * $fn is not called for a Failure, and what $fn returns is discarded. Use tap()
     * for side effects such as logging.
     *
     * @param callable(T): mixed $fn
     * @return Result<T, E>
     */
    abstract public function tap(callable $fn): Result;

    /**
     * Calls $fn with the error and returns the Result unchanged.
     *
     * $fn is not called for a Success, and what $fn returns is discarded. Use
     * tapError() for side effects such as logging.
     *
     * @param callable(E): mixed $fn
     * @return Result<T, E>
     */
    abstract public function tapError(callable $fn): Result;

    /**
     * Returns the success value, or null if this is a Failure.
     *
     * A Success that holds null also returns null. Use isSuccess() to tell the two
     * apart.
     *
     * @return T|null
     */
    #[\NoDiscard]
    abstract public function getOrNull(): mixed;

    /**
     * Returns the error, or null if this is a Success.
     *
     * A Failure that holds null also returns null. Use isFailure() to tell the two
     * apart.
     *
     * @return E|null
     */
    #[\NoDiscard]
    abstract public function getErrorOrNull(): mixed;

    /**
     * Returns the inner Result if this is a Success whose value is a Result.
     *
     * Any other Result is returned unchanged. Only one level of nesting is removed.
     *
     * Example:
     * ```php
     * $inner = Result::success(Result::failure('inner'))->flatten(); // => Result::failure('inner')
     * $once = Result::success(Result::success(Result::success(1)))->flatten();
     * // => Result::success(Result::success(1))
     * $plain = Result::success(1)->flatten(); // => Result::success(1)
     * ```
     *
     * @return (T is never
     *     ? Result<never, E>
     *     : (T is \Jsoizo\Result\Result<*, *>
     *         ? \Jsoizo\Result\Result<template-type<T, \Jsoizo\Result\Result, 'T'>, E|template-type<T, \Jsoizo\Result\Result, 'E'>>
     *         : Result<T, E>))
     */
    #[\NoDiscard]
    abstract public function flatten(): Result;
}
