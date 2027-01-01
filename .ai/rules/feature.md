---
paths:
  - 'tests/Feature/**'
---

# Feature tests

- Follow this order in a feature test: create records with `factory()`, set `Gate::policy()` with `GreenPolicy` or `RedPolicy`, send the request, and assert. Send it with `get()`, `post()`, `patch()` or `delete()`, not with the `*Json()` methods.
- Assert with the helpers in `src/Testing`, such as `assertResourcesPaginated()`, `assertResourceStored()` and `assertUnauthorizedResponse()`. For a 422 response, assert the status and the keys in `errors` with `assertJsonStructure()`. When a write must not happen, also use `assertDatabaseMissing()`.
- Use `useRequest()`, `useResource()`, `useCollectionResource()` and `useKeyResolver()` from `tests/Feature/TestCase.php` to replace a class for one test.
