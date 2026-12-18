---
name: upstream-patch-lifecycle
description: >-
  The lifecycle a local `cweagans/composer-patches` vendor patch moves through: write it, report
  it upstream, offer the fix, then retire it once a fixed release ships, and the four-ticket
  GitHub chain that tracks it. Covers the two registration forms (`extra.patches` in
  `composer.json` for an application; a root-only `patches.json` for a package another repository
  installs, so dev patches never leak into the consumer), the mirrored-patch case where the chain
  lives in another repository, the shared patch package that replaces copies once two
  repositories carry the same patch (read from Packagist with no `repositories` entry,
  `require` for a patch to production code and `require-dev` plus a root registration for a
  patch to a development tool or in a package,
  migration, `patches.lock.json`), the `afk` mode of each ticket, the removal procedure in its
  load-bearing dependency order (the patch comes out BEFORE the package moves, or
  `composer install` fails for everyone), when `patches.lock.json` alone is enough and when
  `composer.lock` must be relocked too, and the paid-for
  traps (a reused `vendor/` needing the package reinstalled before re-patching, and the
  install-time check that does it, a stale `vendor/`
  faking `outdated` and `audit`, CRLF/LF vendor line endings, `internalClass` PHPStan pins for
  `@internal` vendor classes). Activate when registering a vendor patch in a consumer, filing the
  ticket chain for one, removing a retired patch, or editing `patches/`, `extra.patches`,
  `patches.json` or `patches.lock.json`. Writing and documenting a patch and the upstream-facing
  and package-side half (filing the bug and the pull request upstream, the shared package itself,
  its versioning and retirement, the release check, and the upstream-request
  variant) are the `patch-package` skill in the `uams-web/patches-*` repositories.
---
<!--
  Synced from UAMS-Web/uams-claude-skills: shared/.claude/skills/upstream-patch-lifecycle/SKILL.md
  Edit it there, not here; the next sync overwrites this copy.
  Delivered to this repository through the profile(s): php.
-->
<!-- cspell:ignore Packagist retargeted -->

# Carry and retire a vendor Composer patch

