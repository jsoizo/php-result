<?php

declare(strict_types=1);

describe('match (true) with isSuccess() and isFailure() arms under PHPStan', function (): void {
    it('reports only the matches that miss an arm', function (): void {
        $fixture = 'tests/PHPStan/data/match-exhaustiveness.php';
        $marked = markedFixtureErrors($fixture);

        expect($marked)->toHaveCount(2, 'The fixture must mark one match per missing arm');
        expect(reportedFixtureErrors($fixture))->toBe($marked);
    });
});
