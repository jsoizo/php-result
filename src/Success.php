<?php

declare(strict_types=1);

namespace Jsoizo\Result;

/**
 * Represents a successful Result containing a value.
 *
 * Success is the concrete implementation of Result for successful computations.
 * It holds the success value and implements all Result operations to work
 * with that value, passing it through transformations or returning it directly.
 *
 * @template-covariant T The type of the success value
 * @template-covariant E The type of the error value (unused, for type compatibility)
 * @extends Result<T, E>
 */
final class Success extends Result
{
    /**
     * Creates a new Success instance with the given value.
     *
     * @param T $value The success value to store
     */
    public function __construct(
        private readonly mixed $value,
    ) {
    }

    /**
     * {@inheritDoc}
     *
     * Always returns true for Success instances.
     */
    #[\NoDiscard]
    public function isSuccess(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     *
     * Always returns false for Success instances.
     */
    #[\NoDiscard]
    public function isFailure(): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     *
     * For Success, always returns the contained value, ignoring the default.
     *
     * @template D
     * @param D $default The default value (ignored)
     * @return T The contained success value
     */
    #[\NoDiscard]
    public function getOrElse(mixed $default): mixed
    {
        return $this->value;
    }

    /**
     * {@inheritDoc}
     *
     * For Success, always returns the contained value. The function is not called.
     *
     * @template T1
     * @param callable(E): T1 $fn The fallback function (not called)
     * @return T The contained success value
     */
    public function getOr(callable $fn): mixed
    {
        return $this->value;
    }

    /**
     * {@inheritDoc}
     *
     * For Success, always returns the contained value without throwing.
     *
     * @return T The contained success value
     */
    public function get(): mixed
    {
        return $this->value;
    }

    /**
     * {@inheritDoc}
     *
     * Applies the function to the contained value and wraps the result in a new Success.
     *
     * @template U The type of the transformed value
     * @param callable(T): U $fn The transformation function
     * @return Success<U, E> A new Success containing the transformed value
     */
    #[\NoDiscard]
    public function map(callable $fn): Success
    {
        /** @var Success<U, E> */
        return new Success($fn($this->value));
    }

    /**
     * {@inheritDoc}
     *
     * For Success, returns this instance unchanged since there is no error to transform.
     *
     * @template F The type of the transformed error (unused)
     * @param callable(E): F $fn The error transformation function (not called)
     * @return Success<T, F> This Success instance (type-widened for compatibility)
     */
    #[\NoDiscard]
    public function mapError(callable $fn): Success
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * Applies the function to the contained value and returns its Result directly.
     *
     * @template U The success type of the resulting Result
     * @template F The error type of the resulting Result
     * @param callable(T): Result<U, F> $fn The function returning a new Result
     * @return Result<U, F> The Result returned by the function
     */
    #[\NoDiscard]
    public function flatMap(callable $fn): Result
    {
        return $fn($this->value);
    }

    /**
     * {@inheritDoc}
     *
     * For Success, always returns the default value since there is no error.
     *
     * @template D
     * @param D $default The default value to return
     * @return D The default value
     */
    #[\NoDiscard]
    public function getErrorOrElse(mixed $default): mixed
    {
        return $default;
    }

    /**
     * {@inheritDoc}
     *
     * For Success, computes the fallback by applying the function to the contained value.
     *
     * @template E1
     * @param callable(T): E1 $fn The fallback function receiving the success value
     * @return E1 The computed fallback
     */
    public function getErrorOr(callable $fn): mixed
    {
        return $fn($this->value);
    }

    /**
     * {@inheritDoc}
     *
     * For Success, always throws a ResultException since there is no error to return.
     *
     * @return never This method never returns normally
     * @throws ResultException Always thrown for Success
     */
    public function getError(): never
    {
        throw new ResultException('Result is a success: ' . get_debug_type($this->value));
    }

    /**
     * {@inheritDoc}
     *
     * For Success, applies the onSuccess function to the contained value.
     *
     * @template U The return type of both callbacks
     * @param callable(E): U $onFailure Function to apply if this is a Failure (not called)
     * @param callable(T): U $onSuccess Function to apply to the success value
     * @return U The result of applying onSuccess to the contained value
     */
    public function fold(callable $onFailure, callable $onSuccess): mixed
    {
        return $onSuccess($this->value);
    }

    /**
     * {@inheritDoc}
     *
     * For Success, returns this instance unchanged since there is no error to recover from.
     *
     * @template T1 The type of the recovery value (unused)
     * @param callable(E): T1 $fn The recovery function (not called)
     * @return Success<T, never> This Success instance
     */
    #[\NoDiscard]
    public function recover(callable $fn): Success
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * For Success, returns this instance unchanged since there is no error to recover from.
     *
     * @template T1 The success type of the resulting Result (unused)
     * @template E1 The error type of the resulting Result (unused)
     * @param callable(E): Result<T1, E1> $fn The recovery function (not called)
     * @return Success<T, never> This Success instance
     */
    #[\NoDiscard]
    public function recoverWith(callable $fn): Success
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * For Success, executes the function with the value and returns this Success.
     *
     * @param callable(T): void $fn The function to execute
     * @return Result<T, E> This Success unchanged
     */
    public function tap(callable $fn): Result
    {
        $fn($this->value);

        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * For Success, does nothing and returns this Success unchanged.
     *
     * @param callable(E): void $fn The function (not executed)
     * @return Result<T, E> This Success unchanged
     */
    public function tapError(callable $fn): Result
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * For Success, returns the contained value.
     *
     * @return T The success value
     */
    #[\NoDiscard]
    public function getOrNull(): mixed
    {
        return $this->value;
    }

    /**
     * {@inheritDoc}
     *
     * For Success, returns null since there is no error value.
     *
     * @return null Always null
     */
    #[\NoDiscard]
    public function getErrorOrNull(): mixed
    {
        return null;
    }

    /**
     * {@inheritDoc}
     *
     * For Success, if the value is a Result, returns it. Otherwise returns this Success.
     *
     * @return (T is never
     *     ? Result<never, E>
     *     : (T is \Jsoizo\Result\Result<*, *>
     *         ? \Jsoizo\Result\Result<template-type<T, \Jsoizo\Result\Result, 'T'>, E|template-type<T, \Jsoizo\Result\Result, 'E'>>
     *         : Result<T, E>))
     */
    #[\NoDiscard]
    public function flatten(): Result
    {
        if ($this->value instanceof Result) {
            return $this->value;
        }

        return $this;
    }
}
