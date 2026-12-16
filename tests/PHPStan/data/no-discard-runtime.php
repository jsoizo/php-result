<?php

declare(strict_types=1);

use Jsoizo\Result\Result;

return [
    'map' => static function (Result $result, Closure $fn): void {
        $result->map($fn);
    },
    'get' => static function (Result $result): void {
        $result->get();
    },
];
