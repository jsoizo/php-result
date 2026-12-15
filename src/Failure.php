<?php

declare(strict_types=1);

namespace Jsoizo\Result;

/**
 * Represents a failed Result containing an error.
 *
 * Failure is the concrete implementation of Result for failed computations.
 * It holds the error value and implements all Result operations to short-circuit
 * value transformations while allowing error transformations.
 *
 * @template-covariant T The type of the success value (unused, for type compatibility)
 * @template-covariant E The type of the error value
 * @extends Result<T, E>
 */
final class Failure extends Result
{
    /**
     * Creates a new Failure instance with the given error.
     *
     * @param E $error The error value to store
     */
    public function __construct(
        private readonly mixed $error,
    ) {
    }

    /**
     * {@inheritDoc}
     *
     * Always returns false for Failure instances.
     */
    #[\NoDiscard]
    public function isSuccess(): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     *
     * Always returns true for Failure instances.
     */
    #[\NoDiscard]
    public function isFailure(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     *
     * For Failure, always returns the default value since there is no success value.
     *
     * @template D
     * @param D $default The default value to return
     * @return D The default value
     */
    #[\NoDiscard]
    public function getOrElse(mixed $default): mixed
    {
        return $default;
    }

    /**
     * {@inheritDoc}
     *
     * For Failure, computes the fallback by applying the function to the contained error.
     *
     * @template T1
     * @param callable(E): T1 $fn The fallback function receiving the error value
     * @return T1 The computed fallback
     */
    public function getOr(callable $fn): mixed
    {
        return $fn($this->error);
    }

    /**
     * {@inheritDoc}
     *
     * For Failure, always throws an exception. If the error is a Throwable,
     * it is thrown directly. Otherwise, a ResultException is thrown.
     *
     * @return never This method never returns normally
     * @throws \Throwable
     */
    public function get(): never
    {
        if ($this->error instanceof \Throwable) {
            throw $this->error;
        }
        throw new ResultException('Result is a failure: ' . get_debug_type($this->error));
    }

    /**
     * {@inheritDoc}
     *
     * For Failure, returns this instance unchanged. The function is not called
     * since there is no success value to transform.
     *
     * @template U The type of the transformed value (unused)
     * @param callable(T): U $fn The transformation function (not called)
     * @return Failure<U, E> This Failure instance (type-widened for compatibility)
     */
    #[\NoDiscard]
    public function map(callable $fn): Failure
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * Applies the function to the contained error and wraps the result in a new Failure.
     *
     * @template F The type of the transformed error
     * @param callable(E): F $fn The error transformation function
     * @return Failure<T, F> A new Failure containing the transformed error
     */
    #[\NoDiscard]
    public function mapError(callable $fn): Failure
    {
        /** @var Failure<T, F> */
        return new Failure($fn($this->error));
    }

    /**
     * {@inheritDoc}
     *
     * For Failure, returns this instance unchanged. The function is not called
     * since there is no success value to chain operations on.
     *
     * @template U The success type of the resulting Result (unused)
     * @template F The error type of the resulting Result (unused)
     * @param callable(T): Result<U, F> $fn The function (not called)
     * @return Result<U, E|F> This Failure instance (type-widened for compatibility)
     */
    #[\NoDiscard]
    public function flatMap(callable $fn): Result
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * For Failure, always returns the contained error, ignoring the default.
     *
     * @template D
     * @param D $default The default value (ignored)
     * @return E The contained error value
     */
    #[\NoDiscard]
    public function getErrorOrElse(mixed $default): mixed
    {
        return $this->error;
    }

    /**
     * {@inheritDoc}
     *
     * For Failure, always returns the contained error. The function is not called.
     *
     * @template E1
     * @param callable(T): E1 $fn The fallback function (not called)
     * @return E The contained error value
     */
    public function getErrorOr(callable $fn): mixed
    {
        return $this->error;
    }

    /**
     * {@inheritDoc}
     *
     * For Failure, always returns the contained error without throwing.
     *
     * @return E The contained error value
     */
    public function getError(): mixed
    {
        return $this->error;
    }

    /**
     * {@inheritDoc}
     *
     * For Failure, applies the onFailure function to the contained error.
     *
     * @template U The return type of both callbacks
     * @param callable(E): U $onFailure Function to apply to the error value
     * @param callable(T): U $onSuccess Function to apply if this is a Success (not called)
     * @return U The result of applying onFailure to the contained error
     */
    public function fold(callable $onFailure, callable $onSuccess): mixed
    {
        return $onFailure($this->error);
    }

    /**
     * {@inheritDoc}
     *
     * Applies the function to the contained error and wraps the result in a new Success.
     *
     * @template U The type of the recovery value
     * @param callable(E): U $fn The recovery function
     * @return Success<U, never> A new Success containing the recovered value
     */
    #[\NoDiscard]
    public function recover(callable $fn): Success
    {
        /** @var Success<U, never> */
        return new Success($fn($this->error));
    }

    /**
     * {@inheritDoc}
     *
     * Applies the function to the contained error and returns the resulting Result directly.
     *
     * @template U The success type of the resulting Result
     * @template E1 The error type of the resulting Result
     * @param callable(E): Result<U, E1> $fn The recovery function returning a new Result
     * @return Result<U, E1> The Result returned by the function
     */
    #[\NoDiscard]
    public function recoverWith(callable $fn): Result
    {
        return $fn($this->error);
    }

    /**
     * {@inheritDoc}
     *
     * For Failure, does nothing and returns this Failure unchanged.
     *
     * @param callable(T): void $fn The function (not executed)
     * @return Result<T, E> This Failure unchanged
     */
    public function tap(callable $fn): Result
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * For Failure, executes the function with the error and returns this Failure.
     *
     * @param callable(E): void $fn The function to execute
     * @return Result<T, E> This Failure unchanged
     */
    public function tapError(callable $fn): Result
    {
        $fn($this->error);

        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * For Failure, returns null since there is no success value.
     *
     * @return null Always null
     */
    #[\NoDiscard]
    public function getOrNull(): mixed
    {
        return null;
    }

    /**
     * {@inheritDoc}
     *
     * For Failure, returns the contained error.
     *
     * @return E The error value
     */
    #[\NoDiscard]
    public function getErrorOrNull(): mixed
    {
        return $this->error;
    }

    /**
     * {@inheritDoc}
     *
     * For Failure, returns this Failure unchanged. The success value can never
     * be a Result, so the type stays consistent with the abstract declaration.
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
        return $this;
    }
}
