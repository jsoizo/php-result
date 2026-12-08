<?php

declare(strict_types=1);

namespace Jsoizo\Result\Tests\PHPStan\Data;

use Jsoizo\Result\Failure;
use Jsoizo\Result\Result;
use Jsoizo\Result\Success;

/**
 * @param Result<int, string> $result
 * @param Result<int, string>|null $retry
 */
function reassignBeforeLastArm(Result $result, ?Result $retry): string
{
    return match (true) {
        $result instanceof Success => 'success',
        ($result = $retry) === null => 'retry unavailable',
        $result instanceof Failure => 'failure',
    };
}

/**
 * @param Result<int, string> $result
 * @param Result<int, string>|null $retry
 */
function reassignWithDefault(Result $result, ?Result $retry): string
{
    return match (true) {
        $result instanceof Success => 'success',
        ($result = $retry) === null => 'retry unavailable',
        default => 'fallback',
    };
}

/**
 * @param Result<int, string> $result
 * @param Result<int, string>|null $retry
 */
function assignToAnotherVariable(Result $result, ?Result $retry): string
{
    return match (true) {
        $result instanceof Success => 'success',
        ($other = $retry) === null => 'retry unavailable',
        $result instanceof Failure => 'failure',
    };
}

/** @param Result<int, string> $result */
function assignInArmBody(Result $result): Result
{
    return match (true) {
        $result instanceof Success => $result = Result::failure('next result'),
        $result instanceof Failure => $result,
    };
}

/** @param Result<int, string> $result */
function assignInsideClosureInArmCondition(Result $result): string
{
    return match (true) {
        $result instanceof Success => 'success',
        (static fn (): bool => ($result = null) === null)() => 'closure',
        $result instanceof Failure => 'failure',
    };
}
