---
paths:
  - 'src/Repositories/**'
---

# Repositories

- `BaseRepository` owns `save()`, `delete()`, `forceDelete()` and `restore()`. Call it through `$this->repositoryInstance` in standard operations, and do not save the model in the controller.
- Repository methods named `before*`, `after*` and `perform*` are `public`, return `static`, and do nothing by default except for `perform*`.
- `associate`, `dissociate` and the many-to-many operations change the relation directly and do not use the repository.
