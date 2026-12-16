<?php

declare(strict_types=1);

use Jsoizo\Result\Failure;
use Jsoizo\Result\Result;
use Jsoizo\Result\Success;

/**
 * @return array<string, array{string}>
 */
function phpDocExamples(): array
{
    $examples = [];
    $src = dirname(__DIR__) . '/src';
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS)) as $file) {
        if (!$file instanceof SplFileInfo || $file->getExtension() !== 'php') {
            continue;
        }
        foreach (token_get_all((string) file_get_contents($file->getPathname())) as $token) {
            if (!is_array($token) || $token[0] !== T_DOC_COMMENT) {
                continue;
            }
            $name = substr($file->getPathname(), strlen($src) + 1) . ':' . $token[2];
            preg_match_all('/^\s*\* ```php\n(.*?)^\s*\* ```$/ms', $token[1], $blocks);
            if (preg_match_all('/^\s*\* ```/m', $token[1]) !== 2 * count($blocks[1])) {
                throw new LogicException($name . ' has a code fence that is not part of a closed ```php block');
            }
            foreach ($blocks[1] as $index => $block) {
                $examples[$name . ' #' . ($index + 1)] = [(string) preg_replace('/^\s*\* ?/m', '', $block)];
            }
        }
    }
    if ($examples === []) {
        // Pest reports no failure for a test whose dataset is empty.
        throw new LogicException('No PHPDoc example was found in src');
    }

    return $examples;
}

/**
 * Replaces each "// => expected" comment with an assertion on the variable that the statement before it assigns.
 */
function compilePhpDocExample(string $code): string
{
    $compiled = '';
    $expectations = 0;
    $depth = 0;
    $position = 0;
    $variable = null;
    $candidate = null;
    $assigned = null;
    foreach (array_slice(token_get_all('<?php ' . $code), 1) as $token) {
        [$id, $text] = is_array($token) ? $token : [null, $token];
        if ($id === T_COMMENT && preg_match('~^(?://|#)\s*=>~', $text) === 1) {
            if (!str_starts_with($text, '// => ') || $position !== 0 || $assigned === null) {
                throw new LogicException('"' . $text . '" must be "// => <expression>" after a statement that assigns a variable');
            }
            $compiled .= sprintf(
                "\n\\PHPUnit\\Framework\\Assert::assertSame(var_export(%s, true), var_export(%s, true), %s);",
                substr($text, 6),
                $assigned,
                var_export($assigned . ' ' . $text, true),
            );
            $expectations++;

            continue;
        }
        $compiled .= $text;
        if ($id === T_WHITESPACE || $id === T_COMMENT) {
            continue;
        }
        if ($token === ';' && $depth === 0) {
            $assigned = $candidate;
            $candidate = null;
            $position = 0;

            continue;
        }
        if ($position === 0) {
            $variable = $id === T_VARIABLE ? $text : null;
        } elseif ($position === 1 && $token === '=') {
            $candidate = $variable;
        }
        $position++;
        if (in_array($token, ['(', '[', '{'], true) || in_array($id, [T_CURLY_OPEN, T_ATTRIBUTE], true)) {
            $depth++;
        } elseif (in_array($token, [')', ']', '}'], true)) {
            $depth--;
        }
    }
    if ($expectations === 0) {
        throw new LogicException('The example has no "// =>" comment');
    }

    return $compiled;
}

describe('PHPDoc examples', function (): void {
    $examples = phpDocExamples();

    it('runs and gets the value written after "// =>"', function (string $code): void {
        // A user's file is namespaced and strict, and eval() inherits neither from this file.
        $compiled = "declare(strict_types=1);\nnamespace Example;\nuse Jsoizo\\Result\\Result;\n" . compilePhpDocExample($code);

        $errors = errorsRaisedBy(static function () use ($compiled): void {
            eval($compiled);
        });

        expect($errors)->toBe([]);
    })->with($examples);
});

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
