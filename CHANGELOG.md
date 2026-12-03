# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).
Upgrade instructions for major versions are in the [migration guides](README.md#migration-guides).

## [Unreleased]

## [6.0.0] - 2026-12-03

See the [migration guide from v5 to v6](README.md#migration-from-v5-to-v6).

### Added

- Support for PHP 8.6.
- Support for Symfony 8.2.
- `extra.symfony.require` in `composer.json`, set to the lowest supported Symfony version (`8.1.*`).

### Changed

- `CircuitBreaker`, `CircuitBreakerService`, `GaneshaCircuitBreaker`, `GenerateCircuitBrokenProxiesCacheClearer`,
  `GenerateCircuitBrokenProxiesCacheWarmer`, `CachedMethodExtractor`, `CircuitBreakerConfiguration`,
  `ReflectionMethodExtractor`, `ServiceMethod` and `ServiceMethods` are now `readonly` classes.
- phpcs now uses the PHP 8.5 ruleset of `pixelfederation/coding-standards` and also checks `config/` and `tests/`.
- Updated `pixelfederation/coding-standards` to 6.4 and Psalm to 7.24.
- Reworked GrumPHP configuration (`grumphp.yml` renamed to `grumphp.yaml`, `phpro/grumphp-shim` replaced by
  `phpro/grumphp`):
  - tasks run in priority waves (lint → static analysis → tests),
  - the git hooks run through `bin/grumphp_hooks/exec` (`docker compose exec`) and stop after the first failing wave,
  - the commit-msg hook enforces Conventional Commits,
  - PHPStan, phpcs and the phpparser checks now also cover `tests/`.
- Reworked PHPUnit (`phpunit.xml` renamed to `phpunit.dist.xml`), phpcs (`phpcs.dist.xml`), php-cs-fixer
  (`.php-cs-fixer.dist.php`), PHPStan (`phpstan.dist.neon`), Psalm (`psalm.dist.xml`) and `.gitignore` configuration,
  added `.gitattributes`. The dist archive now contains only `src/`, `config/`, `composer.json`, `LICENSE`, `README.md`
  and `CHANGELOG.md`. PHPUnit now fails on deprecations and requires `#[CoversClass]` on every test.
- The functional test kernel runs with `APP_DEBUG=0` and keeps its cache in `tests/var/cache/test`, which
  `tests/bootstrap.php` removes before every test run.
- The CI workflow runs on PHP 8.5 and 8.6 against Symfony 8.1 and 8.2.
- The development Docker image is based on the PHP CLI image, installs APCu with a pinned PIE instead of pecl, and its
  `www-data` user has the host user's UID/GID (`USER_ID`/`USER_GROUP_ID` build args, detected by the git hooks,
  default 1000).
- The README examples use PHP attributes only, Doctrine annotations are no longer supported since 5.0.0.

### Removed

- Support for PHP 8.4, the bundle now requires PHP 8.5.
- Support for Symfony 7.4 and 8.0, the bundle now requires Symfony 8.1 or newer.
- The `php84` development container (replaced by `php86`).
- `symfony/yaml` from the runtime dependencies (moved to `require-dev`), the bundle doesn't use it. Require it in
  your application if you load YAML configuration.
- Composer scripts (`grumphp8.4`, `phpcs`, `lic-check`, …) and the unused `.allowed-licenses` file.

## [5.1.1] - 2026-11-30

### Fixed

- The proxy cache warmer creates the proxy cache directory before generating the proxies, so `cache:warmup` no longer
  fails right after the cache clearer removed it.

## [5.1.0] - 2026-08-03

### Added

- Support for Symfony 8.1.

## [5.0.2] - 2026-02-09

### Fixed

- `symfony/yaml` requirement, it allows `^7.4 || ^8.0` instead of only `8.0.*`.

## [5.0.1] - 2026-02-05

### Fixed

- Composer dependencies: `friendsofphp/proxy-manager-lts` replaces `symfony/proxy-manager-bridge`, which doesn't support
  Symfony 7.4 and 8.0.

## [5.0.0] - 2026-02-03

### Added

- Support for Symfony 7.4 and 8.0.

### Removed

- Support for PHP 8.3, the bundle requires PHP 8.4.
- Support for Symfony 7.3.
- Support for Doctrine annotations (`doctrine/annotations`), use the `#[CircuitBreakerService]` and `#[CircuitBreaker]`
  attributes instead.

## [4.0.0] - 2025-11-04

### Changed

- The bundle requires PHP 8.3, Symfony 7.3 and Ganesha 4.
- The bundle requires `doctrine/annotations` 2.

### Removed

- Support for PHP 8.2.
- Support for Symfony 6.4, 7.1 and 7.2.
- Support for Ganesha 2 and 3.

## [3.0.0] - 2024-12-05

### Changed

- The bundle requires PHP 8.2 and Symfony 6.4 or 7.1+.

### Removed

- Support for PHP 8.1.
- Support for Symfony 5.4, 6.2 and 6.3.

## [2.0.1] - 2024-05-07

### Fixed

- Doctrine deprecations.

## [2.0.0] - 2023-07-10

### Added

- Support for PHP 8 attributes (`#[CircuitBreakerService]`, `#[CircuitBreaker]`).
- Support for Ganesha 3.

### Changed

- The bundle requires PHP 8.1 and Symfony 5.4 or 6.2+.
- The service configuration was converted from `services.yaml` to `services.php`.

### Removed

- Support for PHP 8.0 and lower.
- The direct `ocramius/proxy-manager` and `psr/simple-cache` dependencies.

## [1.2.2] - 2023-03-14

### Added

- Support for `doctrine/annotations` 2.

## [1.2.1] - 2022-07-29

### Added

- Support for variadic arguments in methods of circuit broken services.

### Changed

- The bundle requires Symfony 5.4 or 6.

## [1.2.0] - 2022-04-11

### Added

- Support for PHP 8.1.
- Support for Symfony 6.

## [1.1.0] - 2021-12-15

### Added

- Support for PHP 8.

## [1.0.1] - 2021-11-17

### Removed

- The internal Satis Composer repository from `composer.json`.

## [1.0.0] - 2021-09-09

### Added

- Initial release: circuit breaking of services marked with Doctrine annotations, backed by Ganesha.

[Unreleased]: https://github.com/pixelfederation/circuit-breaker-bundle/compare/6.0.0...HEAD
[6.0.0]: https://github.com/pixelfederation/circuit-breaker-bundle/compare/5.1.1...6.0.0
[5.1.1]: https://github.com/pixelfederation/circuit-breaker-bundle/compare/5.1.0...5.1.1
[5.1.0]: https://github.com/pixelfederation/circuit-breaker-bundle/compare/5.0.2...5.1.0
[5.0.2]: https://github.com/pixelfederation/circuit-breaker-bundle/compare/5.0.1...5.0.2
[5.0.1]: https://github.com/pixelfederation/circuit-breaker-bundle/compare/5.0.0...5.0.1
[5.0.0]: https://github.com/pixelfederation/circuit-breaker-bundle/compare/4.0.0...5.0.0
[4.0.0]: https://github.com/pixelfederation/circuit-breaker-bundle/compare/3.0.0...4.0.0
[3.0.0]: https://github.com/pixelfederation/circuit-breaker-bundle/compare/2.0.1...3.0.0
[2.0.1]: https://github.com/pixelfederation/circuit-breaker-bundle/compare/2.0.0...2.0.1
[2.0.0]: https://github.com/pixelfederation/circuit-breaker-bundle/compare/1.2.2...2.0.0
[1.2.2]: https://github.com/pixelfederation/circuit-breaker-bundle/compare/1.2.1...1.2.2
[1.2.1]: https://github.com/pixelfederation/circuit-breaker-bundle/compare/1.2.0...1.2.1
[1.2.0]: https://github.com/pixelfederation/circuit-breaker-bundle/compare/1.1.0...1.2.0
[1.1.0]: https://github.com/pixelfederation/circuit-breaker-bundle/compare/1.0.1...1.1.0
[1.0.1]: https://github.com/pixelfederation/circuit-breaker-bundle/compare/1.0.0...1.0.1
[1.0.0]: https://github.com/pixelfederation/circuit-breaker-bundle/releases/tag/1.0.0
