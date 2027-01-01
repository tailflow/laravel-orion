---
paths:
  - 'src/Drivers/**'
  - 'src/Contracts/**'
---

# Drivers

- Each driver has a contract in `src/Contracts` and a default implementation in `src/Drivers/Standard`. Bind a new one in `src/OrionServiceProvider.php` and in `tests/Fixtures/app/Providers/OrionServiceProvider.php`.
- Applications write their own drivers. Adding a method to a contract, or renaming a constructor parameter, breaks them. Use the existing contract methods or a protected method in the driver. If neither works, ask.
- Validate request parameters in `ParamsValidator` with `Validator::make(...)->validate()`, which returns a 422 response. `QueryBuilder` calls the validator first and then applies the parameters.
- Resolve a relation named in a request through `RelationsResolver`.
- Qualify column names with `getQualifiedFieldName()` or `getQualifiedRelationFieldName()`, so that joins do not make them ambiguous.
- A field name can be a nested relation (`user.roles.name`), a JSON field (`options->key`), a pivot field (`pivot.field`), a field of a polymorphic relation, or match a wildcard (`user.*`). Filters support all of them, while sorting and search support fewer. Check what your change does with each.
- `RelationController` uses two query builders. The one from `getQueryBuilder()` loads the parent in intermediate mode, which skips request parameters. The one from `getResourceQueryBuilder()` applies them to the relation.

## Adding a query feature

Query string parameters are short and comma-separated, such as `include`, `append` and `with_count`. Request body parameters are plural lists of descriptors, such as `includes` and `aggregates`. To add one:

1. Add a whitelist method to `BaseController` and pass it to the driver in the constructor.
2. Validate it in a `validate*()` method of `ParamsValidator`.
3. Apply it in an `apply*ToQuery()` method of `QueryBuilder`, called from `buildQuery()`.
4. Describe it in `QueryParametersBuilder`, or in a builder in `Specs/Builders/Partials/RequestBody/Search` that `SearchRequest` uses.
5. Add a unit test for the driver and a feature test for the request.
