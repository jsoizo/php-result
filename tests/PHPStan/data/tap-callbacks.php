<?php

declare(strict_types=1);

namespace Jsoizo\Result\Tests\PHPStan\Data;

use Jsoizo\Result\Failure;
use Jsoizo\Result\Result;
use Jsoizo\Result\Success;

/**
 * @param Result<int, string> $result
 * @param Success<int, string> $success
 * @param Failure<int, string> $failure
 */
function tapWithCallbacksThatReturnAValue(Result $result, Success $success, Failure $failure): void
{
    $result->tap(fn (int $value): int => $value);
    $result->tapError(fn (string $error): string => $error);
    $success->tap(fn (int $value): int => $value);
    $success->tapError(fn (string $error): string => $error);
    $failure->tap(fn (int $value): int => $value);
    $failure->tapError(fn (string $error): string => $error);
}
