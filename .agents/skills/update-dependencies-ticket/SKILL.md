---
name: update-dependencies-ticket
description: >-
  Two checks on every Dependabot pull request that changes `composer.lock` or
  `package-lock.json`. First, where the repository carries `cweagans/composer-patches`: check
  its branch out in a slot, confirm every patch still applies and is still needed (whether or not
  its own package moved, directly or transitively), retire a patch whose bug upstream has fixed
  (in the order the `upstream-patch-lifecycle` skill sets), re-roll one that no longer applies but
  is still needed, validate with the repository's own gate, and record the outcome on the pull
  request. Second, in any repository: read the changelog of each package the bump moves, list the
  changes on APIs the repository calls, name the test that pins each or file an issue for adding
  one, and record that table on the pull request. Dependabot does the dependency updates
  themselves; there is no periodic sweep and no update-dependencies ticket. Activate when a
  Dependabot pull request touches a lock file, or when asked whether a Dependabot bump affects a
  patch or what the repository's tests pin about it.
---
<!--
  Synced from UAMS-Web/uams-claude-skills: shared/.claude/skills/update-dependencies-ticket/SKILL.md
  Edit it there, not here; the next sync overwrites this copy.
  Delivered to this repository through the profile(s): php.
-->
<!-- cspell:ignore Dependabot dependabot gitsubmodule slurpfile -->

# Check a Dependabot bump: patches and pinned behavior

**Dependabot handles dependency updates across the organization.** It opens the pull requests
that move Composer (and npm) packages, so there is no periodic dependency sweep and no recurring
update-dependencies ticket to file or work. This skill has two jobs. The first, in a repository
that carries composer patches: **when a Dependabot pull request changes `composer.lock`,
re-confirm every composer patch the repository carries still applies and is still needed, and
retire any whose bug upstream fixed.** Not only the patches on
packages the pull request names: a patched package can move transitively, without its name in
the title, and a patch can stop applying or stop mattering when something it touches moves. So
the check covers every patched package, direct or not, and rides on each pull request that
changes the lock rather than waiting for a patched package itself to be the one bumped.

