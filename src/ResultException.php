<?php

declare(strict_types=1);

namespace Jsoizo\Result;

/**
 * Thrown when a Result method is called in a way that the Result's state or the method's
 * arguments do not allow.
 *
 * get() throws it for a Failure whose error is not a Throwable, and getError() throws it
 * for a Success. binding() throws it when $fn does not return a Generator or the generator
 * yields a value that is not a Result, and accumulate() and sequence() throw it for a list
 * element that is not a Result. Each case is a mistake in the calling code, so the class
 * extends LogicException.
 */
final class ResultException extends \LogicException
{
}
