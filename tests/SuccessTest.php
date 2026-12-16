<?php

declare(strict_types=1);

use Jsoizo\Result\Failure;
use Jsoizo\Result\Result;
use Jsoizo\Result\ResultException;
use Jsoizo\Result\Success;

describe('Success', function (): void {
    describe('isSuccess', function (): void {
        it('always returns true', function (): void {
            $result = Result::success('value');

            // @phpstan-ignore method.alreadyNarrowedType
            expect($result->isSuccess())->toBeTrue();
        });
    });

    describe('isFailure', function (): void {
        it('always returns false', function (): void {
            $result = Result::success('value');

            // @phpstan-ignore method.impossibleType
            expect($result->isFailure())->toBeFalse();
        });
    });

    describe('getOrElse', function (): void {
        it('returns value', function (): void {
            $result = Result::success(42);

            expect($result->getOrElse(0))->toBe(42);
        });

        it('returns null when value is null', function (): void {
            $result = Result::success(null);

            expect($result->getOrElse('default'))->toBeNull();
        });
    });

    describe('getOr', function (): void {
        it('returns value without calling the callback', function (): void {
            $called = false;
            $result = Result::success(42);
            $value = $result->getOr(function ($e) use (&$called): int {
                $called = true;

                return 0;
            });

            expect($value)->toBe(42);
            expect($called)->toBeFalse();
        });

        it('returns null when value is null', function (): void {
            $result = Result::success(null);

            expect($result->getOr(fn ($e) => 'fallback'))->toBeNull();
        });
    });

    describe('get', function (): void {
        it('returns value', function (): void {
            $result = Result::success(42);

            expect($result->get())->toBe(42);
        });

        it('returns null when value is null', function (): void {
            $result = Result::success(null);

            expect($result->get())->toBeNull();
        });
    });

    describe('map', function (): void {
        it('calls the callback once with the value and wraps what it returns in a Success', function (): void {
            $calls = [];
            $result = Result::success(2)->map(function (int $x) use (&$calls): int {
                $calls[] = $x;

                return $x * 3;
            });

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->getOrElse(0))->toBe(6);
            expect($calls)->toBe([2]);
        });
    });

    describe('mapError', function (): void {
        it('returns the Success unchanged without calling the callback', function (): void {
            $called = false;
            $result = Result::success(42)->mapError(function ($e) use (&$called): string {
                $called = true;

                return 'changed';
            });

            expect($called)->toBeFalse();
            expect($result)->toBeInstanceOf(Success::class);
            expect($result->get())->toBe(42);
        });
    });

    describe('flatMap', function (): void {
        it('calls the callback once with the value and returns the Success that it returns', function (): void {
            $calls = [];
            $result = Result::success(2)->flatMap(function (int $x) use (&$calls): Result {
                $calls[] = $x;

                return Result::success($x * 3);
            });

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->getOrElse(0))->toBe(6);
            expect($calls)->toBe([2]);
        });

        it('returns the Failure that the callback returns', function (): void {
            $result = Result::success(2)
                ->flatMap(fn ($x) => Result::failure("error for {$x}"));

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->getErrorOrNull())->toBe('error for 2');
        });
    });

    describe('getErrorOrElse', function (): void {
        it('returns default', function (): void {
            $result = Result::success(42);

            expect($result->getErrorOrElse('default error'))->toBe('default error');
        });
    });

    describe('getErrorOr', function (): void {
        it('calls the callback once with the value and returns what it returns', function (): void {
            $calls = [];
            $fallback = Result::success(42)->getErrorOr(function (int $v) use (&$calls): string {
                $calls[] = $v;

                return "no error for $v";
            });

            expect($fallback)->toBe('no error for 42');
            expect($calls)->toBe([42]);
        });
    });

    describe('getError', function (): void {
        it('throws ResultException with message', function (): void {
            $result = Result::success('value');

            expect(fn () => $result->getError())
                ->toThrow(ResultException::class, 'Result is a success: string');
        });
    });

    describe('recover', function (): void {
        it('returns the Success unchanged without calling the callback', function (): void {
            $called = false;
            $result = Result::success(42)->recover(function ($e) use (&$called): int {
                $called = true;

                return 0;
            });

            expect($called)->toBeFalse();
            expect($result)->toBeInstanceOf(Success::class);
            expect($result->get())->toBe(42);
        });
    });

    describe('recoverWith', function (): void {
        it('returns the Success unchanged without calling the callback', function (): void {
            $called = false;
            $result = Result::success(42)->recoverWith(function ($e) use (&$called) {
                $called = true;

                return Result::success(0);
            });

            expect($called)->toBeFalse();
            expect($result)->toBeInstanceOf(Success::class);
            expect($result->get())->toBe(42);
        });
    });

    describe('tap', function (): void {
        it('calls the callback once with the value, discards what it returns, and returns the Success unchanged', function (): void {
            $calls = [];
            $result = Result::success(42)->tap(function (int $v) use (&$calls): string {
                $calls[] = $v;

                return 'discarded';
            });

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->getOrElse(0))->toBe(42);
            expect($calls)->toBe([42]);
        });
    });

    describe('tapError', function (): void {
        it('returns the Success unchanged without calling the callback', function (): void {
            $called = false;
            $result = Result::success(42)->tapError(function ($e) use (&$called): void {
                $called = true;
            });

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->getOrElse(0))->toBe(42);
            expect($called)->toBeFalse();
        });
    });

    describe('getOrNull', function (): void {
        it('returns value', function (): void {
            $result = Result::success(42);

            expect($result->getOrNull())->toBe(42);
        });
    });

    describe('getErrorOrNull', function (): void {
        it('returns null', function (): void {
            $result = Result::success(42);

            expect($result->getErrorOrNull())->toBeNull();
        });
    });

    describe('flatten', function (): void {
        it('flattens nested Success', function (): void {
            $nested = Result::success(Result::success(42));
            $flat = $nested->flatten();

            expect($flat)->toBeInstanceOf(Success::class);
            expect($flat->getOrElse(0))->toBe(42);
        });

        it('flattens Success containing Failure', function (): void {
            $nested = Result::success(Result::failure('error'));
            $flat = $nested->flatten();

            expect($flat)->toBeInstanceOf(Failure::class);
            expect($flat->getErrorOrElse(''))->toBe('error');
        });

        it('returns the Success unchanged when the value is not a Result', function (): void {
            $result = Result::success(42);
            $flat = $result->flatten();

            expect($flat)->toBeInstanceOf(Success::class);
            expect($flat->getOrElse(0))->toBe(42);
        });

        it('flattens only one level of nesting', function (): void {
            $nested = Result::success(Result::success(Result::success(42)));
            $flat = $nested->flatten();

            expect($flat->getOrNull())->toEqual(Result::success(42));
        });
    });

    describe('dynamic properties', function (): void {
        it('throws Error on assignment', function (): void {
            $result = Result::success('value');

            // @phpstan-ignore property.notFound (Testing that the class rejects dynamic properties)
            expect(fn () => $result->extra = 1)->toThrow(Error::class);
        });
    });
});
