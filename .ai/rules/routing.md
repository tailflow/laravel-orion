---
paths:
  - 'src/Http/Routing/**'
  - 'src/Orion.php'
---

# Routing

- Each relation type has a method on `Orion`, such as `hasManyResource()`, a registrar named `{Relation}RelationResourceRegistrar`, and a case in `HandlesRouteDiscovery`. Extend the closest registrar and leave the class empty when the routes are the same, as `MorphManyRelationResourceRegistrar` does.
- `restore` and `batchRestore` are off until `withSoftDeletes()` is called. Add other route options as fluent methods on `PendingResourceRegistration`.
- A controller receives route keys as `...$args` and reads them through `KeyResolver`. Do not add named route parameters to an operation method.
