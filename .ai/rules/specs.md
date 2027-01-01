---
paths:
  - 'src/Specs/**'
  - 'src/ValueObjects/Specs/**'
---

# Specifications

- A builder has one public `build()` method. Operation builders extend `OperationBuilder` or `RelationOperationBuilder`, start with `makeBaseOperation()`, set `summary`, and override `request()` and `responses()`.
- Value objects implement `Arrayable`. A subclass merges `parent::toArray()` with its own keys in `toArray()`.
- Create builders and controllers with `app()->make()` or `app()->makeWith()`.
- Output formats are a `Formatter` and a `Parser`, chosen in `BuildSpecsCommand`. Column types map to `*SchemaProperty` classes in `SchemaManager`.
- Any change to routes, request parameters or responses must also change the specifications.
