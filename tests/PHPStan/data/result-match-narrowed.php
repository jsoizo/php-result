<?php

declare(strict_types=1);

namespace Jsoizo\Result\Tests\PHPStan\Data;

use Jsoizo\Result\Failure;
use Jsoizo\Result\Result;
use Jsoizo\Result\Success;

/**
 * @param Result<int, string> $result
 */
function successAfterFailureGuard(Result $result): string
{
    if ($result->isFailure()) {
        return 'failure';
    }

    return match (true) {
        $result instanceof Success => 'success',
    };
}

/**
 * @param Result<int, string> $result
 */
function failureAfterSuccessGuard(Result $result): string
{
    if ($result->isSuccess()) {
        return 'success';
    }

    return match (true) {
        $result instanceof Failure => 'failure',
    };
}

/**
 * @param Result<int, string> $result
 */
function missingSuccessAfterFailureGuard(Result $result): string
{
    if ($result->isFailure()) {
        return 'failure';
    }

    return match (true) {
        $result instanceof Failure => 'failure',
    };
}
