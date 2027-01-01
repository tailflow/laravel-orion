---
paths:
  - 'tests/**'
---

# Tests

## Write PHPUnit tests with @test and descriptive names
Mark each test with a `/** @test */` docblock and give it a snake_case name that starts with the action, such as `getting_a_list_of_resources_with_included_relation`. Do not use Pest, the `#[Test]` attribute or a `test` prefix.

## Put tests in the class that covers the behavior
Add a request test to the existing `tests/Feature` class for that operation and relation type. Test resolvers, validators and rules in `tests/Unit`, under the same path as the class in `src`.

## Extend or replace tests before adding new ones
Look for an existing test that covers the same path and extend it. If a new test makes an old one redundant, propose replacing the old one, and ask before deleting a test you did not write.

## Choose what each test checks
Check one behavior per test, and confirm that a new test fails without the change it covers. Give a query feature, such as includes, aggregates or appends, both a resolver unit test and a request test.

## Test what a controller passes on with the real class
Use the real class when you test what a controller passes to it. A test that mocks the container can miss a mismatch between the two.

## Do not register middleware inside a test
The test application already runs Laravel's default global middleware, including the one that turns empty query values into `null`. To test a resolver or rule with an empty value, pass `null` directly in a unit test.

## Add a fixture controller instead of changing a shared one
When changing a fixture controller would alter the responses other tests expect, add a small new controller, as `PostsBeforeFilterAppliedController` does.
