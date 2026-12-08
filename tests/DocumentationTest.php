<?php

declare(strict_types=1);

use Jsoizo\Result\Failure;
use Jsoizo\Result\Result;
use Jsoizo\Result\Success;

describe('README.md', function (): void {
    it('documents every public method', function (): void {
        $readme = (string) file_get_contents(__DIR__ . '/../README.md');

        $undocumented = [];
        foreach ([Result::class, Success::class, Failure::class] as $class) {
            foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                $name = $method->getName();
                if ($method->getDeclaringClass()->getName() !== $class || $method->isConstructor()) {
                    continue;
                }
                if (preg_match('/\b' . preg_quote($name, '/') . '\(/', $readme) !== 1) {
                    $undocumented[] = $class . '::' . $name . '()';
                }
            }
        }

        expect($undocumented)->toBe([], 'Document these public methods in README.md: ' . implode(', ', $undocumented));
    });
});

describe('CHANGELOG.md', function (): void {
    it('follows Keep a Changelog with [Unreleased] first', function (): void {
        $changelog = (string) file_get_contents(__DIR__ . '/../CHANGELOG.md');
        preg_match_all('/^(#{2,3}) (.+)$/m', $changelog, $matches, PREG_SET_ORDER);

        $invalid = [];
        $releases = [];
        foreach ($matches as [, $level, $title]) {
            if ($level === '##') {
                $releases[] = $title;
                if ($title !== '[Unreleased]' && preg_match('/^\[\d+\.\d+\.\d+(-[0-9A-Za-z.]+)?\] - \d{4}-\d{2}-\d{2}( \[YANKED\])?$/', $title) !== 1) {
                    $invalid[] = '## ' . $title;
                }
            } elseif (!in_array($title, ['Added', 'Changed', 'Deprecated', 'Removed', 'Fixed', 'Security'], true)) {
                $invalid[] = '### ' . $title;
            }
        }

        expect($releases[0] ?? null)->toBe('[Unreleased]', 'CHANGELOG.md must start with "## [Unreleased]"');
        expect($invalid)->toBe([], 'Invalid CHANGELOG.md headings: ' . implode(', ', $invalid));
    });
});
