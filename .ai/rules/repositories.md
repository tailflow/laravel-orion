---
paths:
  - 'src/Repositories/**'
---

# Repositories

- `BaseRepository` owns every write of a model. Operations call `store()`, `update()`, `destroy()` and `restore()` on `$this->repositoryInstance` and never save, delete or restore a model themselves. Applications call the same methods outside a request, so they must not depend on the request.
- Each of these methods runs its `before*` hooks, its `perform*` methods and its `after*` hooks in one transaction. Hooks are `public`, return `static` and do nothing by default. `perform*` methods are `protected`, return `static` and do the write.
- A relation operation sets the parent key on the model and passes the model to `store()`.
- The repository of the parent model writes pivot rows with `attach()`, `detach()`, `sync()`, `toggle()` and `updatePivot()`, each with a `before*` and an `after*` hook. A relation controller holds it in `$this->parentRepositoryInstance`. Creating or updating through a many-to-many relation calls `store()` or `update()` on the repository of the related model, then `attach()` or `updatePivot()` on the parent's.
- `associate` and `dissociate` set or clear the parent key on the related model and save it with `update()` of that model's repository.
