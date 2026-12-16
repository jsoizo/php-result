<?php

declare(strict_types=1);

use Jsoizo\Result\Result;

describe('#[\NoDiscard] at runtime', function (): void {
    // Discarding code lives in the excluded data directory because PHPStan's resultDiscarded errors cannot be ignored.
    /** @var array{map: Closure(Result<int, string>, Closure(int): int): void, get: Closure(Result<int, string>): void} $discard */
    $discard = require __DIR__ . '/PHPStan/data/no-discard-runtime.php';

    it('warns when the return value of map() on a Result is discarded', function () use ($discard): void {
        $errors = errorsRaisedBy(fn () => $discard['map'](Result::success(1), fn (int $value): int => $value));

        expect($errors)->toHaveCount(1);
        expect($errors[0][0])->toBeIn([E_WARNING, E_USER_WARNING]);
        expect($errors[0][1])->toContain('map()');
    })->skip(PHP_VERSION_ID < 80500, 'PHP enforces #[\NoDiscard] from 8.5');

    it('throws before map() calls its callback when an error handler turns the warning into an exception', function () use ($discard): void {
        $calls = 0;
        $callback = function (int $value) use (&$calls): int {
            $calls++;

            return $value;
        };
        set_error_handler(static function (int $level, string $message): never {
            throw new ErrorException($message, 0, $level);
        });
        try {
            expect(fn () => $discard['map'](Result::success(1), $callback))->toThrow(ErrorException::class, 'map()');
        } finally {
            restore_error_handler();
        }

        expect($calls)->toBe(0);
    })->skip(PHP_VERSION_ID < 80500, 'PHP enforces #[\NoDiscard] from 8.5');

    it('does not warn when the return value of get() on a Result is discarded', function () use ($discard): void {
        expect(errorsRaisedBy(fn () => $discard['get'](Result::success(1))))->toBe([]);
    })->skip(PHP_VERSION_ID < 80500, 'PHP enforces #[\NoDiscard] from 8.5');
});
