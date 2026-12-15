<?php

declare(strict_types=1);

use Jsoizo\Result\Result;
use PHPUnit\Framework\Assert;

describe('#[\NoDiscard] under PHPStan', function (): void {
    it('reports discarded return values of attributed methods only', function (): void {
        $attributed = [
            'instance' => ['isSuccess', 'isFailure', 'getOrElse', 'getOrNull', 'getErrorOrElse', 'getErrorOrNull', 'map', 'mapError', 'flatMap', 'recover', 'recoverWith', 'flatten'],
            'static' => ['success', 'failure', 'fromNullable', 'binding', 'accumulate', 'sequence', 'accumulate2', 'accumulate3', 'accumulate4', 'accumulate5', 'accumulate6', 'accumulate7', 'accumulate8', 'accumulate9'],
        ];
        $notAttributed = [
            'instance' => ['get', 'getError', 'getOr', 'getErrorOr', 'fold', 'tap', 'tapError'],
            'static' => ['catch'],
        ];

        $api = ['instance' => [], 'static' => []];
        foreach ((new ReflectionClass(Result::class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $api[$method->isStatic() ? 'static' : 'instance'][] = $method->getName();
        }
        foreach ($api as $kind => $methods) {
            $classified = [...$attributed[$kind], ...$notAttributed[$kind]];
            sort($methods);
            sort($classified);
            expect($classified)->toBe($methods, "Classify every public {$kind} method of Result as attributed or not attributed");
        }

        // PHPStan reads the attribute of the method declared on the receiver's type, so Success and Failure need their own.
        $receivers = ['$result->' => 'instance', '$success->' => 'instance', '$failure->' => 'instance', 'Result::' => 'static'];
        $identifiers = ['instance' => 'method.resultDiscarded', 'static' => 'staticMethod.resultDiscarded'];

        $root = dirname(__DIR__, 2);
        $fixture = 'tests/PHPStan/data/no-discard.php';

        $lines = file("{$root}/{$fixture}");
        if ($lines === false) {
            Assert::fail("Cannot read {$fixture}");
        }

        $calls = [];
        foreach ($lines as $index => $source) {
            if (preg_match('/^\s*(\$result->|\$success->|\$failure->|Result::)(\w+)\(/', $source, $match) === 1) {
                $calls[] = ['line' => $index + 1, 'receiver' => $match[1], 'method' => $match[2]];
            }
        }

        foreach ($receivers as $receiver => $kind) {
            $called = [];
            foreach ($calls as $call) {
                if ($call['receiver'] === $receiver) {
                    $called[] = $call['method'];
                }
            }
            $all = [...$attributed[$kind], ...$notAttributed[$kind]];
            sort($called);
            sort($all);
            expect($called)->toBe($all, "The fixture must call every method once on {$receiver}");
        }

        $expected = [];
        foreach ($calls as $call) {
            $kind = $receivers[$call['receiver']];
            if (in_array($call['method'], $attributed[$kind], true)) {
                $expected[] = "{$call['line']} {$identifiers[$kind]} {$call['method']}";
            }
        }

        $process = proc_open(
            [PHP_BINARY, 'vendor/bin/phpstan', 'analyse', '--configuration=tests/PHPStan/no-discard.neon', '--error-format=json', '--no-progress', $fixture],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $root,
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

        $reported = [];
        $unreachable = [];
        foreach ($report['files'] as $file) {
            foreach ($file['messages'] as $message) {
                $identifier = $message['identifier'] ?? '';
                if (in_array($identifier, $identifiers, true)) {
                    preg_match('/::(\w+)\(\)/', $message['message'], $match);
                    $reported[] = "{$message['line']} {$identifier} " . ($match[1] ?? '?');
                } elseif ($identifier === 'deadCode.unreachable') {
                    $unreachable[] = $message['line'];
                }
            }
        }
        sort($expected, SORT_NATURAL);
        sort($reported, SORT_NATURAL);

        expect($unreachable)->toBe([], 'PHPStan does not check unreachable calls, so their absence from the report proves nothing');
        expect($reported)->toBe($expected);
    });
});
