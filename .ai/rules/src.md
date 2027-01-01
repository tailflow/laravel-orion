---
paths:
  - 'src/**'
---

# Source code

## PHP style

- Start every file with `declare(strict_types=1);`.
- Write closures as `function () {}`, not arrow functions. Do not use constructor property promotion or the nullsafe operator.
- Type every property, parameter and return value that Laravel's own signatures allow. Use union types, such as `int|string $key`. When a value can be a `Builder` or a `Relation`, leave it untyped and document it with `@param Builder|Relation $query`, as `QueryBuilder` does.
- Use `protected` for new properties and methods. Do not use `final`. Older drivers keep constructor values in `private` properties. Leave those as they are.
- Give methods in controllers, concerns, drivers and registrars a docblock with one sentence, `@param`, `@return` and `@throws`. Contracts, value objects and repository hooks usually have none. Match the file.
- Do not add inline comments.
- Write conditions as `if (!$value)`, without a space after `!`. Put array items and long argument lists on separate lines with a trailing comma in arrays.
- Import classes with `use`. A driver has the same short name as its contract, so write `implements \Orion\Contracts\QueryBuilder`.
- There is no formatter or static analysis tool. Do not add one, and do not reformat lines you are not changing.

## Errors

- A client error is an exception that extends Symfony's `HttpException`, thrown with its status and a message in `__()`. See `MaxPaginationLimitExceededException`. Use `abort(404)` or `abort(409, ...)` for a missing or existing record.
- A developer error is an `InvalidArgumentException`, a `RuntimeException`, or an Orion exception such as `BindingException`. The message names the wrong value.
- Use an existing Orion or Laravel exception when one fits. Add a class only for a new kind of error, and keep its body empty like the others in `src/Exceptions`.
- Changing the status of an existing error response is a breaking change. Say so and ask.

## Configuration

- Settings live in `config/orion.php` with snake_case keys. Read them with `config('orion.section.key', $default)` where they are used.
- A new feature that could break an application is off by default. A security fix is always on and has no config key.
