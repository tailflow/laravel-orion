---
paths:
  - 'src/Concerns/**'
---

# Concerns

## Wrap operations that change data in a transaction
The public method only starts, commits or rolls back the transaction and calls a protected `run{Operation}Operation()`. Inside it, call the `before*`, `perform*` and `after*` methods, and return the hook result early when `hookResponds()` is true.

## Add a new operation everywhere it is needed
A new operation also needs a route in the matching registrar in `src/Http/Routing` and an `{Operation}OperationBuilder` in `src/Specs/Builders/Operations` that `PathsBuilder` lists. When you change a standard operation trait, make the same change in its relation counterpart.

## Turn controller features off with a Disable trait
Give a controller feature that can be switched off a `Disable{Feature}` trait that declares one protected `${feature}Disabled = true` property, and check for that property where the feature runs.
