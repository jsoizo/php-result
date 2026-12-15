<?php

declare(strict_types=1);

use Jsoizo\Result\Result;

return [
    'map' => static function (Result $result): void {
        $result->map(fn (int $value): int => $value);
    },
    'get' => static function (Result $result): void {
        $result->get();
    },
];
