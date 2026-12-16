<?php

declare(strict_types=1);

namespace Jsoizo\Result;

/**
 * A Result that holds an error.
 *
 * @template-covariant T The type of the success value
 * @template-covariant E The type of the error value
 * @extends Result<T, E>
 */
final readonly class Failure extends Result
{
    /**
     * Creates a Failure that holds the given error.
     *
     * Prefer Result::failure(), which sets the success type to never.
     *
     * @param E $error
     */
    public function __construct(
        private mixed $error,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    #[\NoDiscard]
    public function isSuccess(): false
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[\NoDiscard]
    public function isFailure(): true
    {
        return true;
    }

    /**
     * {@inheritDoc}
     *
     * @template D
     * @param D $default
     * @return D
     */
    #[\NoDiscard]
    public function getOrElse(mixed $default): mixed
    {
        return $default;
    }

    /**
     * {@inheritDoc}
     *
     * @template T1
     * @param callable(E): T1 $fn
     * @return T1
     */
    public function getOr(callable $fn): mixed
    {
        return $fn($this->error);
    }

    /**
     * {@inheritDoc}
     *
     * @return never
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
     * @template U
     * @param callable(T): U $fn
     * @return Failure<U, E>
     */
    #[\NoDiscard]
    public function map(callable $fn): Failure
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * @template F
     * @param callable(E): F $fn
     * @return Failure<T, F>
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
     * @template U
     * @template F
     * @param callable(T): Result<U, F> $fn
     * @return Result<U, E|F>
     */
    #[\NoDiscard]
    public function flatMap(callable $fn): Result
    {
        return $this;
    }

    /**
     * {@inheritDoc}
     *
     * @template D
     * @param D $default
     * @return E
     */
    #[\NoDiscard]
    public function getErrorOrElse(mixed $default): mixed
    {
        return $this->error;
    }

    /**
     * {@inheritDoc}
     *
     * @template E1
     * @param callable(T): E1 $fn
     * @return E
     */
    public function getErrorOr(callable $fn): mixed
    {
        return $this->error;
    }

    /**
     * {@inheritDoc}
     *
     * @return E
     */
    public function getError(): mixed
    {
        return $this->error;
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
        return $onFailure($this->error);
    }

    /**
     * {@inheritDoc}
     *
     * @template U
     * @param callable(E): U $fn
     * @return Success<U, never>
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
     * @template U
     * @template E1
     * @param callable(E): Result<U, E1> $fn
     * @return Result<U, E1>
     */
    #[\NoDiscard]
    public function recoverWith(callable $fn): Result
    {
        return $fn($this->error);
    }

    /**
     * {@inheritDoc}
     *
     * @param callable(T): mixed $fn
     * @return Result<T, E>
     */
    public function tap(callable $fn): Result
    {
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
        $fn($this->error);

        return $this;
    }

    /**
     * {@inheritDoc}
     */
    #[\NoDiscard]
    public function getOrNull(): null
    {
        return null;
    }

    /**
     * {@inheritDoc}
     *
     * @return E
     */
    #[\NoDiscard]
    public function getErrorOrNull(): mixed
    {
        return $this->error;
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
        return $this;
    }
}
