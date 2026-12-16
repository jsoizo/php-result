<?php

declare(strict_types=1);

use Jsoizo\Result\Failure;
use Jsoizo\Result\Result;
use Jsoizo\Result\ResultException;
use Jsoizo\Result\Success;

describe('Failure', function (): void {
    describe('isSuccess', function (): void {
        it('always returns false', function (): void {
            $result = Result::failure('error');

            // @phpstan-ignore method.impossibleType
            expect($result->isSuccess())->toBeFalse();
        });
    });

    describe('isFailure', function (): void {
        it('always returns true', function (): void {
            $result = Result::failure('error');

            // @phpstan-ignore method.alreadyNarrowedType
            expect($result->isFailure())->toBeTrue();
        });
    });

    describe('getOrElse', function (): void {
        it('returns default', function (): void {
            $result = Result::failure('error');

            expect($result->getOrElse(42))->toBe(42);
        });
    });

    describe('getOr', function (): void {
        it('calls the callback once with the error and returns what it returns', function (): void {
            $calls = [];
            $fallback = Result::failure('error')->getOr(function (string $e) use (&$calls): int {
                $calls[] = $e;

                return strlen($e);
            });

            expect($fallback)->toBe(5);
            expect($calls)->toBe(['error']);
        });
    });

    describe('get', function (): void {
        it('throws the error itself when it is a Throwable', function (): void {
            $exception = new RuntimeException('oops');
            $result = Result::failure($exception);

            $thrown = null;
            try {
                $result->get();
            } catch (RuntimeException $caught) {
                $thrown = $caught;
            }

            expect($thrown)->toBe($exception);
        });

        it('throws ResultException for non-Throwable error', function (): void {
            $result = Result::failure('error string');

            expect(fn () => $result->get())
                ->toThrow(ResultException::class, 'Result is a failure: string');
        });
    });

    describe('map', function (): void {
        it('returns the Failure unchanged without calling the callback', function (): void {
            $called = false;
            $result = Result::failure('error')->map(function ($x) use (&$called): int {
                $called = true;

                return 0;
            });

            expect($called)->toBeFalse();
            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->getError())->toBe('error');
        });
    });

    describe('mapError', function (): void {
        it('calls the callback once with the error and wraps what it returns in a Failure', function (): void {
            $calls = [];
            $result = Result::failure('error')->mapError(function (string $e) use (&$calls): string {
                $calls[] = $e;

                return strtoupper($e);
            });

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->getError())->toBe('ERROR');
            expect($calls)->toBe(['error']);
        });
    });

    describe('flatMap', function (): void {
        it('returns the Failure unchanged without calling the callback', function (): void {
            $called = false;
            $result = Result::failure('error')->flatMap(function ($x) use (&$called) {
                $called = true;

                return Result::success($x * 2);
            });

            expect($called)->toBeFalse();
            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->getErrorOrNull())->toBe('error');
        });
    });

    describe('getErrorOrElse', function (): void {
        it('returns error', function (): void {
            $result = Result::failure('error message');

            expect($result->getErrorOrElse('default'))->toBe('error message');
        });

        it('returns null when error is null', function (): void {
            $result = Result::failure(null);

            expect($result->getErrorOrElse('default'))->toBeNull();
        });
    });

    describe('getErrorOr', function (): void {
        it('returns error without calling the callback', function (): void {
            $called = false;
            $result = Result::failure('error');
            $error = $result->getErrorOr(function ($v) use (&$called): string {
                $called = true;

                return 'fallback';
            });

            expect($error)->toBe('error');
            expect($called)->toBeFalse();
        });

        it('returns null when error is null', function (): void {
            $result = Result::failure(null);

            expect($result->getErrorOr(fn ($v) => 'fallback'))->toBeNull();
        });
    });

    describe('getError', function (): void {
        it('returns error', function (): void {
            $result = Result::failure('error message');

            expect($result->getError())->toBe('error message');
        });

        it('returns null when error is null', function (): void {
            $result = Result::failure(null);

            expect($result->getError())->toBeNull();
        });
    });

    describe('recover', function (): void {
        it('calls the callback once with the error and wraps what it returns in a Success', function (): void {
            $calls = [];
            $result = Result::failure('error message')->recover(function (string $e) use (&$calls): int {
                $calls[] = $e;

                return strlen($e);
            });

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->getOrElse(0))->toBe(13);
            expect($calls)->toBe(['error message']);
        });
    });

    describe('recoverWith', function (): void {
        it('calls the callback once with the error and returns the Success that it returns', function (): void {
            $calls = [];
            $result = Result::failure('error')->recoverWith(function (string $e) use (&$calls): Result {
                $calls[] = $e;

                return Result::success(strlen($e));
            });

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->getOrElse(0))->toBe(5);
            expect($calls)->toBe(['error']);
        });

        it('returns the Failure that the callback computes from the error', function (): void {
            $result = Result::failure('first error')
                ->recoverWith(fn ($e) => Result::failure("wrapped: {$e}"));

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->getErrorOrElse(''))->toBe('wrapped: first error');
        });
    });

    describe('tap', function (): void {
        it('returns the Failure unchanged without calling the callback', function (): void {
            $called = false;
            $result = Result::failure('error')->tap(function ($v) use (&$called): void {
                $called = true;
            });

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->getErrorOrElse(''))->toBe('error');
            expect($called)->toBeFalse();
        });
    });

    describe('tapError', function (): void {
        it('calls the callback once with the error, discards what it returns, and returns the Failure unchanged', function (): void {
            $calls = [];
            $result = Result::failure('error message')->tapError(function (string $e) use (&$calls): string {
                $calls[] = $e;

                return 'discarded';
            });

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->getErrorOrElse(''))->toBe('error message');
            expect($calls)->toBe(['error message']);
        });
    });

    describe('getOrNull', function (): void {
        it('returns null', function (): void {
            $result = Result::failure('error');

            expect($result->getOrNull())->toBeNull();
        });
    });

    describe('getErrorOrNull', function (): void {
        it('returns error', function (): void {
            $result = Result::failure('error message');

            expect($result->getErrorOrNull())->toBe('error message');
        });
    });

    describe('flatten', function (): void {
        it('returns the Failure unchanged', function (): void {
            $result = Result::failure('error');
            $flat = $result->flatten();

            expect($flat)->toBeInstanceOf(Failure::class);
            expect($flat->getErrorOrElse(''))->toBe('error');
        });
    });

    describe('dynamic properties', function (): void {
        it('throws Error on assignment', function (): void {
            $result = Result::failure('error');

            // @phpstan-ignore property.notFound (Testing that the class rejects dynamic properties)
            expect(fn () => $result->extra = 1)->toThrow(Error::class);
        });
    });
});
