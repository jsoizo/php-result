<?php

declare(strict_types=1);

namespace Jsoizo\Result\Tests\PHPStan\Data;

use Jsoizo\Result\Result;

/**
 * @param Result<int, string> $result
 */
function matchWithBothArms(Result $result): string
{
    return match (true) {
        $result->isSuccess() => "value: {$result->get()}",
        $result->isFailure() => "error: {$result->getError()}",
    };
}

/**
 * @param Result<int, string> $result
 */
function matchWithSuccessArmOnly(Result $result): string
{
    return match (true) { // error: match.unhandled
        $result->isSuccess() => "value: {$result->get()}",
    };
}

/**
 * @param Result<int, string> $result
 */
function matchWithFailureArmOnly(Result $result): string
{
    return match (true) { // error: match.unhandled
        $result->isFailure() => "error: {$result->getError()}",
    };
}
