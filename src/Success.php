<?php

declare(strict_types=1);

namespace Jsoizo\Result;

/**
 * A Result that holds a success value.
 *
 * @template-covariant T The type of the success value
 * @template-covariant E The type of the error value
 * @extends Result<T, E>
 */
final readonly class Success extends Result
{
    /**
     * Creates a Success that holds the given value.
     *
     * Prefer Result::success(), which sets the error type to never.
     *
     * @param T $value
     */
    public function __construct(
        private mixed $value,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    #[\NoDiscard]
    public function isSuccess(): true
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[\NoDiscard]
    public function isFailure(): false
    {
        return false;
    }

    /**
     * {@inheritDoc}
     *
     * @template D
     * @param D $default
     * @return T
     */
    #[\NoDiscard]
    public function getOrElse(mixed $default): mixed
    {
        return $this->value;
    }

    /**
     * {@inheritDoc}
     *
     * @template T1
     * @param callable(E): T1 $fn
     * @return T
     */
    public function getOr(callable $fn): mixed
    {
        return $this->value;
    }

    /**
     * {@inheritDoc}
     *
     * @return T
     */
    public function get(): mixed
    {
        return $this->value;
    }

    /**
     * {@inheritDoc}
     *
     * @template U
     * @param callable(T): U $fn
     * @return Success<U, E>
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
     * @template F
     * @param callable(E): F $fn
     * @return Success<T, F>
     */
    #[\NoDiscard]
    public function mapError(callable $fn): Success
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * @template U
     * @template F
     * @param callable(T): Result<U, F> $fn
     * @return Result<U, F>
     */
    #[\NoDiscard]
    public function flatMap(callable $fn): Result
    {
        return $fn($this->value);
    }

    /**
     * {@inheritDoc}
     *
     * @template D
     * @param D $default
     * @return D
     */
    #[\NoDiscard]
    public function getErrorOrElse(mixed $default): mixed
    {
        return $default;
    }

    /**
     * {@inheritDoc}
     *
     * @template E1
     * @param callable(T): E1 $fn
     * @return E1
     */
    public function getErrorOr(callable $fn): mixed
    {
        return $fn($this->value);
    }

    /**
     * {@inheritDoc}
     *
     * @return never
     * @throws ResultException Always thrown for Success
     */
    public function getError(): never
    {
        throw new ResultException('Result is a success: ' . get_debug_type($this->value));
    }

    /**
     * {@inheritDoc}
     *
     * @template U
     * @param callable(E): U $onFailure
     * @param callable(T): U $onSuccess
     * @return U
     */
    public function fold(callable $onFailure, callable $onSuccess): mixed
    {
        return $onSuccess($this->value);
    }

    /**
     * {@inheritDoc}
     *
     * @template T1
     * @param callable(E): T1 $fn
     * @return Success<T, never>
     */
    #[\NoDiscard]
    public function recover(callable $fn): Success
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * @template T1
     * @template E1
     * @param callable(E): Result<T1, E1> $fn
     * @return Success<T, never>
     */
    #[\NoDiscard]
    public function recoverWith(callable $fn): Success
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * @param callable(T): mixed $fn
     * @return Result<T, E>
     */
    public function tap(callable $fn): Result
    {
        $fn($this->value);

        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * @param callable(E): mixed $fn
     * @return Result<T, E>
     */
    public function tapError(callable $fn): Result
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * @return T
     */
    #[\NoDiscard]
    public function getOrNull(): mixed
    {
        return $this->value;
    }

    /**
     * {@inheritDoc}
     */
    #[\NoDiscard]
    public function getErrorOrNull(): null
    {
        return null;
    }

    /**
     * {@inheritDoc}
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
