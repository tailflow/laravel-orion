---
paths:
  - 'src/Repositories/**'
---

# Repositories

- `BaseRepository` owns every write of a model. Operations call `store()`, `update()`, `destroy()` and `restore()` on `$this->repositoryInstance` and never save, delete or restore a model themselves. Applications call the same methods outside a request, so they must not depend on the request.
- Each of these methods runs its `before*` hooks, its `perform*` methods and its `after*` hooks in one transaction. Hooks are `public`, return `static` and do nothing by default. `perform*` methods are `protected`, return `static` and do the write.
- A relation operation sets the parent key on the model and passes the model to `store()`.
- `associate`, `dissociate` and the many-to-many operations change the relation directly and do not use the repository.
