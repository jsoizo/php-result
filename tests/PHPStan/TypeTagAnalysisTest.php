<?php

declare(strict_types=1);

describe('PHPDoc type tags under PHPStan', function (): void {
    it('reports a class that extends Result', function (): void {
        $fixture = 'tests/PHPStan/data/sealed.php';
        $marked = markedFixtureErrors($fixture);

        expect($marked)->toHaveCount(1, 'The fixture must mark the class that extends Result');
        expect(reportedFixtureErrors($fixture))->toBe($marked);
    });

    it('accepts tap() and tapError() callbacks that return a value', function (): void {
        expect(reportedFixtureErrors('tests/PHPStan/data/tap-callbacks.php'))->toBe([]);
    });
});
