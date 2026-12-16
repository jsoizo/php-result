<?php

declare(strict_types=1);

namespace Jsoizo\Result\Tests\PHPStan\Data;

use Jsoizo\Result\Result;

/**
 * @extends Result<int, string>
 */
abstract readonly class CustomResult extends Result // error: class.disallowedSubtype
{
}
