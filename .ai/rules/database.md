---
paths:
  - 'tests/Fixtures/database/**'
---

# Database

## Write fixtures in the older Laravel style
Define factories with `$factory->define()` and use them through the `factory()` helper, not factory classes. Name migration classes instead of returning anonymous ones, and declare foreign keys with `->foreign()->references()->on()`, not `foreignId()`.
