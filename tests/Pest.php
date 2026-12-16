<?php

declare(strict_types=1);

use PHPUnit\Framework\Assert;

/**
 * @param Closure(): void $fn
 * @return list<array{int, string}>
 */
function errorsRaisedBy(Closure $fn): array
{
    $errors = [];
    set_error_handler(static function (int $level, string $message) use (&$errors): bool {
        $errors[] = [$level, $message];

        return true;
    });
    try {
        $fn();
    } finally {
        restore_error_handler();
    }

    return $errors;
}

/**
 * @return list<array{message: string, line: int, identifier?: string}>
 */
function analyseFixture(string $fixture): array
{
    $process = proc_open(
        [PHP_BINARY, 'vendor/bin/phpstan', 'analyse', '--configuration=tests/PHPStan/fixture.neon', '--error-format=json', '--no-progress', $fixture],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        dirname(__DIR__),
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Failed to start PHPStan');
    }
    $stdout = (string) stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    $report = json_decode($stdout, true);
    if (!is_array($report) || ($report['errors'] ?? null) !== []) {
        Assert::fail("PHPStan did not finish the analysis (exit code {$exitCode}).\nstdout:\n{$stdout}\nstderr:\n{$stderr}");
    }
    /** @var array{files: array<string, array{messages: list<array{message: string, line: int, identifier?: string}>}>} $report */

    $messages = [];
    foreach ($report['files'] as $file) {
        foreach ($file['messages'] as $message) {
            $messages[] = $message;
        }
    }

    return $messages;
}
