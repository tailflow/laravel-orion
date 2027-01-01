---
paths:
  - 'src/Http/Controllers/**'
  - 'src/Concerns/**'
---

# Controllers

- Configure behavior with a `public` method that returns an empty or default value, such as `alwaysIncludes(): array`. `model()` and `relation()` are abstract methods, not properties.
- Use a nullable `protected` property with a getter and a fluent setter for a replaceable class, as `$repository`, `getRepository()` and `setRepository()` do.
- Create drivers in the `BaseController` constructor with `App::makeWith()`. The array keys must match the parameter names of the driver's constructor, because the container ignores keys that do not match.
- To let a controller switch a feature off, add a `Disable{Feature}` trait with one property, `protected bool ${feature}Disabled = true;`, and check it with `property_exists()` where the feature runs.
- Read submitted attributes with `$this->retrieve($request, ...)`, which respects the `orion.use_validated` setting. Read query options and flags with `$request->input()`, `query()` or `boolean()`. Do not use `$request->get()`.
- Authorize with `$this->authorize($this->resolveAbility('update'), $entity)`. Get the user from `resolveUser()`. Call `Gate` directly only to leave out models the user may not see, as `authorizePivotResources()` does.
