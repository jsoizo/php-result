<?php

declare(strict_types=1);

namespace Jsoizo\Result\Tests\PHPStan\Data;

use Jsoizo\Result\Failure;
use Jsoizo\Result\Result;
use Jsoizo\Result\Success;

/**
 * @param Result<int, string> $result
 */
function discardOnResult(Result $result): void
{
    $result->isSuccess();
    $result->isFailure();
    $result->getOrElse(0);
    $result->getOr(fn (string $error): int => 0);
    $result->getErrorOrElse('');
    $result->getErrorOr(fn (int $value): string => '');
    $result->map(fn (int $value): int => $value);
    $result->mapError(fn (string $error): string => $error);
    $result->flatMap(fn (int $value): Result => Result::success($value));
    $result->fold(fn (string $error): int => 0, fn (int $value): int => $value);
    $result->recover(fn (string $error): int => 0);
    $result->recoverWith(fn (string $error): Result => Result::success(0));
    $result->tap(fn (int $value) => null);
    $result->tapError(fn (string $error) => null);
    $result->getOrNull();
    $result->getErrorOrNull();
    $result->flatten();
    $result->get();
    $result->getError();
}

/**
 * @param Success<int, string> $success
 */
function discardOnSuccess(Success $success): void
{
    $success->isSuccess();
    $success->isFailure();
    $success->getOrElse(0);
    $success->getOr(fn (string $error): int => 0);
    $success->getErrorOrElse('');
    $success->getErrorOr(fn (int $value): string => '');
    $success->map(fn (int $value): int => $value);
    $success->mapError(fn (string $error): string => $error);
    $success->flatMap(fn (int $value): Result => Result::success($value));
    $success->fold(fn (string $error): int => 0, fn (int $value): int => $value);
    $success->recover(fn (string $error): int => 0);
    $success->recoverWith(fn (string $error): Result => Result::success(0));
    $success->tap(fn (int $value) => null);
    $success->tapError(fn (string $error) => null);
    $success->getOrNull();
    $success->getErrorOrNull();
    $success->flatten();
    $success->get();
    $success->getError();
}

/**
 * @param Failure<int, string> $failure
 */
function discardOnFailure(Failure $failure): void
{
    $failure->isSuccess();
    $failure->isFailure();
    $failure->getOrElse(0);
    $failure->getOr(fn (string $error): int => 0);
    $failure->getErrorOrElse('');
    $failure->getErrorOr(fn (int $value): string => '');
    $failure->map(fn (int $value): int => $value);
    $failure->mapError(fn (string $error): string => $error);
    $failure->flatMap(fn (int $value): Result => Result::success($value));
    $failure->fold(fn (string $error): int => 0, fn (int $value): int => $value);
    $failure->recover(fn (string $error): int => 0);
    $failure->recoverWith(fn (string $error): Result => Result::success(0));
    $failure->tap(fn (int $value) => null);
    $failure->tapError(fn (string $error) => null);
    $failure->getOrNull();
    $failure->getErrorOrNull();
    $failure->flatten();
    $failure->getError();
    $failure->get();
}

/**
 * @param Result<int, string> $r
 */
function discardStatic(Result $r): void
{
    $generator = function (): \Generator {
        yield Result::success(1);

        return 1;
    };

    Result::success(1);
    Result::failure('error');
    Result::catch(fn (): int => 1);
    Result::fromNullable(null, fn (): string => 'missing');
    Result::binding($generator);
    Result::accumulate([$r]);
    Result::sequence([$r]);
    Result::accumulate2($r, $r, fn (int ...$values): int => 0);
    Result::accumulate3($r, $r, $r, fn (int ...$values): int => 0);
    Result::accumulate4($r, $r, $r, $r, fn (int ...$values): int => 0);
    Result::accumulate5($r, $r, $r, $r, $r, fn (int ...$values): int => 0);
    Result::accumulate6($r, $r, $r, $r, $r, $r, fn (int ...$values): int => 0);
    Result::accumulate7($r, $r, $r, $r, $r, $r, $r, fn (int ...$values): int => 0);
    Result::accumulate8($r, $r, $r, $r, $r, $r, $r, $r, fn (int ...$values): int => 0);
    Result::accumulate9($r, $r, $r, $r, $r, $r, $r, $r, $r, fn (int ...$values): int => 0);
}
