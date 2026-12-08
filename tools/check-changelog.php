<?php

declare(strict_types=1);

const SHIPPED_PATHS = ['src/', 'extension.neon'];

chdir(dirname(__DIR__));

/**
 * @param list<string> $args
 */
function git(array $args): ?string
{
    $process = proc_open(['git', ...$args], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) {
        return null;
    }
    $output = (string) stream_get_contents($pipes[1]);
    stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    return proc_close($process) === 0 ? $output : null;
}

function fail(string $message): never
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

/**
 * @return list<string>
 */
function unreleasedLines(string $changelog): array
{
    $changelog = str_replace("\r\n", "\n", $changelog);
    if (preg_match('/^## \[Unreleased\]\s*$(.*?)(?=^## \[|\z)/ms', $changelog, $matches) !== 1) {
        return [];
    }

    return array_values(array_filter(array_map('rtrim', explode("\n", $matches[1])), static fn (string $line): bool => $line !== ''));
}

if (getenv('SKIP_CHANGELOG') === '1') {
    echo "CHANGELOG check skipped (SKIP_CHANGELOG=1).\n";
    exit(0);
}

$explicitBase = getenv('CHANGELOG_BASE');
$candidates = $explicitBase !== false && $explicitBase !== '' ? [$explicitBase] : ['origin/main', 'main'];
$base = null;
foreach ($candidates as $candidate) {
    $base = git(['merge-base', 'HEAD', $candidate]);
    if ($base !== null) {
        $base = trim($base);
        break;
    }
}

if ($base === null) {
    $message = 'CHANGELOG check: no merge base with ' . implode(' or ', $candidates) . '.';
    if ($explicitBase !== false || getenv('CI') !== false) {
        fail($message);
    }
    fwrite(STDERR, $message . " Skipped outside CI.\n");
    exit(0);
}

$diff = git(['diff', '--name-only', '--no-renames', $base]);
$untracked = git(['ls-files', '--others', '--exclude-standard']);
if ($diff === null || $untracked === null) {
    fail('CHANGELOG check: git diff against ' . $base . ' failed.');
}

$shippedChanges = array_values(array_filter(
    explode("\n", $diff . "\n" . $untracked),
    static fn (string $path): bool => array_filter(SHIPPED_PATHS, static fn (string $prefix): bool => str_starts_with($path, $prefix)) !== [],
));

if ($shippedChanges === []) {
    exit(0);
}

$before = unreleasedLines((string) git(['show', $base . ':CHANGELOG.md']));
$after = unreleasedLines((string) file_get_contents('CHANGELOG.md'));

if (array_diff($after, $before) !== []) {
    exit(0);
}

fail(sprintf(
    <<<'MSG'
        Shipped files changed but no line was added to the [Unreleased] section of CHANGELOG.md:
        %s

        Add an entry under "## [Unreleased]" (### Added / Changed / Deprecated / Removed / Fixed / Security)
        for any change users can observe: new API, changed behavior, bug fixes, PHPStan rule changes.
        If nothing user-visible changed (internal refactoring), rerun with SKIP_CHANGELOG=1,
        or add the "skip-changelog" label to the pull request.
        MSG,
    implode("\n", array_map(static fn (string $path): string => '  - ' . $path, $shippedChanges)),
));
