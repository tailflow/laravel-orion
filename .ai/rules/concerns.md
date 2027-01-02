---
paths:
  - 'src/Concerns/**'
---

# Operations

A public operation method only resolves keys and handles the transaction. The work happens in a protected `run{Operation}Operation()`:

```php
public function update(Request $request, ...$args): Resource|Response
{
    $key = $this->keyResolver->resolveStandardOperationKey($request, $args);

    return $this->transaction(function () use ($request, $key) {
        return $this->runUpdateOperation($request, $key);
    });
}
```

`index`, `search` and `show` only read, so they have no transaction and no `run{Operation}Operation()`. `search` calls `index`.

Split each step into its own protected method, so that applications can override one step:

| Step | Method |
| --- | --- |
| Build the query | `build{Operation}FetchQuery()`, which calls `buildFetchQuery()` |
| Run the query | `run{Operation}FetchQuery()`, which calls `runFetchQuery()` |
| Build and run the parent query in a relation operation | `build{Operation}ParentFetchQuery()` and `run{Operation}ParentFetchQuery()` |
| Change data | `store()`, `update()`, `destroy()` or `restore()` on `$this->repositoryInstance` |
| Hooks | `before{Operation}()` and `after{Operation}()` |

Standard single-model writes run in this order:

1. Fetch the model. Store authorizes first and then makes a new model with the repository.
2. Read the attributes with `retrieve()` in store and update.
3. Authorize the fetched model, then run the controller's `before{Operation}`. Store and update then run the controller's `beforeSave`.
4. Call the repository's `store()`, `update()`, `destroy()` or `restore()`. It runs its own `before` hooks, writes, and runs its own `after` hooks, so its hooks see the model as saved.
5. Run `before{Operation}Fresh`, then fetch the model again. Destroy does this only for a soft delete.
6. Store and update run the controller's `afterSave`. Every operation then runs the controller's `after{Operation}`.
7. Return `entityResponse($request, $entity)`, which appends attributes and hides relations that were not requested. Batch operations return `collectionResponse($request, $entities)`.

Steps 3 to 6 are in a protected `{operation}Entity()` method, such as `updateEntity()`. It returns the model, or the response of a hook. The single operation and the batch operation both call it, so change a step there and not in the loop of a batch operation.

A hook that returns a response stops the operation, and what was written before stays. Only an exception rolls the transaction back.

Build the store query before you save, so that invalid `include` and `with_*` parameters fail before a record exists.

The order of hooks and authorization differs between operations. `show` runs `beforeShow` before it fetches the model. Many-to-many operations and most batch operations run their `before` hook before they authorize. Relation controllers have no `*Fresh` hooks. Keep the order of the operation you change or copy, because applications depend on it.

## Hooks

- A hook is `protected`, returns `?Response`, and returns `null` by default. Return its response at once when `$this->hookResponds($result)` is true.
- Standard hooks receive `(Request $request, Model $entity)`. Relation hooks receive `(Request $request, Model $parentEntity, Model $entity)`. Hooks that run before a save also receive `array &$attributes`. Many-to-many `after` hooks receive the result array by reference.
- Batch operations run the single-model hooks for every model, because they call the same `{operation}Entity()` method.

## Keep variants in step

- A change to a standard operation usually needs the same change in up to four traits: `HandlesStandardOperations`, `HandlesStandardBatchOperations`, `HandlesRelationStandardOperations` and `HandlesRelationStandardBatchOperations`. Check each one, and say which you left alone and why.
- Relation operations also call `cleanupEntity()`, and `castPivotJsonFields()` when the controller has `$pivotJson`.

## Adding an operation

1. Add the public method, `run{Operation}Operation()`, its steps and its hooks to the matching trait.
2. Add `addResource{Operation}()` and the name in `$resourceDefaults` to each registrar that supports it. List a route with a fixed path, such as `search` or `batch`, before the routes with a key.
3. Add its rules and messages methods to `Http\Requests\Request`, and a branch for it in `rules()` and `messages()`.
4. Add an `{Operation}OperationBuilder`, and add the operation to both the order list and the matching group in `PathsBuilder::build()`. `PathsBuilder` skips operations it does not list, without an error.
5. Add feature tests for each relation type that supports it.
