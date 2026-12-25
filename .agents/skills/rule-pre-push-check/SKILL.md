---
name: rule-pre-push-check
description: "Run the fast local checks before every push."
disable-model-invocation: true
---
<!--
  Synced from UAMS-Web/uams-claude-skills: shared/.claude/rules/pre-push-check.md
  Edit it there, not here; the next sync overwrites this copy.
  Delivered to this repository through the profile(s): php.
-->
<!-- cspell:ignore fieldtypes -->
# Rule — run the fast local checks before every push

**Before every push to a pull-request branch, run the checks below that the repository carries, and push only when all of them pass.** They take seconds, none of them needs Pest, and each one reports exactly what a remote job would report minutes later. This is the author-side counterpart of [`pre-merge-check`](../rule-pre-merge-check/SKILL.md): that rule re-verifies at the merge, and this one keeps a branch from reaching the remote with a failure its author could have seen first.

## Why this is a standing order

On 2026-11-19 the failed checks on eight open `UAMS-Web/uams-statamic` pull requests were read from their job logs, and four failures could have been caught before the push without running Pest (UAMS-Web/uams-claude-skills#854):

- `#1140`: cspell reported an unknown word in `.github/workflows/ci.yml`, and `check-mutate-ignore-breadth` flagged one `@pest-mutate-ignore` marker that removes 85 mutants.
- `#1133`: `check-mutate-ignore-breadth` flagged five markers, four of which remove no mutant.
- `#1122`: `check-parallel-safe-tests` flagged a test that is not safe to run in parallel.

**The job name did not point at the cause.** Both scripts ran inside jobs labelled "Encoding guard" and "Test isolation guard", so each failure cost a round trip through a log before anyone knew which check had failed. The project owner set this list as a standing instruction the same day; written here, it reaches a session that was not running when it was given.

## The checks

Run each one the repository carries, with the repository's own command (its `composer` or `npm` script, or `vendor/bin/<tool>` where it has none). A check the repository does not carry is skipped, and so is `check-mutate-ignore-breadth` on a branch that touches no marker; those are the only reasons a check is skipped.

| Check | Run it | What it catches before the remote does |
| --- | --- | --- |
| Pint | in check mode (`--test`) | formatting |
| PHPStan or Larastan | the repository's analysis script, at its configured level | type and call errors |
| Rector | as a dry run (`--dry-run`) | a refactor the configuration would apply |
| cspell | over the changed files, with the repository's own configuration and word lists | an unknown word, in prose or in a workflow file |
| `check-mutate-ignore-breadth`, only when the branch touches a marker (below) | `php .claude/skills/pest-testing/scripts/check-mutate-ignore-breadth.php` | a `@pest-mutate-ignore` marker that removes no mutant, or more than one |
| `check-parallel-safe-tests` | `php scripts/check-parallel-safe-tests.php`, where the repository has that script | a test that is not safe to run in parallel |

**Two of these checks have a job in the shared CI chain, off unless a caller turns it on.** The `spell` input runs cspell over a pull request's changed files, and the `parallel-safety` input runs the repository's `check-parallel-safe-tests` script (UAMS-Web/uams-ci-workflows#222). A repository that sets them has the remote run for those two; the list above is unchanged for a repository that does not.

**Deciding whether `check-mutate-ignore-breadth` runs.** The check re-mutates every marker in the repository, and it has no mode scoped to a diff, so a branch that holds no marker pays for the whole repository (over 15 minutes, about 850 s of CPU, on a Windows build machine under load, UAMS-Web/uams-claude-skills#1022). Run it when the branch's own change adds, removes or changes a `@pest-mutate-ignore` line, or touches a file that contains one. The branch's own change is the diff from the merge base with the default branch (read from `origin/HEAD`, whatever its name) to the working tree, so a change the default branch made after the branch point does not count as the branch's, and uncommitted and staged changes do. Otherwise skip it and say why; the remote CI run of the full check is unchanged and is the gate for those branches. This command decides it (new files need `git add` first, so the diff sees them):

```bash
if base=$(git symbolic-ref --quiet --short refs/remotes/origin/HEAD) && mb=$(git merge-base "$base" HEAD 2>/dev/null); then
  if { git diff -U0 "$mb" | grep -E '^[+-].*@pest-mutate-ignore'; git diff --name-only --diff-filter=d "$mb" | while IFS= read -r f; do [ -f "$f" ] || continue; grep -l -e '@pest-mutate-ignore' -- "$f"; done; } | grep -q .; then
    echo "run: the branch touches a mutate-ignore marker"
  else
    echo "skip: no mutate-ignore marker touched; remote CI runs check-mutate-ignore-breadth"
  fi
else
  echo "run: the default branch or its merge base cannot be resolved (try: git remote set-head origin --auto)"
fi
```

When the default branch or the merge base cannot be resolved, the command fails closed and says to run the check. A changed path that is not a regular file (a submodule whose checkout differs from its recorded commit, or a directory) is passed over rather than handed to `grep`. Until UAMS-Web/uams-claude-skills#1052 both diffs were taken from the tip of the default branch, so a branch behind a default-branch change to marker text printed `run` for markers it never touched: `UAMS-Web/uams-statamic#1755`, two commits behind the sync that delivered this rule, matched only that sync's own lines and files. Measured on macOS (Darwin 27.2.0, git 2.54.0 from Xcode, each block run under `bash`) in scratch repositories, the earlier command against this one: a branch behind a default-branch edit to marker text, with no marker of its own, printed `run` and now prints `skip`; a branch adding a marker line, and one editing another line of a file that holds a marker, print `run` under both; a submodule checked out away from its recorded commit printed `grep: content: Is a directory` and now prints nothing. Windows is not yet measured. Whether a diff-scoped mode in the script is wanted is decided once this condition has run for a while; it is not part of this rule.

**After a baseline write, the plain check is skipped while the tree is unchanged.** A branch that adds multi-mutant markers records them with `--write-baseline`, and the plain check run afterward measures the same tree again: the write has just put every current finding into the baseline, so the plain run cannot report one (UAMS-Web/uams-claude-skills#1024; 179 markers in 262 files took more than two minutes per run in `UAMS-Web/aether-fieldtypes`). Right after the write, record what was measured; before the plain check, compare. The fingerprint is the merge base with the default branch and the diff from it to the working tree, with the baseline file left out, so committing the baseline does not change it, and any other edit does. The merge base keeps a fetch that moves `origin/HEAD` from changing the fingerprint when the tree has not changed, and naming it keeps a merge or rebase of the default branch, which changes the tree under the same diff, from matching the record. Measured the same way: after a fetch that moved `origin/HEAD`, the earlier fingerprint printed `run` on an unchanged tree and this one prints `skip`; after a merge of a default-branch change, with the branch's own diff unchanged, the earlier one printed `skip` for a tree the write never measured and this one prints `run`; committing only the baseline, and editing a file, print `skip` and `run` under both. Stage new files first, so the diff sees them. The commands assume the default baseline path; for a baseline named with `--baseline=<file>`, replace the excluded path.

```bash
# record: run right after --write-baseline
if mb=$(git merge-base refs/remotes/origin/HEAD HEAD 2>/dev/null); then
  { echo "$mb"; git diff "$mb" -- . ':(exclude)tests/mutate-ignore-breadth.baseline.json'; } | git hash-object --stdin > "$(git rev-parse --git-path mutate-breadth-measured)"
else
  rm -f "$(git rev-parse --git-path mutate-breadth-measured)"
fi
```

```bash
# decide: run before the plain check
f="$(git rev-parse --git-path mutate-breadth-measured)"
if mb=$(git merge-base refs/remotes/origin/HEAD HEAD 2>/dev/null) && [ -s "$f" ] && [ "$({ echo "$mb"; git diff "$mb" -- . ':(exclude)tests/mutate-ignore-breadth.baseline.json'; } | git hash-object --stdin)" = "$(cat "$f")" ]; then
  echo "skip: the baseline write just measured this tree; the plain check would repeat it"
else
  echo "run: no baseline write measured this tree"
fi
```

A missing record, an unresolvable default branch or merge base, a merge or rebase of the default branch, or any edit since the write prints `run`. The script itself is unchanged: making `--write-baseline` also return the plain verdict would change an exit status that consumers' own scripts read, for a saving this rule already captures, so that route is not taken. The remote CI run of the full check is unchanged.

The commands, levels and configuration for Pint, PHPStan, Larastan and Rector are the [`code-quality`](../code-quality/SKILL.md) skill's. What `check-mutate-ignore-breadth` measures, its baseline and its exit statuses are the [`pest-testing`](../pest-testing/SKILL.md) skill's.

## How to apply

1. **After the last edit, before the push.** A check run before a later edit vouches for a tree that is not the one being pushed. An amend, a rebase or a merge of `main` is an edit.
2. **Push only when every check the repository carries passes.** Fix a failure first, then run that check again. A failure is not waived because the remote will report it too: the round trip it costs is the reason this rule exists.
3. **Read each result, not only its exit status.** A check that printed nothing may not have run, and a pipeline reports its last command ([`reading-exit-status`](../rule-reading-exit-status/SKILL.md)). A redirect with nothing after it keeps the status the check's own.

## What this does not cover

- **Pest and mutation runs.** They still run as each ticket and the CI chain require, and their evidence is the ticket's. This list is the fast set that needs neither.
- **What may be pushed.** This rule adds checks before a push; it does not change who may push, merge or install anything.
- **A git `pre-push` hook.** Nothing here installs or requires one, and the CI chain's own jobs are unchanged.

## The DRY line

This file owns **which fast checks run before a push**. The commands and configuration are the [`code-quality`](../code-quality/SKILL.md) and [`pest-testing`](../pest-testing/SKILL.md) skills'; the decision to merge is [`pre-merge-check`](../rule-pre-merge-check/SKILL.md)'s; bringing a branch current before its gating run is [`sync-pr-branch`](../rule-sync-pr-branch/SKILL.md)'s. None of them is restated here.
