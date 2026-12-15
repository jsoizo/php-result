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

        it('ignores default for non-null value', function (): void {
            $result = Result::success('value');

            expect($result->getOrElse('default'))->toBe('value');
        });

        it('returns null when value is null', function (): void {
            $result = Result::success(null);

            expect($result->getOrElse(null))->toBeNull();
        });
    });

    describe('getOr', function (): void {
        it('returns value', function (): void {
            /** @var Success<int, string> $result */
            $result = Result::success(42);

            expect($result->getOr(fn ($e) => 0))->toBe(42);
        });

        it('callback is not called', function (): void {
            $called = false;
            /** @var Success<int, string> $result */
            $result = Result::success(42);
            $value = $result->getOr(function ($e) use (&$called): int {
                $called = true;

                return 0;
            });

            expect($value)->toBe(42);
            expect($called)->toBeFalse();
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
        it('transforms value', function (): void {
            $result = Result::success(2)->map(fn ($x) => $x * 3);

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->getOrElse(0))->toBe(6);
        });

        it('chains multiple maps', function (): void {
            $result = Result::success(2)
                ->map(fn ($x) => $x * 3)
                ->map(fn ($x) => $x + 1);

            expect($result->getOrElse(0))->toBe(7);
        });

        it('transforms type', function (): void {
            /** @var Success<string, never> $result */
            $result = Result::success(42)->map(fn ($x) => (string) $x);

            expect($result->getOrElse(''))->toBe('42');
        });
    });

    describe('mapError', function (): void {
        it('does nothing', function (): void {
            $result = Result::success(42)->mapError(fn ($e) => 'changed');

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->getOrElse(0))->toBe(42);
        });

        it('callback is not called', function (): void {
            $called = false;
            $result = Result::success(42)->mapError(function ($e) use (&$called): string {
                $called = true;

                return 'changed';
            });

            expect($called)->toBeFalse();
            expect($result->get())->toBe(42);
        });
    });

    describe('flatMap', function (): void {
        it('chains Results', function (): void {
            $result = Result::success(2)
                ->flatMap(fn ($x) => Result::success($x * 3));

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->getOrElse(0))->toBe(6);
        });

        it('propagates Failure', function (): void {
            $result = Result::success(2)
                ->flatMap(fn ($x) => Result::failure('error'));

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->isFailure())->toBeTrue();
        });

        it('chains multiple flatMaps', function (): void {
            $result = Result::success(2)
                ->flatMap(fn ($x) => Result::success($x * 3))
                ->flatMap(fn ($x) => Result::success($x + 1));

            expect($result->getOrElse(0))->toBe(7);
        });

        it('stops at first Failure', function (): void {
            $secondCalled = false;
            $result = Result::success(2)
                ->flatMap(fn ($x) => Result::failure('first error'))
                ->flatMap(function ($x) use (&$secondCalled) {
                    $secondCalled = true;

                    return Result::success($x * 3);
                });

            expect($result->isFailure())->toBeTrue();
            expect($secondCalled)->toBeFalse();
        });
    });

    describe('getErrorOrElse', function (): void {
        it('returns default', function (): void {
            /** @var Success<int, string> $result */
            $result = Result::success(42);

            expect($result->getErrorOrElse('default error'))->toBe('default error');
        });

        it('returns null default', function (): void {
            /** @var Success<int, null> $result */
            $result = Result::success(42);

            expect($result->getErrorOrElse(null))->toBeNull();
        });
    });

    describe('getErrorOr', function (): void {
        it('computes fallback from value', function (): void {
            /** @var Success<int, string> $result */
            $result = Result::success(42);

            expect($result->getErrorOr(fn ($v) => "no error for $v"))->toBe('no error for 42');
        });

        it('returns null fallback', function (): void {
            /** @var Success<int, string> $result */
            $result = Result::success(42);

            expect($result->getErrorOr(fn ($v) => null))->toBeNull();
        });
    });

    describe('getError', function (): void {
        it('throws ResultException', function (): void {
            $result = Result::success(42);

            expect(fn () => $result->getError())->toThrow(ResultException::class);
        });

        it('throws ResultException with message', function (): void {
            $result = Result::success('value');

            expect(fn () => $result->getError())
                ->toThrow(ResultException::class, 'Result is a success: string');
        });

        it('throws ResultException for array value', function (): void {
            $result = Result::success(['code' => 200, 'message' => 'OK']);

            expect(fn () => $result->getError())
                ->toThrow(ResultException::class, 'Result is a success: array');
        });
    });

    describe('recover', function (): void {
        it('does nothing', function (): void {
            $result = Result::success(42)->recover(fn ($e) => 0);

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->getOrElse(0))->toBe(42);
        });

        it('callback is not called', function (): void {
            $called = false;
            $result = Result::success(42)->recover(function ($e) use (&$called): int {
                $called = true;

                return 0;
            });

            expect($called)->toBeFalse();
            expect($result->get())->toBe(42);
        });
    });

    describe('recoverWith', function (): void {
        it('does nothing', function (): void {
            $result = Result::success(42)->recoverWith(fn ($e) => Result::success(0));

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->getOrElse(0))->toBe(42);
        });

        it('callback is not called', function (): void {
            $called = false;
            $result = Result::success(42)->recoverWith(function ($e) use (&$called) {
                $called = true;

                return Result::success(0);
            });

            expect($called)->toBeFalse();
            expect($result->get())->toBe(42);
        });
    });

    describe('tap', function (): void {
        it('executes callback with value and returns same Success', function (): void {
            $captured = null;
            $result = Result::success(42)->tap(function ($v) use (&$captured): void {
                $captured = $v;
            });

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->getOrElse(0))->toBe(42);
            expect($captured)->toBe(42);
        });

        it('allows chaining', function (): void {
            $log = [];
            $result = Result::success(10)
                ->tap(function ($v) use (&$log): void {
                    $log[] = "got: $v";
                })
                ->map(fn ($v) => $v * 2)
                ->tap(function ($v) use (&$log): void {
                    $log[] = "doubled: $v";
                });

            expect($result->getOrElse(0))->toBe(20);
            expect($log)->toBe(['got: 10', 'doubled: 20']);
        });
    });

    describe('tapError', function (): void {
        it('does not execute callback and returns same Success', function (): void {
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

        it('returns null when value is null', function (): void {
            $result = Result::success(null);

            expect($result->getOrNull())->toBeNull();
        });

        it('returns string value', function (): void {
            $result = Result::success('hello');

            expect($result->getOrNull())->toBe('hello');
        });
    });

    describe('getErrorOrNull', function (): void {
        it('returns null', function (): void {
            $result = Result::success(42);

            expect($result->getErrorOrNull())->toBeNull();
        });

        it('returns null regardless of value type', function (): void {
            $result = Result::success('hello');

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

        it('returns same Success when value is not Result', function (): void {
            $result = Result::success(42);
            $flat = $result->flatten();

            expect($flat)->toBeInstanceOf(Success::class);
            expect($flat->getOrElse(0))->toBe(42);
        });

        it('works with deeply nested Results', function (): void {
            $nested = Result::success(Result::success(Result::success(42)));
            $flat = $nested->flatten();

            expect($flat)->toBeInstanceOf(Success::class);
            // Only one level is flattened
            expect($flat->getOrElse(Result::success(0)))->toBeInstanceOf(Success::class);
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
