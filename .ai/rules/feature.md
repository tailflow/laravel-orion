---
paths:
  - 'tests/Feature/**'
---

# Feature

## Follow the request test pattern
Create the records, set `Gate::policy()` with `GreenPolicy` or `RedPolicy`, send the request with `get()`, `post()`, `patch()` or `delete()` instead of the `*Json()` methods, then assert with an `assertResource*` helper or `assertUnauthorizedResponse()`. For a 422 response, also assert the `errors` keys with `assertJsonStructure()`.