A local Composer patch is a debt with a defined payoff schedule. This skill is that schedule: the
four tickets that track it, and the repo-side mechanics of each installment. Every step below has
been paid for once, in `uams-statamic`'s `pest-plugin-mutate` run (UAMS-Web/uams-statamic-archive#1728 → UAMS-Web/uams-statamic-archive#1729 →
[`pestphp/pest-plugin-mutate#38`](https://github.com/pestphp/pest-plugin-mutate/pull/38) → UAMS-Web/uams-statamic-archive#1898),
and each was re-derived from scratch along the way. Follow the checklist instead of re-deriving
it.

**The one-line shape.** Patch locally so we are not blocked → report upstream with the tested
fix in hand → offer that fix as a PR → drop the patch when a release carries it.

**Why patch at all.** Waiting on a maintainer blocks us; patching does not. But a patch resolves
nothing; it needs maintaining, it diverges from upstream every release, and its documentation
keeps describing a problem for as long as we carry it. The only thing that retires a patch is an
upstream fix, and **nothing starts that clock unless we file**.

---

## Where a patch is registered: two forms, and the repository's shape decides

`cweagans/composer-patches` reads patches from either `extra.patches` in `composer.json` or a
separate root-only patches file (`patches.json` is the plugin's default `patches-file`, so no key
is needed to use it). Which one a repository uses is not a style choice:

- **An application, or a plugin nobody installs as a Composer dependency, registers in
  `extra.patches`.** Everything is in one manifest, and `composer validate` guards the lock.
- **A package that another repository installs registers in a root-only `patches.json`, never in
  `extra.patches`** (the one exception is a shared patch package, whose `extra.patches` is its
  purpose: see *Shared patches* below). Composer copies the whole `extra` block verbatim into a consumer's
  `composer.lock`, and the plugin's `Dependencies` resolver reads `extra.patches` out of that lock
  data for **every** package in `packages`, so an inline declaration would leak the package's
  *dev* patches into its consumer and apply them against the consumer's vendor tree. Reading a
  dependency's patches **file** is an unimplemented TODO in that resolver, so the separate-file
  form stays correctly root-only.

The two forms differ in one mechanic: how many lock files a change touches, which *The relock*
below spells out. Everything else in this skill applies to both.

**A locked `uams-web/patches-*` package's own `extra.patches` does not apply itself.** The plugin
resolves a dependency's declared patches only from the lock's `packages`, never `packages-dev`, so
where a consumer requires a patches package in `require-dev` (a package always, an application for
a patch to a development tool, *How a consumer requires it* below), the root registration is the
only thing that applies them. When a release of the package declares a new patch and the consumer moves
its pin, the new patch stays unapplied unless the same change adds it to the root list
(UAMS-Web/aether-redirects#134 measured nine omitted patches that way). The check that catches it
reads the outcome rather than inferring it from where the package is required: it compares each
locked `uams-web/patches-*` package's declared patches (`composer.lock`, `packages` and
`packages-dev`) with the patch `url` values in `patches.lock.json`, which records what
composer-patches resolved, matches by file path, and fails naming each missing file. A package in
`require` (an application's patch to production code, whose declaration the plugin reads itself) and one in
`require-dev` (registered at the root) are judged the same way. It fails, naming the cause, when a
patch is declared and `patches.lock.json` is absent (a `--no-dev` relock deletes it), and passes when
no patches package declares a patch (UAMS-Web/uams-claude-skills#797). A root whose Composer
`config.vendor-dir` is not `vendor` (a repository that keeps a committed runtime autoloader in
`vendor/` and installs its development toolchain into `vendor-dev/`) registers the package's
`vendor/<package>/...` patch paths under that directory, so the check reads the root's
`composer.json` and maps the leading `vendor/` of each declared path to it before comparing; a patch
registered under `vendor/` there fails, naming the path under the configured directory. The
`update-patches-package.mjs` script maps the same way when it registers a patch. A root with the
default is unchanged (UAMS-Web/uams-claude-skills#970):

```bash
node .claude/skills/upstream-patch-lifecycle/scripts/check-registered-patches.mjs
```

It exits 0 when every declared patch is recorded, 1 when one is missing or the lock file is absent,
and 2 when it could not answer (a control failed, or a file is not JSON). The shared `local-ci` runner runs it on its own
as the `patches-registered` job whenever `composer.lock` locks a `uams-web/patches-*` package, with
no `local-ci.json` entry; `"registeredPatches": false` in `local-ci.json` turns that off
(UAMS-Web/uams-claude-skills#768, UAMS-Web/uams-claude-skills#770). In Actions, the
shared reusable chain runs it, as a step of its `synced-files` job, for a caller whose pin carries that
step (UAMS-Web/uams-claude-skills#1064). The `synced-checks.yml` workflow that once ran it separately
(UAMS-Web/uams-claude-skills#1060) is retired, and the sync deletes an unedited copy from each target
(UAMS-Web/uams-claude-skills#1253). A repository with neither the local runner nor the chain runs it only
where it carries a step of its own.

---

## The four-ticket chain

File all four **up front, as a chain**, when the decision to carry a patch is made. Each links
to the next by GitHub's native `blocked_by` dependency, so the tracker itself encodes what is
waiting on what.

| # | Ticket | Mode | Blocked by |
| --- | --- | --- | --- |
| 1 | Write the Composer patch that diagnoses and fixes the bug for us | `afk` | (none) |
| 2 | File the bug upstream | `afk` (a human approves the post) | 1 |
| 3 | Open the upstream PR that closes that upstream issue | `afk` (a human approves the post) | 2 |
| 4 | Update the package and remove our patch | `afk` | 3 |

Tickets 2 and 3 are `afk`, each with a human approving the post, and how they run (the claim
verification and its timing, the two transitions, the cross-repo `blocked_by` recipe, and where to
file) has moved to the `patch-package` skill, which the `uams-web/patches-*` repositories carry
(UAMS-Web/uams-claude-skills#702).
The upstream issue and pull request in tickets 2 and 3 follow the target repository's own issue and
pull request templates, per the
[`verify-claims-before-a-third-party-post`](../rule-verify-claims-before-a-third-party-post/SKILL.md) rule.
Tickets 1 and 4 are ordinary in-repo builds. Ticket 4's package update often arrives as a
Dependabot pull request: then the patch retires on that pull request's branch, per the
[`update-dependencies-ticket`](../update-dependencies-ticket/SKILL.md) skill, and that pull
request closes ticket 4.

**Why the patch comes first, not the report.** Filing after the patch means the report ships a
**tested fix** rather than a suggestion, which is more useful to the maintainer and more likely
to land. On `uams-statamic`'s `pest-plugin-mutate` run the maintainer took the PR exactly as
offered, and the release followed 84 seconds after the merge.

### The two transitions that carry the subtlety

Moved to the `patch-package` skill, which the `uams-web/patches-*` repositories carry (UAMS-Web/uams-claude-skills#702).

### The cross-repo `blocked_by` recipe

Moved to the `patch-package` skill, which the `uams-web/patches-*` repositories carry (UAMS-Web/uams-claude-skills#702).

### Where to file when the upstream tracker is not where you think

Moved to the `patch-package` skill, which the `uams-web/patches-*` repositories carry (UAMS-Web/uams-claude-skills#702).

### Mirrored patches: don't duplicate the chain

Repositories that share a test harness get bitten by the *same* upstream bug. When a patch here
is a mirror of one another repository already carries, **the chain lives where it was first
filed**: filing a parallel four-ticket chain duplicates work and splits the upstream
conversation. This repo then needs only **ticket 4**, its removal ticket, blocked by the
originating repo's chain (or directly by the upstream issue, via the cross-repo edge in the `patch-package` skill).

The cost is drift, and it is real: a mirrored patch outliving its original is a silent debt
nobody is tracking. So the standing rule: **when the originating repository retires its copy,
check the mirror in the same week.** A mirror that was re-targeted to a different version of the
package (a hunk rewritten for the pinned release) cannot be checked with a byte compare; check
its removal criterion instead.

### Shared patches: one package per patched upstream package

Once a second repository needs the same patch, the copies stop being mirrors and become drift.
On 2026-11-05 thirteen repositories carried seven `pest-plugin-mutate` patches, and two of the
seven existed in three and four different versions (`UAMS-Web/uams-claude-skills#548`). The
remedy decided there is **one shared package per patched upstream package**, for example
`uams-web/patches-pest-plugin-mutate`, which every consumer requires in place of its own copies.
A patch is then changed once and released once, and it retires everywhere in one release.

**A patch only one repository needs stays in that repository's own registration.** The package
holds what two or more consumers share. Creating the package repository and tagging and
releasing it are the operator's acts. A new package repository starts from
[`UAMS-Web/patches-template`](https://github.com/UAMS-Web/patches-template), and the steps are
*Starting a patches repository* in the `patches-repository-lifecycle` skill, which the
`uams-web/patches-*` repositories carry.

**A package is read from Packagist, with no `repositories` entry in the consumer**
(`UAMS-Web/uams-claude-skills#1259`, replacing the `vcs` entry decided on 2026-11-11 in
`UAMS-Web/uams-claude-skills#696`). The public `uams-web/patches-*` packages are published on
Packagist, so Composer finds them the way it finds every other package. The packages are public
repositories and the Packagist listing needs no credential. A private package repository would
need GitHub authentication on every machine and CI runner that installs it, and this skill does
not describe one.

#### The package

Moved to the `patch-package` skill, which the `uams-web/patches-*` repositories carry (UAMS-Web/uams-claude-skills#702).

#### Versioning

Moved to the `patch-package` skill, which the `uams-web/patches-*` repositories carry (UAMS-Web/uams-claude-skills#702).

#### How a consumer requires it: what the patch patches decides, then the repository's shape

A package's consumers were decided on `UAMS-Web/uams-claude-skills#548` (option B, measured
there), and an application's on `UAMS-Web/uams-claude-skills#1027`:

- **A patch to production code is required in `require`, in an application.** The plugin applies
  the package's own `extra.patches`, and only from `packages` in `composer.lock`.
- **A patch to a development tool (a test runner, a mutation plugin, an analyzer) may be required in
  `require-dev`, in an application as well as a package, and the root then registers the package's
  patch files by the same `vendor/` path** (in `patches.json`, or in `extra.patches` where the
  application registers its own patches). In `require`, the patch package carries the tool into
  production: `uams-web/patches-pest-plugin-mutate` in `require` moved ten packages into an
  application's production dependencies (`UAMS-Web/roll-call`, measured on
  `UAMS-Web/uams-claude-skills#1027`).
- **A package that another repository installs requires every patch package in `require-dev`, and
  registers it in its own root `patches.json`.** Its root `patches.json` applies when it is the root
  project; downstream, neither the patch package nor the patches are installed, so a dev tool's
  patches never reach the application's production install.

**A patch package in `require-dev` without the root registration is installed and silently not
applied.** Its own declaration sits in `packages-dev`, which the plugin does not read, so the root
list is the only thing that applies it, and nothing applies twice. The registration check above
fails, naming each file, when a declared patch is missing from `patches.lock.json`; run it after any
change to the require or the list.

**A `--no-dev` install of an application using the `require-dev` form installs neither the patch
package nor the tool, and applies nothing.** Measured on macOS (Darwin 27.2.0), Composer 2.11.2,
PHP 8.5.13, `cweagans/composer-patches` 2.0.0, in `UAMS-Web/roll-call` at `524deb6` with
`uams-web/patches-pest-plugin-mutate` v1.6.2 (17 patches, `cweagans/composer-patches` in
`require-dev`): `composer install --no-dev` exited 0 with 99 installs, no `Patching` line and no
`vendor/uams-web/` or `vendor/pestphp/`, and the install hook printed `note:
pestphp/pest-plugin-mutate is not installed, so its 17 locked patch(es) were not checked`. A scratch
copy with `cweagans/composer-patches` moved to `require` (the plugin installed and active, the root
`patches.json` naming a package that is not installed) gave the same result: exit 0, 101 installs,
no `Patching` line. As the control, a plain `composer install` of the same checkout applied all 17,
and the hook printed `Patches: all 17 checked patch(es) are applied in vendor/.` Windows is not yet
measured.

**Either form needs no `repositories` entry in the consumer's root `composer.json`**, an
application's and a package's alike, because the packages are on Packagist. A consumer written
before `UAMS-Web/uams-claude-skills#1259` carries one `vcs` entry per patch package, each with
`"no-api": true`; those entries are removed, one pull request per repository. Leave a `vcs` entry
out when adding a patch package: a `vcs` repository on GitHub is read through `api.github.com`
(one request per tag, branch and commit it meets) unless `no-api` is set, and a CI job that
resolves spends the run's `GITHUB_TOKEN` budget on them.

**A resolve without the entries makes no `api.github.com` request**, the same count as the
`no-api` form. Measured on `UAMS-Web/aether-people` at `e9034b3` (`UAMS-Web/uams-claude-skills#1259`),
Composer 2.11.2 on PHP 8.4.27 under Windows 11, cold Composer home and cache, with the three
`patches-*` `vcs` entries deleted from `composer.json`, by counting the `Downloading https://api.github.com`
lines of `composer update statamic/cms --prefer-lowest --with-all-dependencies --no-security-blocking --no-interaction --no-progress --no-install --no-scripts --no-plugins --no-autoloader -vvv`:

| Run | `api.github.com` requests | Other requests |
| --- | --- | --- |
| `vcs` entries removed | 0 | 249, all to `repo.packagist.org` |
| `vcs` entries present with `no-api` | 0 | 249 to `repo.packagist.org`, 3 `git clone` |
| `vcs` entries present without `no-api` (`UAMS-Web/uams-claude-skills#1242`, `f00c45c`) | 305 | not recorded |

Both zero rows resolved the same patch packages (`patches-pest-plugin-mutate` v1.6.4,
`patches-statamic-cms` v1.5.0, `patches-orchestra-testbench-core` v1.3.0). The counter was shown
able to see the requests it counts: `composer install` of the resulting lock, cold archive cache,
counts 198 `Downloading https://api.github.com/repos/.../zipball/...` lines by the same
expression. Those 198 are archive downloads of locked packages, 3 of them the `patches-*`
packages, and they are the same in both configurations because the lock's `dist` URLs for the
`patches-*` packages are `api.github.com` zipball URLs either way. They are not the 305
metadata requests the `vcs` driver made. Whether an archive download spends the runner's
`GITHUB_TOKEN` budget was not measured. On the personal token used for these runs,
`X-Ratelimit-Used` read 579 before the cold resolve and 596 after the cold install that followed
it, a rise of 17 that includes the session's other requests, so those 198 downloads did not
register as 198 `core` requests there. The runner itself was not measured, and neither was the
wall time of a resolve on one.

The cost of the package form is a list kept in step: when a release adds or retires a patch, a
package consumer edits its `patches.json` entries in the change that adopts the release, keeping
the package's order and description keys. The patch files themselves stay in one place.

#### Moving a consumer to the package

**Moving a consumer that already requires the package to a newer release is one command**,
`scripts/update-patches-package.mjs` in this skill (*Moving to a newer release* below). The
steps that follow are the first adoption, and the manual form of what that script does.

1. **Take out the copies the package now ships**: their entries in `extra.patches` or
   `patches.json`, and their files under `patches/`. A patch only this repository carries stays.
2. **Add no `repositories` entry** (*How a consumer requires it*): Composer finds the package on
   Packagist. A consumer that still carries a `vcs` entry for it from before
   `UAMS-Web/uams-claude-skills#1259` removes the entry in the same change.
3. **Require the package with plugins off**, so the first resolution cannot run before the files
   exist: `composer require --no-plugins uams-web/patches-pest-plugin-mutate:^1.0` for a patch to
   production code in an application, with `--dev` added in a package or for a patch to a
   development tool.
4. **Where the package is in `require-dev`, add its patches to the root registration**, by
   `vendor/uams-web/patches-<package>/patches/<basename>.patch`, in the package's order, with its
   description keys.
5. **`composer patches-relock`, then `composer patches-repatch`**, and `composer update --lock`
   where `composer.json` changed (*The relock* below).
6. **Place a patch this repository keeps on the same upstream package, and prove it applies
   there.** In a package, list it after the shared entries in `patches.json`, and it applies after
   them: prove it with `git apply` of the set in order, then this one, on the pinned upstream tag,
   and re-cut it against the set if it does not apply. In an application, the plugin collects the
   root `extra.patches` before a dependency's (resolver order in 2.0.0, source read), so a kept
   patch applies *before* the shared set: cut it against the bare pinned tag, and prove the set
   still applies after it, or move it into the package. One real install has run a kept patch
   *ahead* of the shared set in a package (the run below): it applied cleanly first and the set
   applied after it. The after order in a package and the application order are not measured in a
   real install (`UAMS-Web/uams-claude-skills#548`, Findings).
7. **Confirm each patch applied** (its description appears in the `composer install -v` output;
   without `-v` the install prints only `Patching <package>`, and with a warm patch cache one
   `Found cached patch` line per patch) and
   run the gate that proves the patched tool works (*Proving it worked*). Commit `composer.json`,
   `composer.lock`, `patches.json` where it changed, and `patches.lock.json` together.

#### Moving to a newer release

```bash
node .claude/skills/upstream-patch-lifecycle/scripts/update-patches-package.mjs     --package uams-web/patches-<package> --release vX.Y.Z --dry-run
```

Drop `--dry-run` to perform it. The script reads the release's `composer.json` at the tag over
REST (`gh`), or from `--manifest <file>`, and works in `--root <dir>` (default: the current
directory). It does what steps 4 and 5 above do, in this order:

1. **Registers** each patch the release declares that the root `patches.json` lacks, in the
   package's order, after the last entry already pointing into `vendor/<package>/` for that
   target, leaving every other entry in place. Only where the package is in `require-dev`: a
   package in `require` is applied from its own declaration, so nothing is registered.
   Entries of a target are keyed by description, so a declared description already in
   `patches.json` is handled by whose file it points at: a file of this package the release no
   longer declares (a renamed file) has its entry updated in place; any other file (a patch the consumer
   carries under that description) is a **conflict**, and the script writes nothing, runs no
   command and exits 1, naming it. A `patches.json` that lists a target's patches as an array is
   refused (exit 2).
2. **Moves the package to the release**: `composer update <package> --with-dependencies
   --no-plugins --no-scripts --with <package>:<version>`. `--no-scripts` is required: the
   install hook `ensure-patches-applied.php` (*The traps already paid for*) would otherwise fail
   the update against the old `patches.lock.json`.
3. **`composer patches-relock`, then `composer patches-repatch`.**
4. **Runs `check-registered-patches.mjs`** and fails when it does.

`--dry-run` prints the plan (each entry it would add, each command) and writes nothing. It
**names but does not remove** a registered entry the release no longer declares, which a person
retires (*Removing a patch*). It does not commit, does not run `composer update --lock`, and its
last step proves registration, not application: `composer patches-repatch` exits 0 when a patch
fails to apply, so finish with a `composer install` from a deleted `vendor/` and commit
`composer.lock`, `patches.json` and `patches.lock.json` together. Exit `0` done, `1` a step or the
check failed, `2` it could not answer (bad arguments, an unreadable file).

Measured on Windows 11 (Composer 2.11.2, PHP 8.4) against `aether-redirects` at `3a774fa`, moving
`patches-pest-plugin-mutate` `v1.4.0` to `v1.5.1`: the plan named the one added patch; the run
exited 0 with the check clean at 18 declared patches; the changed `patches.lock.json` installed
cold, and the previous one failed the same cold install. Without `--no-scripts` the same run
failed at the install hook. macOS and Linux are not yet measured.

**Steps 2, 3 and 5 were run in this order on one real package consumer** (through a `vcs` entry, the form this skill used before `UAMS-Web/uams-claude-skills#1259`, so the table's step 2 and its `from vcs repo` line describe that form, not the current one), 2026-11-11 on macOS 27.3,
PHP 8.4.27, Composer 2.11.1, `cweagans/composer-patches` 2.0.0, against
`uams-web/patches-pest-plugin-mutate` v1.0.0. The consumer was a scratch clone of
`UAMS-Web/aether-wordpress-importer-cleanup` at `436ca68`, with the package taken out of
`require-dev` by hand to stand in for one not yet moved. Steps 1 and 4 were already in place
there: its `patches.json` listed the seven shared patches by `vendor/` path, after its own one
patch (`pest-class-constant-coverage.patch`), which therefore applied first:

| Step | Result |
| --- | --- |
| `composer config repositories.patches-pest-plugin-mutate vcs <url>` | exit 0, the entry above |
| `composer require --dev --no-plugins -vvv uams-web/patches-pest-plugin-mutate:^1.0` | exit 0; `Locking uams-web/patches-pest-plugin-mutate (v1.0.0) from vcs repo`, and `Reading composer.json of uams-web/patches-pest-plugin-mutate` printed 2 times |
| `composer patches-relock`, `composer patches-repatch` | exit 0 each; `patches.lock.json` lists 8 patches, each `patches-file:patches.json` |
| `vendor/` moved aside, `composer install` | exit 0, all 8 patches applied from a warm patch cache |
| `vendor/` moved aside again, `composer install -v` | exit 0, the 8 descriptions printed in `patches.json`'s order |

The `Reading composer.json of uams-web/patches-<package>` line is what tells the `vcs` driver from
Packagist, and only while Composer resolves at `-vvv` (a `require`, an `update`, or an install
with no `composer.lock`). A `composer install` from a lock prints it 0 times either way: both
installs in the table did. The control for a resolution is recorded on
`UAMS-Web/aether-wordpress-importer-cleanup#71`, which adds the same entry: `composer install -vvv`
with `composer.lock` removed prints the line 2 times on its branch, and 0 times from `main`, which
has no entry and resolves from Packagist.
The application form, and a cold patch cache through the `vcs` entry, were not measured, and the Packagist form is measured for the resolve only (*How a consumer requires it*), not for patch application. Where
`require` misbehaves, the fallback is the measurement's original bootstrap, scoped to the package
(`composer update uams-web/patches-<package> --no-plugins`).

#### `patches.lock.json` in a consumer

The consumer's `patches.lock.json` records each shared patch with its resolved `url` and its
`sha256`, and a `provenance` of `dependency:<upstream package>` in an application or
`patches-file:patches.json` in a package. It **must be committed**: the first resolution runs
before the package is installed, so with no committed `patches.lock.json` a plain
`composer update` aborts with `The "vendor/..." file could not be downloaded`, which is why the
migration steps above require with plugins off and then relock and repatch. Once both lock files
are committed, a `composer install` from a deleted `vendor/` patches cleanly, with a warm or a cold
patch cache.

**A committed `patches.lock.json` is read, never re-resolved**, so adopting a new package release
is not an ordinary dependency update. In 2.0.0 (source read) the plugin loads the patch list from
the lock whenever the lock exists (`loadLockedPatches()` in `src/Plugin/Patches.php`), never checks
it for freshness, and fetches each patch against its locked `sha256`. After a release that changes
a patch, a machine with the old patch cached applies the old text and one without it fails on a
hash mismatch; after a release that retires a patch, the lock still names it against the moved
upstream package. So each adoption repeats the bootstrap: in a package, edit `patches.json` to
match the release first; then
`composer update uams-web/patches-<package> --with-dependencies --no-plugins`,
`composer patches-relock`, `composer patches-repatch`, and a `composer install` from a deleted
`vendor/` to show it applies cold. **A Dependabot pull request for the package needs those steps
on its branch before it merges.** The end-to-end behavior is not yet measured.

#### Retirement

The package side moved to the `patch-package` skill, which the `uams-web/patches-*` repositories carry (UAMS-Web/uams-claude-skills#702).

**In each consumer the order of *Removing a patch* below still applies**: the retired entry
leaves `patches.json` (in a package) and `patches.lock.json` is relocked in the same change that
moves the package and the upstream package, by the adoption steps under *`patches.lock.json` in a
consumer*. When the last patch retires, each consumer removes the package in one change, requiring
the upstream package directly only if it did before (`pest-plugin-mutate` arrives through
`pestphp/pest`). Where no other patch remains, the consumer also removes `patches.json`,
`patches.lock.json` and `cweagans/composer-patches`, as *Removing a patch* says.

**The four-ticket chain lives once, where the package does.** Consumers carry no removal ticket of
their own for a patch the package ships; a consumer's open item is adopting the release that
retires it.

---

## The mechanics

### Where the moving parts live

| Thing | Path |
| --- | --- |
| Patch files | `patches/<basename>.patch` |
| Registration | `extra.patches` in `composer.json`, or a root-only `patches.json` (see above |
| Patch SHA-256s and the set `_hash` | `patches.lock.json` |
| Composer's own manifest hash | `composer.lock` → `content-hash` |
| The plugin itself | `cweagans/composer-patches ^2.0` in `require-dev` + `allow-plugins` |
| The install-time patch check | `post-install-cmd` and `post-update-cmd` running `.claude/skills/upstream-patch-lifecycle/scripts/ensure-patches-applied.php` (see *The traps already paid for*) |
| Per-patch narrative + removal checklist | `patches/README.md` where the repository has one; otherwise the entry's description key and the decision log (annotated on retirement, never pruned; removal step 11 expects that hit) |
| PHPStan pins for vendor-guard tests | `internalClass` `ignoreErrors` in `phpstan.neon.dist` |

### Adding a patch

Writing a patch and documenting it moved to the `patch-package` skill, which the `uams-web/patches-*` repositories carry, since a patch is created in its `patches-*` repository (UAMS-Web/uams-claude-skills#702). A consumer that registers a patch, its own or the shared package's, then follows these steps:

1. Register the path, under `extra.patches.<vendor/package>` in `composer.json`, or under
   `patches.<vendor/package>` in `patches.json`. **The key is the description**, and it must name
   the temporariness and the tracking ticket, matching the existing entries:
   `"… (temporary; see #1814)"`, and, where there is no `patches/README.md` to hold it, the
   removal criterion too: `"… (temporary; drop once <upstream> ships a fix; tracked in #N)"`.
2. `composer patches-relock --no-interaction`
3. `composer update --lock --no-interaction` **if `composer.json` changed**: see *The relock*
   below. With `extra.patches` it always did; with `patches.json` only adding the plugin itself
   changes it.
4. `composer validate --no-check-publish`: expect no `# Lock file errors` section. ("No license
   specified" is a pre-existing general warning in some repositories.)
5. `composer install -v` and confirm the patch applies: the patch's description appears in the
   output (without `-v` it does not).
6. Name the gate that proves the patched tool works (see *Proving it worked*.
7. `vendor/bin/pint --dirty`.

### The relock, and when it is two lock files

`composer patches-relock` rewrites **`patches.lock.json`** (the per-patch SHA-256s and the set
`_hash`). It does **not** touch **`composer.lock`**.

Composer folds the whole `extra` block into `composer.lock`'s `content-hash`. So **with
`extra.patches`, adding, editing, or removing an entry leaves that hash stale: the removal
direction is exactly as much of a change as the addition**: and every patch change is a two-step
relock: `composer patches-relock`, then `composer update --lock --no-interaction`, which recomputes
the hash and moves no dependency.

**With a separate `patches.json`, the relock is usually one step**: Composer never hashes that
file, so editing it leaves `composer.lock` correct. `composer update --lock` is needed only when
`composer.json` itself changes, most often when the last patch retires and
`cweagans/composer-patches` comes out of `require-dev`.

Skip the second step when it is due and the symptom is every `composer install` on every machine
warning *"The lock file is not up to date with the latest changes in composer.json"* forever. The
same applies to any other `composer.json` key feeding the hash: `name`, `require*`, `autoload*`,
`config`, `extra`, not just patches. Where the repository's CI or local runner has a
`composer validate` job, that job is the gate for this; where it does not,
`composer validate --no-check-publish` is a manual step, so run it.

### Checking whether the fix shipped

Moved to the `patch-package` skill, which the `uams-web/patches-*` repositories carry (UAMS-Web/uams-claude-skills#702): the release check.

### Removing a patch: the order is load-bearing

**The patch comes out before the package moves.** An upstream fix usually rewrites the same
hunk the patch does, so update the package first and the patch no longer applies, and a patch
that fails to apply fails `composer install` **for everyone, including a fresh CI checkout**.
Nothing in the tooling hints at the ordering; you find out by breaking the build. Whether or not
the repository sets `composer-exit-on-patch-failure`, treat a failed apply as fatal and keep the
ordering: a patch that silently fails to apply while still registered is a green run validating
unpatched code.

1. Delete `patches/<basename>.patch`.
2. Drop the entry from the registration (`extra.patches` or `patches.json`). Remove the whole
   package key only if this was its last patch. If it was the last patch **overall** and nothing
   else needs the plugin, also drop `patches.json` (where used), `patches.lock.json`, and
   `cweagans/composer-patches` from `require-dev`, that last step touches `composer.json`.
3. `composer patches-relock --no-interaction`
4. `composer update --lock --no-interaction`; always with `extra.patches`; with `patches.json`
   only if step 2 touched `composer.json`.
5. **Only now:** `composer update <vendor/package>`. Targeted, not a bare `composer update`:
   every other package moves through its own Dependabot pull request. A transitive package
   (`pest-plugin-mutate` is pulled in by `pestphp/pest`, not listed in `require-dev`) is still
   targeted by name. **When the update is a Dependabot pull request**, the package has already
   moved on its branch and that branch is unmerged, so nothing reaches `main` out of order: do
   steps 1 to 4 and 6 to 11 on that branch, and this step is the bump it already carries (the
   [`update-dependencies-ticket`](../update-dependencies-ticket/SKILL.md) skill).
6. Delete the patch's own **guard test**: the one asserting the patch is present in `vendor/`,
   along with the `internalClass` `ignoreErrors` entries in `phpstan.neon.dist` pinned to its
   path. **Do not leave it behind:** a guard goes red the moment the patch retires, which is the
   property that makes it useful and the reason it cannot outlive the patch. A shared
   *regression* gate is a different thing and stays, that is what step 10 runs to prove the stock
   package still works.
7. Remove the patch's narrative: its `patches/README.md` section, or its `_comment` entry.
8. `composer validate --no-check-publish` exits 0.
9. Cold verify: `rm -rf vendor && composer install` exits 0 and every **remaining** patch still
    applies.
10. Run the gate that exercises the now-unpatched tool, and **see it green**: see *Proving it
    worked* below. Assuming it is fine is how a silent regression ships.
11. Nothing outside the historical record still names the patch. A retirement annotates the
    repository's decision log (`docs/DECISIONS.md` where it has one) rather than deleting the
    entry, because a decision log records what was decided and deleting an entry falsifies it;
    that annotated entry is the one place the basename should survive, and step 7 has already
    removed the narrative everywhere else. Check both halves, so the sweep is shown to tell the
    two apart:

    ```bash
    git grep -n <basename> -- . ':(exclude)docs/DECISIONS.md'   # must print nothing
    git grep -n <basename> -- docs/DECISIONS.md                 # must still find the annotated entry
    ```

    The first is the criterion. The second is its control: if it also prints nothing, either the
    decision log was pruned, which this step forbids, or the basename is spelled differently from
    what was searched, and the first command's silence proves nothing. In a repository with no
    decision log, the first command without its `:(exclude)` argument is the whole check.

A patch can also retire without any of this, by silently ceasing to apply because upstream fixed
it on their own. Drop it the same way and record *why*, in the narrative where the repository
has one, otherwise in the commit.

### Proving it worked

Name the gate that exercises the patched tool, and run it, before and after.

- **When a CI job already exercises it, that job is the regression check.** For a
  `pest-plugin-mutate` patch that is a mutation run asserting a **non-zero mutation count *and* a
  100% score**, because Pest exits `0` on `0 Mutations for 0 Files created`: an exit code alone
  passes straight through the exact false green such a patch exists to prevent. Read the summary,
  don't trust `$?`. No new test is needed, but it must be **run and seen green**, not assumed.
- **When no such gate exists, write a vendor-assertion test** that goes red the moment the patch
  retires.
- **When the patch is about a bound actually firing, assert behavior, not source.** A source match
  proves a line is present, not that a timeout fires.
- **Run a negative control.** Revert the fix in `vendor/` by hand and confirm the gate goes red
  for the *right reason*, then restore and confirm green. **Copy the file aside first:
  `cp vendor/.../File.php "$SCRATCH/File.php"`; never `git stash`**, which is shared across every
  worktree ([`worktrees`](../rule-worktrees/SKILL.md)). Verify the restore with `cmp -s`. Per the
  [`adversarial-review`](../rule-adversarial-review/SKILL.md) rule, a green result that would have
  been green either way proves nothing.

The mutation run needs a coverage driver.

### The traps already paid for

- **A reused `vendor/` does not re-apply a changed patch.** `cweagans/composer-patches` 2.0.0
  applies a package's patches only when that package itself is installed or updated (its
  `POST_PACKAGE_INSTALL` and `POST_PACKAGE_UPDATE` handlers), and records nothing about what it
  applied. So any change to the patch set that leaves the patched package's version alone never
  reaches a working copy that already has the package: a patch added or edited in `extra.patches`
  or `patches.json`, a `uams-web/patches-*` release that adds or changes a patch, or a first
  `patches.lock.json`. `composer install` installs or upgrades the patches package, leaves the
  target unpatched, and exits 0; every later install reports "Nothing to install, update or
  remove". The run then validates the **previous** patch set and reports green. Measured on
  2026-11-19 (UAMS-Web/uams-claude-skills#850, macOS, Composer 2.11.1): a `UAMSWP-Find-a-Doc`
  working copy installed at the parent of `052f5215` (UAMS-Web/UAMSWP-Find-a-Doc#1389, which locked
  `uams-web/patches-patchwork` v1.0.0 (since renamed `uams-web/patches-antecedent-patchwork`) and `uams-web/patches-pest-plugin-mutate` v1.4.0 against
  unchanged `antecedent/patchwork` 2.2.4 and `pestphp/pest-plugin-mutate` v5.0.2) and then fast-forwarded and
  installed held none of the 15 locked patches, where a `composer install` from a deleted
  `vendor/` at the same commit held all 15.

  **The install-time check closes it.** `scripts/ensure-patches-applied.php` in this skill checks
  every patch `patches.lock.json` records against `vendor/` by content (it reverse-applies each
  package's patches, last first, to a scratch copy of the files they touch, comparing whitespace
  exactly, and never writes `vendor/` to check; an earlier patch on the same file as a missing
  one is reported undetermined rather than missing), and runs `composer reinstall <packages>` for any package that lacks one,
  then checks again and fails if a patch is still missing. Wire it into both install hooks:

  ```json
  "scripts": {
      "post-install-cmd": [
          "Composer\\Config::disableProcessTimeout",
          "@php .claude/skills/upstream-patch-lifecycle/scripts/ensure-patches-applied.php"
      ],
      "post-update-cmd": [
          "Composer\\Config::disableProcessTimeout",
          "@php .claude/skills/upstream-patch-lifecycle/scripts/ensure-patches-applied.php"
      ]
  }
  ```

  **The `Composer\Config::disableProcessTimeout` entry keeps the hook inside Composer's limit**
  (UAMS-Web/uams-claude-skills#920). Composer ends a script that outlasts `process-timeout`
  (300 s by default), and the reinstall runs inside the hook, so a run that reinstalls several
  packages can pass it: observed on `UAMS-Web/aether-redirects#153` (Windows 11, PHP 8.4), where
  a run reinstalling three packages stopped with `exceeded the timeout of 300 seconds`. The
  entry lifts the limit for the script after it in the same list, and the script does not bound
  its own run. Measured on Windows 11 with Composer 2.11.2 and PHP 8.4.27, `composer run-script
  post-install-cmd` over a script that sleeps 8 s under `COMPOSER_PROCESS_TIMEOUT=3`: without the
  entry it stops with "The following exception is caused by a process timeout" and exits 1; with
  the entry it prints the script's output and exits 0. A run past the real 300 s default is not
  measured, and neither is another platform. A consumer already wired without the entry adds it
  to both lists.

  A correctly patched `vendor/` passes with nothing reinstalled. `--check` reports without
  reinstalling (exit 1 when a patch is missing). It does not check a remote patch url, skips a
  package that is not installed, exits 0 with a warning where `git` is unavailable (2 with
  `--check`), and `composer install --no-scripts` bypasses it. Windows is not yet measured.
  Without the hook, fix a working copy by reinstalling the patched packages:
  `composer reinstall <vendor>/<package>`.
  **Not `composer patches-repatch`**: it runs its inner install through
  `$application->run()` and then `return 0` unconditionally, discarding that call's exit code
  (`cweagans/composer-patches` 2.0.0, `RepatchCommand.php:57-62`), so a patch that fails to
  apply still exits 0. Remote CI installs cold, so it re-patches every time; **your warm local
  tree is the one that lies**, unless the local runner has its own safety net.
- **`patch --dry-run` without `-N` cannot say whether a patch is applied, so its exit status
  means nothing here.** Used to decide "is this patch already in `vendor/`?", the bare probe
  answers on a platform-specific prompt rather than on the file. Measured on macOS
  (Darwin 25.6.0, the BSD `patch`) against `vendor/statamic/cms`, both arms run unflagged:
  `patch -p1 --dry-run` and `patch -p1 -R --dry-run` each exit `0`, and the forward arm prints
  `Reversed (or previously applied) patch detected! Assume -R? [y]` and still exits `0`. Across
  21 patches the unflagged probe reported both-arms-succeed on 20 and both-arms-fail on 1, so it
  never separated an applied patch from an unpatched one. With `-N` (`--forward`) the forward arm
  separates them:

  | tree | `patch -p1 -N --dry-run` | output |
  | --- | --- | --- |
  | patch applied | exit `1` | `Ignoring previously applied (or reversed) patch.` |
  | unpatched upstream (v6.37.0) | exit `0` | `patching file ...` |

  Measured on Windows 11 under Git Bash (GNU patch 2.7.6), against a one-hunk toy file rather
  than `vendor/`, with stdin at EOF and `-i <patch>`: on an applied tree the unflagged forward
  probe exits `1` after printing `Assume -R? [n]` and `Apply anyway? [n]` (the prompt defaults to
  no, where the macOS prompt defaults to yes), and `-N` exits `1` with `Skipping patch`; on an
  unpatched tree both exit `0`. So the two platforms disagree about the unflagged probe, which is
  the reason to rule it out rather than pick whichever reading the local machine gives. With
  stdin on a terminal the unflagged probe also waits at the prompt. **Always pass `-N`, and read
  both arms**: `-N` forward must exit `1` on an applied tree and `0` on an unpatched one, which
  is a two-sided result no single exit status can stand in for. Running only the arm that
  confirms the expected state is the shape [`an-empty-result-is-not-evidence`](../rule-an-empty-result-is-not-evidence/SKILL.md)
  rules out. The `-R --dry-run` arm is not a substitute: on macOS it exits `0` on both trees,
  and on the Windows toy file it exits `0` on an applied tree and `1` on an unpatched one only
  because the prompt defaults to no (`Ignore -R? [n]`).

  **To evidence that a patch is applied, probe for its added line instead of its exit status.**
  Take a line the patch adds (a `+` line in the hunk) and search the patched file for it with a
  fixed-string match (`grep -F`), then run the same search against a file known to be unpatched
  as the control. **The first added line is not always unique to the patch:**
  `patches/statamic-updates-overview-badge.patch` adds a line that already exists upstream, so
  its first added line matches an unpatched file too. Choose an added line that the control
  file lacks, and confirm the control count is `0` before reading the patched count. Any
  `patch --dry-run` in a script or ticket that decides "applied or not" carries `-N` for the
  reason above, and states the platform it was measured on.
  The sibling trap above is the same shape: a status that reports on the wrapper, not the work.
- **A stale `vendor/` also fakes out `composer outdated` and `composer audit`.** Verified
  2026-08-05 in `wordpress-importer`: the primary checkout had `pestphp/pest` `4.7.4` installed
  against a lock holding `v5.0.2`, and `cweagans/composer-patches` was not installed at all. Run
  `composer install` before believing any of those three commands.
- **`composer install` writes vendor files CRLF on Windows and LF on Linux CI.** Any test
  assertion spanning a newline passes on one platform and fails on the other. Assert
  single-line substrings, and where a patch's signature is inherently multi-line, count
  occurrences instead (`substr_count(...)`) rather than matching a multi-line block.
- **Testing `@internal` vendor classes needs path-pinned `internalClass` entries in
  `phpstan.neon.dist`.** `pest-plugin-phpstan`'s `PestInternalClassAccessIgnoreExtension`
  whitelists Pest's *own* internals at their intended call sites and nothing else, so a browser
  plugin class or a PHPUnit exception still errors at `level: max`. Pin by `path:` (or an
  exact-class `message:`) so internal-class misuse anywhere else still fails, and list the pin in
  the patch's removal checklist so it dies with the test.

### API budget

Every issue operation in the chain has a REST equivalent, and the dependency endpoints (the cross-repo recipe in the `patch-package` skill) are
REST-only anyway. Use them per the [`github-api-budget`](../rule-github-api-budget/SKILL.md) rule:
`gh issue create`, `gh issue edit`, `gh issue close`, and all of `gh project *` are GraphQL, and
the project board has no REST surface at all, so a GraphQL call spent creating a chain ticket
is one the board may not have later.

---

## The upstream-request variant: nothing to retire

Moved to the `patch-package` skill, which the `uams-web/patches-*` repositories carry (UAMS-Web/uams-claude-skills#702).

---

## The DRY line

This skill owns the **lifecycle** and the **ticket shape**, and nothing else.

- **The upstream-facing and package-side work** (writing and documenting a patch, tickets 2 and 3,
  the shared package, its versioning and retirement, the release check,
  and the upstream-request variant) is the
  `patch-package` skill in the `uams-web/patches-*` repositories (UAMS-Web/uams-claude-skills#702).
- **Per-patch detail**: what each patch does, why it exists, its retirement condition, and its
  own removal checklist, stays with the patch: `patches/README.md` where the repository has
  one, otherwise the registration's description key, `patches.json`'s `_comment`, or the decision
  log. Add a section there for a new patch; do not restate one here, and do not create a second
  home for it.
- **Issue and PR *style*:** titles, section inventory, acceptance criteria, the `afk`/`hitl`
  labels themselves, stay in the [`writing-issues`](../writing-issues/SKILL.md) and
  [`writing-pull-requests`](../writing-pull-requests/SKILL.md) skills.
- **What is verified before an upstream post, and how** stays in the
  [`verify-claims-before-a-third-party-post`](../rule-verify-claims-before-a-third-party-post/SKILL.md)
  rule; the `patch-package` skill keeps only when the checks run in the chain.
- **Which API surface to spend** stays in the
  [`github-api-budget`](../rule-github-api-budget/SKILL.md) rule.
- **The pre-ship review and the mutation/negative-control discipline** stay in the
  [`adversarial-review`](../rule-adversarial-review/SKILL.md) rule; the coverage driver `--mutate`
  needs is the repository's coverage-driver skill, named under *Proving it worked*.
- **Dependency updates** are Dependabot's. Re-confirming the patch stack on every Dependabot pull
  request that changes `composer.lock` is the
  [`update-dependencies-ticket`](../update-dependencies-ticket/SKILL.md) skill, that is where
  you *notice* a patch has become retirable or broken.
