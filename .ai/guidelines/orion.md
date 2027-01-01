# Laravel Orion

This repository is the `tailflow/laravel-orion` Composer package, not a Laravel application. Where another guideline or skill says "application", or conflicts with this section, follow this section.

## Supported Versions

- Code in `src/` must run on PHP 8.0 and up with Laravel 8 through 13. The installed versions, and the documentation `search-docs` returns, are newer than the oldest supported ones.
- Do not use syntax that PHP 8.0 cannot parse in `src/`, such as enums, readonly properties, intersection types, the `never` return type, or first-class callable syntax.
- Before you use a Laravel API in `src/`, confirm that it exists in Laravel 8.
- Do not change the version constraints in `composer.json` without approval.

## Structure

- `src/` holds the package. `config/orion.php` is its published configuration.
- `tests/Fixtures/app` is the example application that the tests use, with its migrations in `tests/Fixtures/database/migrations` and routes in `tests/Fixtures/routes/api.php`.
- There is no `artisan` file. Run `php vendor/bin/testbench` instead.
- Do not use `make:` commands. They write to `workbench/` or to Testbench's application in `vendor/`. Copy the structure of a neighboring file instead.

## Boost Tools

- The database tools read a separate SQLite database with the fixture schema and no rows. Run `composer boost` again after you change a fixture migration.
- `get-absolute-url` returns an address that nothing serves.
- `search-docs` covers Laravel, not Orion. For Orion's own behavior, read `src/` and https://orion.tailflow.org.

## Tests

- A plain `composer update` installs a PHPUnit version that cannot run this suite. Amp's `.agents/setup` installs PHPUnit 11 instead. With PHPUnit 11, run `DB_CONNECTION=sqlite DB_DATABASE=:memory: vendor/bin/phpunit` in the repository.
- Run `docker/run-cell.sh 8.4 '^13.0' sqlite` to run the suite in a container. The arguments are the PHP version, the Laravel constraint, and `sqlite`, `mysql` or `pgsql`.
- Without Docker, run `LARAVEL_VERSION=^13.0 DATABASE=sqlite bash docker/test.sh`. This removes Boost and edits `composer.json` and `phpunit.xml.dist`, so run it in a copy of the repository.
