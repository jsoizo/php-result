# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0] - 2026-12-17

### Added
- `#[\NoDiscard]` on the factory methods except `Result::catch()`, on the transformations, and on `isSuccess()`, `isFailure()`, `getOrElse()`, `getOrNull()`, `getErrorOrElse()`, and `getErrorOrNull()`
  - On PHP 8.5+, discarding their return value emits a warning

### Changed
- Code that discards the return value of a method marked with `#[\NoDiscard]` now fails PHPStan with `method.resultDiscarded` or `staticMethod.resultDiscarded`
  - PHPStan reports these calls only at the versions and rule levels listed in [Discarded Return Values](README.md#discarded-return-values)
  - `@phpstan-ignore`, `ignoreErrors`, and baselines cannot suppress these errors
  - To fix the code, use the return value, assign it to a variable, or cast the call to `(void)` on PHP 8.5+
  - Move a call made only for the side effects of its callable, such as `$result->flatMap(fn($x) => $repo->save($x));`, to `tap()`, `tapError()`, or `fold()`
  - On PHP 8.5+, PHP emits the warning for a discarded return value before the method runs
  - Under an error handler that turns warnings into exceptions, such as Laravel's default handler, a discarding call throws and its callable does not run
- `Result::sequence()` now throws `ResultException` for a non-Result element anywhere in the list; before, it did not check the elements after the first Failure
- `Result`, `Success`, and `Failure` are now readonly classes
  - Assigning a dynamic property to a `Success` or a `Failure` now throws `Error` instead of emitting a deprecation
  - A class that extends `Result` must now be declared `readonly`, or PHP fails to load it
- The dist archive no longer contains `composer.lock`
- Extending `Result` is documented as unsupported: a minor release can add an abstract method to it, which breaks a concrete subclass that does not implement it
- Narrowed the native return types of `Success::isSuccess()` and `Failure::isFailure()` to `true`, of `Success::isFailure()` and `Failure::isSuccess()` to `false`, and of `Success::getErrorOrNull()` and `Failure::getOrNull()` to `null`
  - PHPStan can report new errors, such as `if.alwaysTrue` and `deadCode.unreachable`, where it already knows that a value is a `Success` or a `Failure`
- The PHPDoc types of `tap()` and `tapError()` now accept a callable that returns a value; what it returns is discarded, as before
  - The PHPDoc parameter types change from `callable(T): void` and `callable(E): void` to `callable(T): mixed` and `callable(E): mixed`
  - PHPStan no longer reports `argument.type` for an arrow function such as `$result->tap(fn($x) => $repo->save($x))`
- Rewrote the PHPDoc descriptions of `Result` and `ResultException`; the methods of `Success` and `Failure` now only inherit those of `Result`
  - The PHPDoc of `tap()`, `tapError()`, `flatten()`, `Failure::map()`, `Failure::flatMap()`, `Success::mapError()`, `Success::recover()`, and `Success::recoverWith()` no longer says that this instance or the same Result is returned; it says that the Result is returned unchanged
  - The instance identity of the returned Result is not part of the contract; the behavior does not change in this release
  - Added a usage example to the PHPDoc of `Result` and of `catch()`, `fromNullable()`, `accumulate()`, `sequence()`, `accumulate2()`, `flatMap()`, `fold()`, `recoverWith()`, and `flatten()`, and replaced the example of `binding()` with one that runs as written

### Removed
- Dropped support for PHP 8.1 and 8.2; the minimum supported version is now PHP 8.3
- Removed the PHPStan rule that checked match exhaustiveness on Result types, together with `extension.neon` and the `extra.phpstan.includes` entry of `composer.json`
  - PHPStan keeps the type arguments inside the `isSuccess()` and `isFailure()` arms of a `match (true)`, and from rule level 4 it reports `match.unhandled` when one of the two arms is missing; see [Exhaustive Match with isSuccess/isFailure](README.md#exhaustive-match-with-issuccessisfailure)
  - Below rule level 4, nothing checks the exhaustiveness of a match on a Result any more
  - Rewrite `$result instanceof Success` and `$result instanceof Failure` arms as `$result->isSuccess()` and `$result->isFailure()` arms
  - Remove the `@phpstan-ignore match.unhandled` comments that the `instanceof` arms needed
  - Remove `vendor/jsoizo/php-result/extension.neon` from the `includes` of your `phpstan.neon`
  - Remove the `@phpstan-ignore` comments and the `ignoreErrors` entries for `jsoizo.resultMatchNotExhaustive`

### Fixed
- README examples of `fold()` and `Result::binding()` that failed when copied, and the `Result::catch()` example, whose `JsonException::class` named a class of the current namespace when copied into a namespaced file, so the `\JsonException` was rethrown instead of becoming a Failure
- The 0.2.0 entry of this changelog listed type changes of `getOrElse()` and `getErrorOrElse()` that were never released, and the 0.2.0 and 0.1.0 entries had the wrong year

## [0.3.0] - 2026-07-03

### Added
- `getErrorOrNull()` method for extracting error as nullable (symmetric with `getOrNull()`)
- `Result::sequence()` for converting a list of Results into one Result with fail-fast semantics, returning the first error unwrapped; throws `ResultException` if any element is not a Result instance
- Optional `$exceptionClass` parameter for `Result::catch()` to capture only the given exception class (others are rethrown) and narrow the error type
- `Result::fromNullable()` for converting nullable values into Results with a lazily produced error
- `getOr()` and `getErrorOr()` for lazy fallbacks computed from the opposite side's value, only invoked when needed
- `Result::accumulate2()` through `Result::accumulate9()` for combining multiple Result instances with error accumulation
- `Result::accumulate()` for converting a list of Results into one Result while collecting all errors; throws `ResultException` if any element is not a Result instance

### Changed
- Changed `flatMap()` type signature to preserve the original error type
  - Before: `@return Result<T1, E1>`
  - After: `@return Result<T1, E|E1>`
- Changed `recover()` type signature to allow a different recovery success type and return `never` as the error type
  - Before: `@param callable(E): T $fn` / `@return Result<T, E>`
  - After: `@param callable(E): T1 $fn` / `@return Result<T|T1, never>`
- Changed `recoverWith()` type signature to allow a different recovery success type
  - Before: `@param callable(E): Result<T, E1> $fn` / `@return Result<T, E1>`
  - After: `@param callable(E): Result<T1, E1> $fn` / `@return Result<T|T1, E1>`
- Changed `flatten()` type signature to preserve nested success and error types instead of widening to `mixed`
  - Before: `@return Result<mixed, mixed>`
  - After: `@return Result<T, E>` unchanged, or `Result<TInner, E|EInner>` if the success value is a `Result<TInner, EInner>`
- Improved `Failure::get()` (non-Throwable errors) and `Success::getError()` exception messages by including the value's type

### Fixed
- Fixed `Result::binding()` hanging forever when a generator yields a non-Result value — it now throws `ResultException` instead
- Fixed `Result::binding()` throwing an unclear PHP error when the callable does not return a `Generator` — it now throws `ResultException` with a descriptive message

## [0.2.1] - 2026-02-06

### Fixed
- Fixed type definitions for `recover` and `recoverWith` in `Success` and `Failure` to align with abstract class signatures
  - Changed from `@template T2` to using `T` for consistent type preservation

## [0.2.0] - 2026-01-21

### Added
- `Result::binding()` for monad comprehension using generators (requires manual type annotations for yielded values)
- PHPStan type narrowing support for `isSuccess()` and `isFailure()` methods
- `tap()` and `tapError()` methods for side effects without modifying the Result
- `getOrNull()` method for extracting value as nullable
- `flatten()` method for flattening nested Results

### Changed
- Renamed `getOrThrow()` to `get()` for simpler API
- Renamed `getErrorOrThrow()` to `getError()` for simpler API
- Minimum PHP version lowered to 8.1 (tests still require PHP 8.2+)
- Changed `flatMap` type signature to allow callbacks returning Result with different error types
  - Before: `@param callable(T): Result<U, E> $fn` / `@return Result<U, E>`
  - After: `@param callable(T): Result<T1, E1> $fn` / `@return Result<T1, E1>`
- Changed `recover` type signature to preserve original T type
  - Before: `@param callable(E): T2 $fn` / `@return Result<T|T2, E>`
  - After: `@param callable(E): T $fn` / `@return Result<T, E>`
- Changed `recoverWith` type signature to preserve T but allow different error types (symmetric with `flatMap`)
  - Before: `@param callable(E): Result<T2, F> $fn` / `@return Result<T|T2, F>`
  - After: `@param callable(E): Result<T, E1> $fn` / `@return Result<T, E1>`

## [0.1.0] - 2026-01-19

### Added
- Type-safe Result type implementation (`Success<T, E>`, `Failure<T, E>`)
- PHPStan level max support
- Transformation methods: `map()`, `mapError()`, `flatMap()`, `fold()`, `recover()`, `recoverWith()`
- Value extraction methods: `getOrElse()`, `getOrThrow()`
- Error extraction methods: `getErrorOrElse()`, `getErrorOrThrow()`
- `ResultException` for unwrap operations (`getOrThrow()`, `getErrorOrThrow()`)
- Exception catching via `Result::catch()`
- PHPStan rule for match expression exhaustiveness check on Result types
