<laravel-boost-guidelines>
=== .ai/orion rules ===

# Laravel Orion

This repository is the `tailflow/laravel-orion` Composer package, not a Laravel application. Where another guideline or skill says "application", or conflicts with this section, follow this section.

Applications extend Orion's controllers, hooks, drivers and repositories. Treat every `public` and `protected` method in `src/` as public API.

## Before You Write Code

- Find the class in "Where Code Goes" that owns the subject, and add a method there. If the table has no owner for it, ask before you create a class, a directory or an abstraction.
- Open the closest existing feature and copy its method names, signatures, step order and tests. For a relation operation that is another relation operation, not the standard one.
- Do not add helper, utility, service, manager or action classes, global functions, or static utility methods. Do not add classes to `src/Helpers`: nothing in the package uses `ArrayHelper`, and the former `RequestHelper` became protected driver methods.
- Do not add a config key, controller property or method parameter unless the task needs it.
- Make the smallest change that does the task. Extend the method that already runs at that point before you add one. If you need more than two or three new methods, look for a simpler design first.
- Use what Eloquent, PHP types and the existing drivers already tell you. Do not read source code or docblocks at runtime, and do not run extra queries, to guess what a model supports.
- Fix only what the task asks for. Report other bugs and inconsistencies instead of changing them.

## Where Code Goes

| Subject | Owner |
| --- | --- |
| What a controller allows, such as `filterableBy()` or `includes()` | A method on `Http\Controllers\BaseController` |
| Steps of an operation and its hooks | The `Handles*Operations` trait in `src/Concerns` for that operation |
| Validating filters, sort, search, scopes, includes and aggregates | `Drivers\Standard\ParamsValidator` |
| Checking one field against a whitelist | A rule in `src/Http/Rules` |
| Turning request parameters into Eloquent constraints | `Drivers\Standard\QueryBuilder` |
| Parsing, resolving and hiding relations | `Drivers\Standard\RelationsResolver` |
| Appended attributes | `Drivers\Standard\AppendsResolver` |
| Searchable fields and search strategy | `Drivers\Standard\SearchBuilder` |
| Page size and its limit | `Drivers\Standard\Paginator` |
| Reading keys from route parameters | `Drivers\Standard\KeyResolver` |
| Finding and binding request, resource, policy and repository classes | `Drivers\Standard\ComponentsResolver` |
| Validation rules and messages for the request body of each operation | `Http\Requests\Request` |
| Saving, updating, deleting and restoring a model | `Repositories\BaseRepository` |
| Building the JSON response | `Concerns\BuildsResponses` |
| Routes | A registrar in `src/Http/Routing` |
| Registering a resource | `Orion`, used through `Facades\Orion` |
| OpenAPI output | `src/Specs/Builders` for building and `src/ValueObjects/Specs` for data |
| Assertions that applications also use | `src/Testing` |

Name a trait in `src/Concerns` by what it does: `Handles*` for operations and flows, `InteractsWith*` for small shared checks, `Builds*` for output, `Extends*` for resources, and `Disable*` for switching a feature off.

## Supported Versions

- Code in `src/` must run on PHP 8.0 and up with Laravel 8 through 13. The installed versions, and the documentation `search-docs` returns, are newer than the oldest supported ones.
- Do not use syntax that PHP 8.0 cannot parse in `src/`, such as enums, readonly properties, intersection types, the `never` return type, or first-class callable syntax.
- Before you use a Laravel API in `src/`, confirm that it exists in Laravel 8. When versions differ, branch inline with `(float) app()->version() >= 8.0`. Use `version_compare()` for a minor version of 10 or higher, because `12.23` is less than `12.9` as a float.

## Running Tests

- A plain `composer update` installs a PHPUnit version that cannot run this suite. Amp's `.agents/setup` installs PHPUnit 11 instead. With PHPUnit 11, run `DB_CONNECTION=sqlite DB_DATABASE=:memory: vendor/bin/phpunit` in the repository.
- SQL differs between databases. When you change `QueryBuilder`, also run the suite on MySQL and PostgreSQL.
- Run `docker/run-cell.sh 8.4 '^13.0' sqlite` to run the suite in a container. The arguments are the PHP version, the Laravel constraint, and `sqlite`, `mysql` or `pgsql`.
- `docker/run-cell.sh` cannot run PHP 8.0, because its image no longer builds, or `pgsql`, because `docker/Dockerfile` does not install `pdo_pgsql`. CI covers both.
- Without Docker, run `LARAVEL_VERSION=^13.0 DATABASE=sqlite bash docker/test.sh`. This removes Boost and edits `composer.json` and `phpunit.xml.dist`, so run it in a copy of the repository.

## Compatibility and Delivery

- These changes break applications: a new or removed contract method, a changed signature or name of a `public` or `protected` method, a renamed driver constructor parameter, a different hook order, a changed default, and a changed response. Ask before you make one, and mark the commit as breaking.
- Do not change the version constraints or dependencies in `composer.json` without approval.
- Use the `commit-messages` skill for commits.
- The user documentation is a separate repository, `tailflow/laravel-orion-docs`, in English, Japanese, Korean and Chinese. When users would notice a change, say which page needs an update. Hooks are in `05.hooks.md`, search is in `06.search.md`, and upgrade steps are in `00.prologue.md`.

## Tools

- There is no `artisan` file. Run `php vendor/bin/testbench` instead.
- Do not use `make:` commands. They write to `workbench/` or to Testbench's application in `vendor/`. Copy a neighboring file instead.
- The example application for tests is in `tests/Fixtures/app`, with migrations in `tests/Fixtures/database/migrations` and routes in `tests/Fixtures/routes/api.php`.
- Boost's database tools read a separate SQLite database with the fixture schema and no rows. Run `composer boost` again after you change a fixture migration.
- Boost's `get-absolute-url` returns an address that nothing serves.
- `search-docs` covers Laravel, not Orion. For Orion's own behavior, read `src/` and https://orion.tailflow.org.

## Changing This Guidance

- This file holds what applies to the whole package. Rules for one folder are in `.ai/rules`, and `.ai/rules/index.md` lists which files apply to which paths. Keep each rule in one place only.
- `AGENTS.md` is committed but generated. Do not edit it by hand.
- After you change `.ai/guidelines`, run `php vendor/bin/testbench boost:update --no-discover` and commit `AGENTS.md` together with the change. If `boost.json` does not exist, run `composer boost` first.
- After you add or remove a file in `.ai/rules`, or change its `paths`, run `php vendor/bin/testbench boost:index-rules` and commit `.ai/rules/index.md` too.
- Boost writes your PHP version into `AGENTS.md`. Do not commit a change to that line alone.

## Before You Finish

- Every new class has an owner in "Where Code Goes" and a neighbor that looks like it.
- The standard, batch and relation variants still match.
- Routes, `Http\Requests\Request` and the specifications include the change.
- Contracts and protected signatures are unchanged, or you asked.
- The diff contains no new helper, comment, reformatting or unrelated fix, and no method or test that the task works without.

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php vendor/bin/testbench route:list`). Use `php vendor/bin/testbench list` to discover available commands and `php vendor/bin/testbench [command] --help` to check parameters.
- Inspect routes with `php vendor/bin/testbench route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php vendor/bin/testbench config:show app.name`, `php vendor/bin/testbench config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php vendor/bin/testbench tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php vendor/bin/testbench tinker --execute 'User::where("active", true)->count();'`

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

</laravel-boost-guidelines>
