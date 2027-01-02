---
paths:
  - 'tests/**'
---

# Tests

- Put request tests in the `tests/Feature` class for that operation, and relation tests in `tests/Feature/Relations/{RelationType}`. Put driver, rule, request and controller tests in `tests/Unit`, under the same path as the class in `src/`. Test classes that only support unit tests go in a `Stubs` directory next to them.
- Mark tests with `/** @test */` and name them in snake_case, starting with the action: `updating_a_single_resource_when_authorized`. Common endings are `without_authorization`, `when_authorized` and `when_validation_fails`. Do not use Pest, `#[Test]`, a `test` prefix or data providers.
- Expect an exception with `$this->expectException()`. Do not catch it in the test.
- Use `self::assert*` or `$this->assert*`, whichever the test class already uses.
- Use the real driver in unit tests. Mock only to check which methods are called. A mocked container does not notice when a controller passes the wrong parameter names.
- Skip JSON queries on SQLite with `noSupportForJsonDbOperations()`.
- Extend an existing test before you add one. When your test checks everything an existing test checks, replace that test and say so. Ask before you delete any other test you did not write. Confirm that a new test fails without your change.
- Check one behavior per test. Add one test for each behavior you changed and one for the closest case that must keep working, not one for every input.
- Do not register middleware inside a test. To test an empty query value, which Laravel's middleware turns into `null`, pass `null` to the driver in a unit test.
- Do not widen the whitelists or change the behavior of a shared fixture controller for one test. Add a small controller with its own route in `tests/Fixtures/routes/api.php`, as `PostsWithAppendsController` does.
