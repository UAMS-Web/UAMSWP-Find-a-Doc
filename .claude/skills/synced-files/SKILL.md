---
name: synced-files
description: >-
  The rules and skills under `.claude/`, `.agents/` and `.cursor/` that UAMS-Web/uams-claude-skills
  syncs into this repository are not edited here: each one's sha256 is recorded in
  `.claude/sync-manifest.jsonc`, and the bundled `check-synced-files.mjs` fails, naming the file,
  when a copy no longer matches. Covers which files are managed, where a change to one belongs,
  how to run the check, and what each exit status means. Activate before editing any file under
  `.claude/rules/`, `.claude/skills/`, `.agents/skills/` or `.cursor/rules/`, when the
  synced-files check fails, or when asked why a hand edit to a rule was reverted.
---
<!--
  Synced from UAMS-Web/uams-claude-skills: shared/.claude/skills/synced-files/SKILL.md
  Edit it there, not here; the next sync overwrites this copy.
  Delivered to this repository through the profile(s): core.
-->
# Synced files

The shared sync from UAMS-Web/uams-claude-skills writes the same rules and skills into this repository two or three times: `.claude/rules/`, `.cursor/rules/*.mdc`, `.agents/skills/rule-*`, and `.agents/skills/` beside `.claude/skills/`. Every harness reads its own copy, so a copy edited by hand makes them read different instructions, and the next sync pull request quietly reverts the edit.

## Which files are managed

Every path listed under `files` in `.claude/sync-manifest.jsonc`. The sync records a sha256 for each one under `hashes`. A file the manifest does not list belongs to this repository, even inside `.claude/`, and the sync leaves it alone. The one exception to "the sync never writes a file it does not list" is a key, not a file: the sync merges the shared `attribution` key into `.claude/settings.json` and records a hash of that key under `settings`. The check compares that key only, so every other setting in the file is free to change; a changed or removed `attribution` is reported, and the next sync leaves a changed value alone and puts a removed key back. So does `AGENTS.md` outside its generated section.

## Where a change belongs

Make it in UAMS-Web/uams-claude-skills, under `shared/`. The next sync pull request delivers it here, to every copy at once. A rule this repository needs and no other does goes in a `when: repo=` block in the shared source, or in a file of this repository's own that the manifest does not list.

## Running the check

From the repository root:

```sh
node .claude/skills/synced-files/scripts/check-synced-files.mjs
```

`--root <dir>` checks another checkout.

Where the repository runs the shared `local-ci` runner, its `local-ci.json` should carry a `synced-files` job that runs this command on every run. The template the `local-ci` skill ships includes it. A `local-ci.json` copied before the job was added does not get it from a sync, because the sync never writes that file: copy the job in from the template.

A repository that runs GitHub Actions carries the same check as a `synced-files` job in `.github/workflows/ci.yml`, beside the quality jobs; the `code-quality` skill's `templates/ci-reusable.yml`, which `templates/ci.yml` calls, has it. The two are the same command, so a repository on the runner and Actions together keeps both.

The shared chain runs this check. The `synced-checks.yml` the sync once wrote into a `statamic-package` target is retired (UAMS-Web/uams-claude-skills#1253) and no longer shipped, so a `statamic-package` target whose `ci.yml` does not call the chain has no synced-files check in Actions until it does, or carries the job itself.

| Exit | Meaning |
|------|---------|
| 0 | Every managed file matches its hash, and the shared settings key(s) match theirs. The output says how many were checked. |
| 1 | At least one managed file was changed, is missing, or is not a regular file. Each is named. |
| 2 | The check did not run: no manifest, a manifest that is not JSON, or one with no hashes. |

A pass is the printed "clean" line, not the exit status alone.

Line endings are normalized before hashing, so a Windows checkout with `core.autocrlf` passes. A change made only of line endings is not reported.

## When it fails

Do not fix it by regenerating anything here. Restore the named file from git to drop the edit, and carry the change to UAMS-Web/uams-claude-skills if it is still wanted. A failure naming `.claude/sync-manifest.jsonc` itself means the manifest was edited; restore it the same way.

## Workflow copies

The sync creates no workflow under `.github/`, so the workflows the shared skills ship as templates (`assign-author.yml` and `pr-body-checks.yml` from `writing-pull-requests`, `clear-handed-back.yml` from `handed-back-label`) are copied once by the repository. When a template later changes, the sync rewrites an existing copy in the same pull request with the whole template, header included, as long as the sync App holds the `workflows` permission it needs to push workflow files (it does; see the `handed-back-label` skill). A file at a copy's path that declares `workflow_call` is the repository's own reusable workflow, not a copy: the sync leaves it alone and says so in the pull request, and the check below skips it (UAMS-Web/uams-claude-skills#718). A repository still carrying the retired full copies `check-attribution-footer.yml`, `check-closing-keyword-across-lines.yml` or `check-closing-keywords.yml` is converted by the sync (it writes the caller `pr-body-checks.yml` and deletes them, UAMS-Web/uams-claude-skills#669), and the check below fails, naming the file, for one the sync has not yet reached. A hand edit, or a copy the sync could not push, still drifts unseen. This skill's second script compares each copy with its template:

```sh
node .claude/skills/synced-files/scripts/check-workflow-copies.mjs
```

The template owns the whole copy, the comment block between the `name:` and `on:` lines included, so every line must match the template; line endings are compared as LF. A repository note belongs outside the workflow file. A workflow the repository has not copied is skipped, and a repository with no copy at all passes. `--require <file>` (repeatable, for example `--require clear-handed-back.yml`) fails on a missing copy of a workflow the repository has committed to carrying, and `--root <dir>` checks another checkout. Exit 0 means every copy present matches, 1 names each copy that differs or is missing, and 2 means the check could not run (a usage error, or no template delivered here). Run it from the same place as the managed-file check: a `local-ci.json` job or a workflow step.
