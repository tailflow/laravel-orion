---
paths:
  - 'src/**'
---

# Src

## Keep classes extensible
Use `protected`, not `private`, for properties and methods, and do not mark classes `final`. Applications extend these classes.

## Match the existing PHP style
Start files with `declare(strict_types=1);`. Write closures as `function () {}`, not arrow functions, and assign constructor properties in the constructor body instead of promoting them.

## Read request data with input() or query()
Use `$request->input()` or `$request->query()`, never `$request->get()`.