The second job, in every repository with or without patches, is
[mapping the bump's changelog to the tests that pin the behavior it touches](#the-second-check-pin-what-the-bump-changes):
a green bump says nothing about behavior no test pins.

The lifecycle of a patch, its registration forms, and the removal procedure are the
[`upstream-patch-lifecycle`](../upstream-patch-lifecycle/SKILL.md) skill. This skill is where a
patch is *noticed* to have become retirable or broken; that skill says what to do about it.

## When this applies

Every Dependabot pull request that changes `composer.lock` applies, in a repository that
carries composer patches. **Read the lock, not the title:** a grouped pull request moves several
packages, and a patched package can move **transitively** (`pestphp/pest-plugin-mutate` is pulled
in by `pestphp/pest`, so a Pest bump can move it without naming it; Dependabot's Composer updates
cover direct dependencies, so it never opens a pull request for such a package on its own). From
a tree holding the pull request's branch, list each patched package with its version on `main`
and on the branch (needs `jq`):

```bash
git fetch origin
for p in $( { jq -r '.extra.patches // {} | keys[]' composer.json
              [ -f patches.json ] && jq -r '.patches // {} | keys[]' patches.json; } ); do
  printf '%s  %s -> %s\n' "$p" \
    "$(git show origin/main:composer.lock | jq -r --arg p "$p" '[.packages[], .["packages-dev"][]] | map(select(.name == $p)) | .[0].version')" \
    "$(jq -r --arg p "$p" '[.packages[], .["packages-dev"][]] | map(select(.name == $p)) | .[0].version' composer.lock)"
done
```

`extra.patches` in `composer.json` is the application form and `patches.json` the package form
(see the lifecycle skill). **Every patched package goes through the steps below**, whether its two
versions differ or not; a line whose versions differ says which patches are most at risk, and
those are checked first. **No line printed means the repository registers no patch**, not that
nothing moved; check that the registration is where the loop looks before trusting an empty
result. Only in a repository with no composer patches does this skill not apply.

## Step 1: check the branch out in a slot

The check runs `composer install` against the pull request's lock, which swaps out `vendor/`, so
it runs in a **slot** per the [`worktrees`](../rule-worktrees/SKILL.md) rule, never the primary
checkout. Check the Dependabot branch out there (`git fetch origin`, then check out
`dependabot/composer/…`), refresh or bootstrap the slot, and confirm `git status` is clean. Pass
the **slot's** path to all file tools from here on.

## Step 2: does each patch still apply?

Run `composer install` on the branch's lock and read the patch names in its output. Every
registered patch must apply. **Treat a failed apply as fatal** whether or not the repository sets
`composer-exit-on-patch-failure`: a patch that silently fails to apply while still registered is a
green run validating unpatched code.

A patch that fails to apply means the patched upstream file moved. Either the bump **is** the
upstream fix (Step 3), or the fix has not shipped and the patch needs re-rolling against the new
version: refresh the `.patch`, relock (`composer patches-relock`, and `composer.lock` too where the
lifecycle skill's *The relock* says so), and run `composer install` again.

## Step 3: is each patch still needed?

For every patch, check its **removal criterion** (the upstream fix it waits
for) against the version the branch now installs, the way the `patch-package` skill's *Checking whether
the fix shipped* does it (a tag past what was locked, and that tag containing the fix). A patch
that still applies is not thereby still needed: an upstream fix can land in a different hunk.

- **Still needed:** leave it. Note it on the pull request (Step 5).
- **Fixed upstream:** retire it on this branch, following the lifecycle skill's *Removing a
  patch*. Dependabot has already moved the package, so that procedure's targeted
  `composer update <vendor/package>` step is the bump this pull request carries; do the rest in
  its order: the patch file, its registration, the relock, the guard test and `phpstan.neon.dist`
  entries, the narrative, any watch row, the cold `composer install`, the gate run, and the final
  `git grep`. If it was the last patch, retire `patches.lock.json` (and `patches.json` where used)
  and the `cweagans/composer-patches` dev dependency with it. Where the patch had a ticket chain,
  this pull request closes its removal ticket (ticket 4).

Commit `patches.lock.json` with any change to the stack: its `_hash` and per-patch `sha256` change
with it. Use the `build:` prefix ([`writing-commits`](../writing-commits/SKILL.md)).

**Pushing to a Dependabot branch.** Commits pushed to the pull request's own branch keep the bump
and its patch change in one reviewable unit. Once someone else has pushed to it, Dependabot stops
rebasing that pull request; do not then comment `@dependabot rebase` or `@dependabot recreate`,
either of which can rebuild the branch from Dependabot's own commit and drop yours. Bring the
branch current per [`sync-pr-branch`](../rule-sync-pr-branch/SKILL.md) instead.

## Step 4: validate with the repository's own gate

Remote CI is off in the private repositories (the `RUN_REMOTE_CI` kill-switch), so validation is
local. Run the repository's gate, not another repository's: `composer audit`, then the Composer
`ci` script where the repository defines one (`composer ci`), then the local CI runner for full
job parity. Where a patch retired, the gate must exercise the now-unpatched tool and be **seen**
green (the lifecycle skill's *Proving it worked*).

Those runs can be multi-minute. Bound them per the
[`long-running-commands`](../rule-long-running-commands/SKILL.md) rule, and note **macOS ships no
`timeout(1)`**, so on a Mac use that rule's perl-alarm fallback.

## Step 5: record the outcome on the pull request

Say on the pull request, per patch, which of three outcomes it had: **still
applies and still needed**, **re-rolled** (and why the old hunk stopped applying), or **retired**
(naming the upstream commit or release that fixed it). Put it in the body's `## Out of scope` or a
`## Patch set changes` section per [`writing-pull-requests`](../writing-pull-requests/SKILL.md),
written to a file and passed with `--body-file` or `-F body=@…`. A reviewer reading a bump to a
patched package should not have to infer whether anybody looked.

Then **release the slot** per the [`worktrees`](../rule-worktrees/SKILL.md) rule and refresh it, so
its `vendor/` returns to `main`'s lock files.

## The second check: pin what the bump changes

Applies to every Dependabot pull request that changes `composer.lock` or `package-lock.json`, in a
repository with or without patches. It reads files and runs `grep`, so it needs no slot. A green
chain proves the tests that exist still pass; it says nothing about behavior no test pins, and a
bump is the moment that behavior can change underneath the repository.

1. **List what moved, transitive packages included.** Read the lock, not the title; a grouped pull
   request moves many packages (28 on `UAMS-Web/aether-incomplete-entries#24`, whose title names
   four). From a tree holding the branch (needs `jq`):

   ```bash
   git fetch origin
   git show origin/main:composer.lock | jq -r --slurpfile new composer.lock '
     def pk: [.packages[], .["packages-dev"][]] | map({(.name): .version}) | add;
     pk as $o | ($new[0] | pk) as $n
     | $n | to_entries[] | select($o[.key] != .value)
     | "\(.key)  \($o[.key] // "new") -> \(.value)"'
   ```

   Compared with the same file on both sides, the command prints nothing; that is its control.
   For `package-lock.json` the same shape applies to `.packages` keyed by path.
2. **Read the changelog of each moved package that the repository calls**, for every release
   between the two versions, not only the newest. Name the tag read ([`filing-defects-across-repos`](../rule-filing-defects-across-repos/SKILL.md)
   step 8: a version string is not a revision). A package used only by the gate (static analysis,
   formatter, refactoring) is exercised by the gate jobs themselves: say so in one line and stop.
3. **List the changes on APIs the repository calls.** For each changelog entry, `git grep` the
   repository's source for the class, method or option it names. An entry with no call site is
   not listed; say how many were read and that none touched a call site.
4. **Name the pinning test for each listed change.** Pinned means a test that fails if the
   behavior breaks, not one that mentions the class: coverage of a file is not coverage of the
   behavior. Cite the test file and name, and say what it covers and what it does not;
   a partial pin is recorded as partial.
5. **File an issue for every change that is unpinned or partly pinned**, in the repository that
   owns the tests ([`closing-a-ticket`](../rule-closing-a-ticket/SKILL.md) step 5, written per
   [`writing-issues`](../writing-issues/SKILL.md)), and link it from the table. The issue does not
   hold the bump unless the change is one the repository cannot ship unpinned.
6. **Record the table on the pull request**, in a `## Behavior this bump touches` section per
   [`writing-pull-requests`](../writing-pull-requests/SKILL.md), written to a file and passed with
   `--body-file` or `-F body=@…`:

   | Change (link, tag read) | Call site | Pinned by | Not pinned |
   | --- | --- | --- | --- |

   A bump where no changelog entry touches a call site says that, with the number of entries
   read, instead of an empty table.

## The Dependabot configuration

`templates/dependabot.yml` is the version-update configuration this skill assumes: `composer` and `github-actions` on a weekly schedule against `main`, with minor and patch updates grouped per ecosystem so a week produces a few pull requests, and a major update left in a pull request of its own. The `github-actions` entry lists both `/` and `/.github/actions/setup`, so the composite action the `code-quality` skill's `templates/ci.yml` uses is kept current as well. Copy it once to `.github/dependabot.yml`, and drop the `npm` entry in a repository with no `package.json`. A repository that holds a package at a deliberate version adds an `ignore` list to the entry that reads it, following the commented example in the template, and records the decision beside each entry; `UAMS-Web/aether-wordpress-migration-api` does this for `wp-phpunit/wp-phpunit` (only a major held) and for the ACF fallback (held whole), and lists each pin in both of its composer entries. An ignored dependency also leaves its group. The `github-actions` entry carries one ignore already, `UAMS-Web/uams-ci-workflows/.github/workflows/pr-body-checks.yml`: the sync owns the pin in the `pr-body-checks.yml` caller, the `Synced files` check refuses a copy that differs from the template, so a Dependabot bump to that pin cannot merge (UAMS-Web/uams-claude-skills#953). The name is path-shaped, and the `ci.yml` caller pin is the repository's own and stays under Dependabot. A repository that copied the template before the ignore existed adds the entry by hand, and `check-templates.mjs` fails the shared template when the entry is missing. The sync never writes `.github/`, so an existing file is never overwritten.

## The DRY line

This file owns two checks on a Dependabot bump: re-confirming the composer patch stack, and
mapping the changelog to the tests that pin the behavior it touches. The patch
lifecycle, its registration forms and the removal order →
[`upstream-patch-lifecycle`](../upstream-patch-lifecycle/SKILL.md); worktree lifecycle →
[`worktrees`](../rule-worktrees/SKILL.md); REST-vs-GraphQL →
[`github-api-budget`](../rule-github-api-budget/SKILL.md).

