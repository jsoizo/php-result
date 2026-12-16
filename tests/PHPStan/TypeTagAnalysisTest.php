<?php

declare(strict_types=1);

describe('PHPDoc type tags under PHPStan', function (): void {
    it('accepts tap() and tapError() callbacks that return a value', function (): void {
        expect(reportedFixtureErrors('tests/PHPStan/data/tap-callbacks.php'))->toBe([]);
    });
});
