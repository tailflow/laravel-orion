<laravel-boost-guidelines>
=== .ai/orion rules ===

# Laravel Orion

This repository is the `tailflow/laravel-orion` Composer package, not a Laravel application. Where another guideline or skill says "application", or conflicts with this section, follow this section.

Applications extend Orion's controllers, hooks, drivers and repositories. Treat every `public` and `protected` method in `src/` as public API.

## Before You Write Code

- Find the class in "Where Code Goes" that owns the subject, and add a method there. If the table has no owner for it, ask before you create a class, a directory or an abstraction.
- Open the closest existing feature and copy its method names, signatures, step order and tests. For a relation operation that is another relation operation, not the standard one.
- Do not add helper, utility, service, manager or action classes, global functions, or static utility methods. Put the code in a protected method of the class that owns the subject.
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
| Saving, updating, deleting and restoring a model, and writing pivot rows | `Repositories\BaseRepository` |
| Building the JSON response | `Concerns\BuildsResponses` |
| Routes | A registrar in `src/Http/Routing` |
| Registering a resource | `Orion`, used through `Facades\Orion` |
| OpenAPI output | `src/Specs/Builders` for building and `src/ValueObjects/Specs` for data |
| Assertions that applications also use | `src/Testing` |

Name a trait in `src/Concerns` by what it does: `Handles*` for operations and flows, `InteractsWith*` for small shared checks, `Builds*` for output, `Extends*` for resources, and `Disable*` for switching a feature off.

## Supported Versions

- Code in `src/` must run on PHP 8.2 and up with Laravel 12.23 through 13. The installed versions, and the documentation `search-docs` returns, are newer than the oldest supported ones.
- Do not use syntax that PHP 8.2 cannot parse in `src/`, such as typed class constants.
- Before you use a Laravel API in `src/`, confirm that it exists in Laravel 12.23. When versions differ, branch inline with `version_compare(app()->version(), '13.0.0', '>=')`. Do not compare versions as floats, because `12.23` is less than `12.9` as a float.

## Working on `main`

- `main` holds 2.x and `next` holds 3.0. Never merge or rebase `next` into `main`. Make a fix that both need as a separate commit on each branch.
- This guidance applies to `main` too, but the files are only on `next`. After you switch to `main`, read a rule file with `git show origin/next:.ai/rules/tests.md`.
- Code on `main` must run on PHP 7.3 and up with Laravel 8 through 13. Where `main` differs from this guidance, such as having no repositories, follow the code on `main`.
- The `vendor` directory installed on `next` also runs the tests on `main`.

## Running Tests

- Run `DB_CONNECTION=sqlite DB_DATABASE=:memory: vendor/bin/phpunit` in the repository. The suite needs PHPUnit 11, because PHPUnit 12 ignores `/** @test */`.
- While you work, run only the tests your change affects, such as `vendor/bin/phpunit --filter StandardIndexSortingOperationsTest` with the same variables.
- Run the full suite once, when the change is ready to push. Save its output to a file and read failures from there. Run it again only if the code changed after that. CI covers the other PHP, Laravel and database versions.
- SQL differs between databases. When you change `QueryBuilder`, also run the suite once on MySQL and PostgreSQL.
- Run `docker/run-cell.sh 8.4 '^13.0' sqlite` to run the suite in a container. The arguments are the PHP version, the Laravel constraint, and `sqlite`, `mysql` or `pgsql`. Add a version to test another database release, such as `pgsql:18.7`.
- Without Docker, run `LARAVEL_VERSION=^13.0 DATABASE=sqlite bash docker/test.sh`. This updates `vendor`, so run it in a copy of the repository.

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

- Every changed file follows its rules in `.ai/rules` and looks like its closest neighbor.
- Every new class has an owner in "Where Code Goes" and a neighbor that looks like it.
- The standard, batch and relation variants still match.
- Routes, `Http\Requests\Request` and the specifications include the change.
- Contracts and protected signatures are unchanged, or you asked.
- The diff contains no new helper, comment, reformatting or unrelated fix, and no method or test that the task works without.
- Your report to the maintainer is in plain language. It says what an application sees, with an example request, before it names classes. When the maintainer must do something, it lists the steps in order.

=== foundation rules ===

- This is a Laravel application on PHP 8.4. Use the APIs of each package's installed major version.
- Do not add base folders, change dependencies, or create documentation files without approval.

=== boost rules ===

- Use `search-docs` before changes that depend on Laravel ecosystem APIs (not copy-only edits), and reuse results already in context. Use several broad topic queries without package names.
- If `.ai/rules` exists, you MUST read @.ai/rules/index.md, every rule file matching the paths in scope, and `grep -rin` hits in `.ai/rules` before planning or editing.
- Run Artisan commands as `php vendor/bin/testbench <command> --no-interaction`.
- Do not create records with tinker without approval.

=== tests rules ===

- Add or update tests for behavior changes (not copy or styling) covering the change and its failure modes, and run them.

</laravel-boost-guidelines>
