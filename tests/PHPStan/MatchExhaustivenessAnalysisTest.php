<?php

declare(strict_types=1);

use PHPUnit\Framework\Assert;

describe('match (true) with isSuccess() and isFailure() arms under PHPStan', function (): void {
    it('reports only the matches that miss an arm', function (): void {
        $fixture = 'tests/PHPStan/data/match-exhaustiveness.php';

        $lines = file(dirname(__DIR__, 2) . "/{$fixture}");
        if ($lines === false) {
            Assert::fail("Cannot read {$fixture}");
        }

        $expected = [];
        foreach ($lines as $index => $source) {
            if (preg_match('~// error: (\S+)~', $source, $match) === 1) {
                $expected[] = ($index + 1) . " {$match[1]}";
            }
        }

        $reported = [];
        foreach (analyseFixture($fixture) as $message) {
            $reported[] = "{$message['line']} " . ($message['identifier'] ?? '');
        }

        expect($expected)->toHaveCount(2, 'The fixture must mark one match per missing arm');
        expect($reported)->toBe($expected);
    });
});
