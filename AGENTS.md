# AGENTS.md

This file provides guidance to AI coding agents (Claude Code, Codex, Cursor, …) when working with code in this repository. It is the single source of truth — `CLAUDE.md` only imports it (`@AGENTS.md`), so edit guidance here.

## What this is

`pixelfederation/circuit-breaker-bundle` — a public (BSD-3-Clause) Symfony bundle implementing the circuit breaker pattern (inspired by Java's Hystrix) on top of [Ganesha](https://github.com/ackintosh/ganesha). Services implementing `CircuitBrokenService` and marked with the `#[CircuitBreakerService]` / `#[CircuitBreaker]` attributes are decorated with generated proxies (ProxyManager LTS) that route method calls through the circuit breaker and call the configured fallback methods. Supports PHP 8.5/8.6 and Symfony 8.1/8.2. Packages come from Packagist. The bundle is public, so don't add private Composer repositories to `composer.json`.

## Development environment

All tooling runs inside Docker containers defined in `docker-compose.yml`, built from `docker/php/Dockerfile` (the repo is mounted at `/srv/www`):

- `circuit-breaker-bundle-php85` (PHP 8.5 CLI), `circuit-breaker-bundle-php86` (PHP 8.6 CLI), `circuit-breaker-bundle-php-min` (= php85, used by the GrumPHP git hooks via `bin/grumphp_hooks/exec`, which starts it with `docker compose up -d --no-recreate` and runs `docker compose exec -T -u www-data`)

```bash
docker compose up -d
docker exec -u www-data circuit-breaker-bundle-php85 composer install
docker exec -u www-data circuit-breaker-bundle-php85 vendor/bin/phpunit
docker exec -u www-data circuit-breaker-bundle-php85 vendor/bin/phpunit --filter CircuitBreakerTest
docker exec -u www-data circuit-breaker-bundle-php85 vendor/bin/grumphp run --testsuite=php8.5 </dev/null    # full QA
```

Always use `-u www-data`. The image gives it the host user's UID/GID from the `USER_ID`/`USER_GROUP_ID` build args (default 1000, see `.env.dist`). `bin/grumphp_hooks/exec` detects them with `id -u`/`id -g`. For a manual build use `USER_ID=$(id -u) USER_GROUP_ID=$(id -g) docker compose build`, or copy `.env.dist` to `.env` (git-ignored) and set them there. `docker exec` runs as root by default. Root-owned files in `vendor/`, `tests/var/`, the tool caches or the container's `/tmp/phpstan` then break the git hooks, which run as `www-data`. Example failure: PHPStan `Unable to create file '/tmp/phpstan/cache/...lock'`. To fix it, `chown` the files back to the host user and remove the container's `/tmp/phpstan`. After changing the Dockerfile or the host UID/GID, rebuild with `docker compose build` and recreate the containers (`docker compose up -d --force-recreate`). Otherwise `php-min` keeps running its old image and the git hooks fail.

The Dockerfile installs APCu (the Ganesha storage used by the bundle and the functional tests, with `apc.enable_cli=1`) with PIE (pinned `PIE_VERSION` + `PIE_SHA256`), because the PHP 8.6 images no longer ship `pecl`. It also builds `mbstring`, which the 8.6 images no longer include. `APCU_VERSION` is `5.1.28`. APCu 5.1.28 doesn't compile on PHP 8.6, so `docker-compose.yml` pins the php86 container to an APCu `master` commit. Switch it to a release as soon as one supports PHP 8.6. Xdebug is not installed.

In sandboxed agent environments (e.g. the Claude Code sandbox) `docker` — and sometimes even plain shell commands — fail with `apply-seccomp: ... Permission denied`; run them with the sandbox disabled.

## QA / CI

`.github/workflows/php.yml` runs the GrumPHP suite on every supported PHP version (8.5, 8.6) against every supported Symfony minor (matrix `8.1.*`, `8.2.*`, installed via `SYMFONY_REQUIRE`). Keep the matrix in sync with the supported versions. Dependabot (`.github/dependabot.yml`) PRs are auto-approved and auto-merged after the build passes.

`composer.json` must always have `extra.symfony.require` set to the **lowest** supported Symfony version (currently `8.1.*`, see README › Development). When you add support for a new Symfony minor, leave it unchanged. Test the newer versions with `docker exec -u www-data -e SYMFONY_REQUIRE='8.2.*' circuit-breaker-bundle-php85 composer update 'symfony/*' -W` instead, then switch back to `8.1.*` the same way. Run the suite in both containers (`--testsuite=php8.5` in php85, `--testsuite=php8.6` in php86; both suites run the same tasks) against every supported Symfony minor. phpcs `testVersion`, the phpparser `php_version` and `phpversion` stay at the lowest supported PHP version (8.5).

Project-specific parts of the QA configuration:
- PHPUnit has a single `default` suite over `tests/` (`tests/Unit`, `tests/Functional`).
- phpcs checks `config/`, `src/` and `tests/` with the `PixelFederation\CircuitBreakerBundle` root namespaces and excludes the generated `reference.php`.
- Psalm checks `src/`.
- PHPStan checks `src/` and `tests/` and skips `tests/var/`.
- `.gitignore` ignores `tests/var/` and the generated `reference.php`/`schema.json` in `tests/Functional/app/config/`.
- php-cs-fixer skips `tests/`, which phpcs still checks.
- `.gitattributes` has `export-ignore` for every dev-only root file and directory, e.g. `/bin`, `/docker`, `/CLAUDE.md` and `/symfony.lock`. The dist archive contains only `src/`, `config/` (the bundle's `services.php`), `composer.json`, `LICENSE`, `README.md` and `CHANGELOG.md`. Add every new dev-only root file there and check it with `git archive HEAD | tar -t`.

PHPUnit is strict:
- `requireCoverageMetadata` means every test class needs `#[CoversClass(...)]`. Unit tests cover the tested class. Functional tests cover the bundle, its extension, `Configuration` and `CircuitBrokenServiceProxyGeneratorPass`, plus the classes they exercise.
- `failOnRisky`, `failOnWarning`, `failOnDeprecation` and `ignoreSuppressionOfDeprecations` mean direct deprecations, including `@trigger_error` ones from Symfony, fail the run.
- `ignoreIndirectDeprecations="true"` still hides deprecations triggered only inside `vendor/`. When bumping Symfony or other dependencies, check those with a temporary copy of the config at the repo root, because relative paths must resolve from there. In that copy set `ignoreIndirectDeprecations="false"`, then run `vendor/bin/phpunit -c <copy> --display-deprecations --colors=never` and delete the copy.

`phpunit.dist.xml` sets `APP_DEBUG=0`, as recommended by the [Symfony testing docs](https://symfony.com/doc/current/testing.html#set-up-your-test-environment). `Tests\Functional\TestCase::createKernel()` reads it like `KernelTestCase` does. Without debug, the kernel never checks whether the cached container is fresh. A stale cache would hide bundle changes, or break the tests after switching the Symfony version. `tests/bootstrap.php` therefore removes `tests/var/cache/test` before every run, following the snippet in those docs. `AppKernel` only points its cache dir to `tests/var/cache/test/<test case>/<root config>/<env>` (one dir per root config, so test cases with several configs never share a container) and its log dir to `tests/var/log`. Don't remove that step, and don't move cache handling into the kernel or the test case.

`grumphp run` only checks files known to git — **new untracked files are skipped** by phpcs, php-cs-fixer and PHPStan (Psalm and PHPUnit still see them). Before committing new files, `git add` them first or run the tools directly: `vendor/bin/phpcs --standard=phpcs.dist.xml`, `vendor/bin/php-cs-fixer check`, `vendor/bin/phpstan analyse` (paths and level come from `phpstan.dist.neon`).

GrumPHP uses `phpro/grumphp`, not the shim, because the `phpstan_extended`/`xmllint_extended` tasks are loaded by `PixelFederation\CodingStandards\GrumPHP\ExtensionLoader`. Tasks run in priority waves, and higher priority runs first: 100 = lint (composer, json/xml/yaml, phpcs, php-cs-fixer, phplint, phpparser, phpversion), 10 = static analysis (PHPStan, Psalm), 1 = PHPUnit. Only tasks relevant to this bundle are configured: there is no twigcs (no templates) and no semgrep (not in the Docker image). The git hooks run every configured task, `--testsuite=php8.5` leaves out `composer`/`composer_normalize`, because CI has no `composer.lock`. `stop_on_failure` comes from `GRUMPHP_STOP_ON_FAILURE`, which defaults to `false`, so `grumphp run` reports every failing task. The git hooks set it to `true`, so they stop after the first failing wave. The commit-msg hook (`git_commit_message`) enforces Conventional Commits. Use `type: subject` or `type!: subject` for breaking changes, with types build/chore/ci/docs/feat/fix/perf/refactor/revert/style/test. Git's default `Revert "..."` subject is rejected, so reword it to `revert: ...`. After changing `git_hook_variables`, reinstall the hooks with `docker exec -u www-data circuit-breaker-bundle-php-min vendor/bin/grumphp git:init`.

The GrumPHP suite (`grumphp.yaml`) runs: phpcs (`phpcs.dist.xml`, PixelFederation coding standard 6.x incl. Slevomat, PHP 8.5 `non-ddd` ruleset), php-cs-fixer, phplint, phpparser, phpversion, PHPStan (level max), Psalm 7, PHPUnit, JSON/YAML lint, and XML lint with schema validation. For schema validation, `psalm.dist.xml` points at `https://psalm.dev/schema/config`, because there is no `vendor/vimeo/psalm` with `psalm/phar`. The phpparser task enforces, also in `tests/`:
- `declare(strict_types=1);` in every file
- no `else`/`elseif` (use early returns)
- no `exit`, `var_dump`, `dd`, `dump`

The phpparser `forbidden_class_method_calls` visitor crashes (`Object of class PhpParser\Node\Expr\Variable could not be converted to string`) on dynamic method calls like `$object->{$method}()`. Call them as a callable instead (`[$object, $method](...$arguments)`).

Code style conventions visible throughout: `final` / `final readonly` classes, `#[Override]` on overridden/implemented methods, constructor property promotion. phpcs requires a class whose properties are all readonly to be a `readonly class`. Classes the bundle proxies (circuit broken services, e.g. `TestServiceWithAttributes`) must not be `final`; they carry `phpcs:disable`/`phpcs:enable` for `PixelFederationCodingStandard.Classes.RequireAbstractOrFinal` around the class declaration (a `phpcs:ignore` would only cover the attribute line). Don't run `phpcbf` blindly on such classes, it makes them `final`.

Psalm 7 doesn't count calls made by the container, so a class whose public method only the container calls (e.g. the `Instantiator::newInstance()` factory) and everything it uses is reported as `UnusedMethod`/`UnusedProperty`. Fix it by marking the class `@psalm-api`, not with `@psalm-suppress`.

## Architecture

- `src/Annotation/` — the `#[CircuitBreakerService]` (class level: `serviceName`, `defaultFallback`, `ignoreExceptions`) and `#[CircuitBreaker]` (method level: `fallbackMethod`, `ignoreExceptions`) attributes. The namespace name is historical, Doctrine annotations are not supported since 5.0.0.
- `AttributeMetadataReader` (`MetadataReader`) reads the attributes; `ReflectionMethodExtractor` (`MethodExtractor`, decorated by `CachedMethodExtractor`, which caches `ServicesMethods` in a chain of an array and a filesystem cache pool) builds `ServicesMethods` → `ServiceMethods` → `ServiceMethod` plus `CircuitBreakerConfiguration` for every circuit broken service class.
- `Generator` (an `AccessInterceptorValueHolderFactory`) generates ProxyManager access interceptor value holder proxies into `%kernel.cache_dir%/pixelfederation/cicruit_breaker` (sic); `Instantiator::newInstance()` creates the proxy for a service instance and wires prefix interceptors that run the method through `CircuitBreaker::run()` with the chained fallbacks (fallbacks can have their own fallbacks; variadic arguments are supported).
- `src/Bridge/Ganesha/GaneshaCircuitBreaker.php` — the `CircuitBreaker` implementation; Ganesha uses the rate strategy with the APCu storage (`config/services.php`).
- `src/Bridge/Symfony/` — bundle integration:
  - `PixelFederationCircuitBreakerBundle` registers `CircuitBrokenServiceProxyGeneratorPass`.
  - `DependencyInjection/PixelFederationCircuitBreakerExtension.php` loads `config/services.php` (repo root, shipped in the dist archive) and auto-tags services implementing `CircuitBrokenService` with `pixel_federation_circuit_breaker.circuit_broken_service`. `Configuration` has no options.
  - `DependencyInjection/CompilerPass/CircuitBrokenServiceProxyGeneratorPass.php` decorates every tagged service with a proxy created by `Instantiator` (fails for `final` classes) and passes the service classes to `ReflectionMethodExtractor`.
  - `Command/GenerateCircuitBrokenProxiesCacheWarmer` (optional warmer, creates the proxy dir and generates the proxies) and `GenerateCircuitBrokenProxiesCacheClearer` (prunes the cache and removes the proxy dir).

Tests: `tests/Unit/` test single classes. `tests/Functional/` boot `app/AppKernel` per test case (`getTestCase()` = a directory in `tests/Functional/app/` with `configs/*.yaml` root configs). `CircuitBreakerTest` clears APCu, runs `cache:clear`/`cache:warmup` via `KernelTestCase::runCommand()` and checks the called methods of `TestServiceWithAttributes` and the failures recorded by `GaneshaSpy` (decorates the Ganesha service).

## Releases

`CHANGELOG.md` ([Keep a Changelog](https://keepachangelog.com/en/1.1.0/) format: changes go under `## [Unreleased]` in `Added`/`Changed`/`Deprecated`/`Removed`/`Fixed`/`Security`; on release rename it to `## [x.y.z] - YYYY-MM-DD` and update the compare links at the bottom) and the per-major-version migration guides in `README.md` — update them when changing public API, supported PHP/Symfony versions, or behaviour. Dropping a supported PHP version is a major release, e.g. dropping PHP 8.4 (together with Symfony 7.4/8.0) was released as 6.0.0 with a v5→v6 migration guide.
