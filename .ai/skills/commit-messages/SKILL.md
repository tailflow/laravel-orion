---
name: commit-messages
description: How to write commit messages in this repository. Use when committing, amending, or merging.
---

# Commit messages

The maintainer requires the Conventional Commits standard. Check `git log` for the types and scopes the repository already uses before you commit.

## Format

Put each fix or feature in its own commit, together with its tests.

Write the subject in lowercase after the type, with a scope when the change is limited to one area. Examples:

- `feat: fulltext search strategy`
- `fix(specs): generate specs for relation controllers`
- `fix(ci): test the laravel version each job names`
- `chore(docker): add local matrix test runner`
- `refactor(tests): merge beforeFilterApplied filtering tests into filtering test class`

## Breaking changes

When apps that use Orion must change something to upgrade, add `!` before the colon and a `BREAKING CHANGE:` footer that says what they must do. Tell the maintainer which commits you marked as breaking.

## Merges

Keep Git's default subject for a branch merge, such as `Merge branch 'main' into next`.

## Fixing messages

Reword only commits that have not been pushed, and keep any merge commit intact. Ask before rewriting pushed commits.
