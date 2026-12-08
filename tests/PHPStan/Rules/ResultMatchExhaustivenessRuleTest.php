<?php

declare(strict_types=1);

namespace Jsoizo\Result\Tests\PHPStan\Rules;

use Jsoizo\Result\PHPStan\Rules\ResultMatchExhaustivenessRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<ResultMatchExhaustivenessRule>
 */
final class ResultMatchExhaustivenessRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new ResultMatchExhaustivenessRule();
    }

    public function testNarrowedResult(): void
    {
        $this->analyse([__DIR__ . '/../data/result-match-narrowed.php'], [
            [
                'Match expression on Result type is not exhaustive. Missing: Success.',
                48,
            ],
        ]);
    }

    public function testMissingFailure(): void
    {
        $this->analyse([__DIR__ . '/../data/result-match-invalid.php'], [
            [
                'Match expression on Result type is not exhaustive. Missing: Failure.',
                17,
            ],
            [
                'Match expression on Result type is not exhaustive. Missing: Success.',
                27,
            ],
            [
                'Match expression on Result type is not exhaustive. Missing: Failure.',
                48,
            ],
            [
                'Match expression on Result type is not exhaustive. Missing: Success.',
                48,
            ],
            [
                'Match expression on Result type is not exhaustive. Missing: Failure.',
                59,
            ],
            [
                'Match expression on Result type is not exhaustive. Missing: Failure.',
                69,
            ],
        ]);
    }

    public function testValidCases(): void
    {
        $this->analyse([__DIR__ . '/../data/result-match-valid.php'], []);
    }

    public function testReassignment(): void
    {
        $this->analyse([__DIR__ . '/../data/result-match-reassignment.php'], [
            [
                'Cannot verify Result match exhaustiveness because $result is reassigned in an arm condition.',
                17,
            ],
        ]);
    }
}
