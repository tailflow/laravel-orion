---
paths:
  - 'src/Contracts/**'
---

# Contracts

## Keep drivers replaceable
Define each driver's contract in `src/Contracts` and its default implementation in `src/Drivers/Standard`. Bind it in `src/OrionServiceProvider.php` and in `tests/Fixtures/app/Providers/OrionServiceProvider.php`. The keys passed to `App::makeWith()` must match the constructor parameter names, because the container ignores keys that do not match.
