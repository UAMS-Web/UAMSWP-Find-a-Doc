---
name: repository-settings
description: >-
  The baseline GitHub settings for a UAMS-Web repository: merge methods and the squash commit
  defaults, branch deletion and update-branch, auto-merge, the feature toggles, Actions
  permissions, the `RUN_REMOTE_CI` variable's reach, the secrets a pull-request workflow needs in
  both stores, Dependabot, the code security configuration and secret scanning, and the rules on
  the default branch, each with its value for a public and a private repository, where it is set,
  and why. Also the open questions the project owner has not decided, the rows the organization
  could set instead of each repository, a checklist for moving a repository to public, and a
  read-only `check-repository-settings.mjs` that prints every departure from the baseline, and
  `apply-addon-settings.mjs` and `apply-repository-settings.mjs`, which bring a new add-on, plugin or `patches-*` repository to it with the owner's yes.
  Activate when creating a repository, moving one to public, changing a repository or
  organization setting, auditing settings across repositories, or when asked why a repository
  is set the way it is.
---
<!--
  Synced from UAMS-Web/uams-claude-skills: shared/.claude/skills/repository-settings/SKILL.md
  Edit it there, not here; the next sync overwrites this copy.
  Delivered to this repository through the profile(s): core.
-->
<!-- cspell:ignore Larastan Packagist slurpfile -->

# Repository settings

Repository settings are not in any repository's tree, so nothing a pull request reviews shows them, and each one is whatever someone last set by hand. The three moves to a new public repository (`UAMS-Web/uamswp-migration-api-archive#465`, `UAMS-Web/wordpress-importer-archive#1244`, `UAMS-Web/uams-statamic-archive#2649`) each read the same settings off the old repository and recreated them one at a time. This skill writes them down once: a baseline, the questions it leaves open, and a checker that reports where a repository departs from it.

The checker reads and never writes. Changing a setting, in a repository or for the organization, is the project owner's decision, and each departure it reports is one to raise, not one to fix on sight. The one command that writes is `apply-addon-settings.mjs`, with its profile entry point `apply-repository-settings.mjs`, for a new add-on, plugin or `patches-*` repository (*Applying the standard to a new add-on or plugin*), and it asks first.

## Where a setting lives

| Level | What it holds | Read with an ordinary token |
| --- | --- | --- |
| Organization rulesets | `deletion`, `non_fast_forward` and `pull_request` on the default branch (rulesets `24525022` and `24525074`) and the required checks (one ruleset for each `required_checks` value, see *The `required_checks` property*); the default-branch ones reach the repositories whose `ruleset_family` custom property holds `base` (see *The ruleset family property*), the required-checks ones those whose `required_checks` property holds their value | no: `orgs/UAMS-Web/rulesets` needs `admin:org`; `repos/{o}/{r}/rules/branches/{branch}` shows the effective rules |
| Organization code security configurations | Dependabot alerts and security updates, secret scanning, push protection, non-provider patterns and validity checks | yes: `orgs/UAMS-Web/code-security/configurations` |
| Organization Actions settings | whether Actions runs, which actions are allowed, the default workflow token permissions | no: needs `admin:org`; `repos/{o}/{r}/actions/permissions` and `.../permissions/workflow` show the effective values. Every target reads the same values, which is what an organization default produces; the organization setting itself is not confirmed |
| Organization variables and secrets | `RUN_REMOTE_CI`, scoped to private repositories | no: needs `admin:org`; `repos/{o}/{r}/actions/organization-variables` lists the ones that reach a repository |
| Organization `.github` repository | community health files and the default issue and pull-request templates | not read by the checker |
| The repository | merge methods and their commit defaults, branch deletion, update-branch, auto-merge, the feature toggles, its own secrets and variables, `.github/dependabot.yml`, and any ruleset it carries alone | yes |

The organization defaults for code security, read on 2026-10-28 from `orgs/UAMS-Web/code-security/configurations/defaults`:

- **A new public repository** gets **GitHub recommended** (id 17, not enforced). It turns on secret scanning, push protection, non-provider patterns, validity checks and Dependabot alerts, and leaves security updates `not_set`.
- **A new private repository** gets **Dependabot only** (id 281426, enforced). It turns on Dependabot alerts and security updates and turns off all four secret-scanning settings.

Because that configuration is enforced, a repository carrying it refuses a change to secret scanning with `422 An enforced security configuration prevented modifying secret scanning enablement`. The new `uamswp-migration-api` carried it after being created and made public the same day, and refused until an organization owner attached a configuration that includes secret scanning (`UAMS-Web/uamswp-migration-api-archive#468`).

## The baseline

One row per setting the checker reads, in the order it reads them. *Public* and *Private* are the expected values; a row gives one value where they agree. *Set at* says which level from the table above decides it. Read 2026-10-28 across the 51 sync targets in `shared/manifest.json` (19 public, 32 private).

| Row | Public | Private | Set at | Reason |
| --- | --- | --- | --- | --- |
| `allow_squash_merge` | true | true | repository | Squash is the one merge method: see the next two rows. |
| `allow_merge_commit` | false | false | repository; an organization ruleset can enforce it (Proposals) | Each pull request lands as one commit whose message is its title and body. The `pre-merge-check` rule (step 6) and the `github-api-budget` rule read closing keywords and plumbing from that body because it becomes the message. The three moves recreated it exactly. |
| `allow_rebase_merge` | false | false | repository; an organization ruleset can enforce it | As above. |
| `squash_merge_commit_title` | PR_TITLE | PR_TITLE | repository only | The title is what `writing-pull-requests` writes for the release notes and the history. |
| `squash_merge_commit_message` | PR_BODY | PR_BODY | repository only | The body becomes the commit message, which is what the `pre-merge-check` rule's step 6 enumerates and step 7 sweeps. With `COMMIT_MESSAGES` the branch commits land instead, and the body's `Closes #N` is not in the message. |
| `allow_auto_merge` | false | false | repository only | A merge follows the written check in the `pre-merge-check` rule. Auto-merge would merge on green checks alone. Every target reads false. |
| `delete_branch_on_merge` | true | true | repository only | A merged pull request leaves its head branch behind otherwise, and a new add-on repository starts with the setting off (`UAMS-Web/uams-claude-skills#1297`). The apply command turns it on. The gate repositories kept it off until then, because a pull-request body links its files by the absolute head-branch URL and a deleted branch breaks those links in its own pull request (`uamswp-migration-api` D-077, `UAMS-Web/uams-statamic-archive#2177`); a repository that still holds that decision reads as a departure here until its decision is revisited. |
| `allow_update_branch` | true | open question | repository only | Public: on wherever `main` requires checks, so a pull request opened before the checks existed can be brought current from its page (project owner, 2026-10-27, `UAMS-Web/aether-wordpress-importer-cleanup#12`). Private: see *Open questions*. |
| `web_commit_signoff_required` | false | false | repository; the organization can require it | Commits carry the `writing-commits` footer, and nothing in the shared conventions asks for a `Signed-off-by` line. Every target reads false. |
| `has_issues` | true | true | repository only | Issues are the tracker (`writing-issues`). |
| `has_projects` | true | true | repository only | Every target reads true. The board is the organization's project 1, and whether turning the repository toggle off affects an issue's card there is not measured, so it stays on. |
| `has_wiki` | open question | open question | repository only | See *Open questions*. |
| `has_discussions` | false | false | repository only | Questions go to issues. Every target reads false. |
| `actions_enabled` | true | true | organization Actions settings | Every target reads true. The local CI runner replaces remote runs in a private repository through `RUN_REMOTE_CI`, not by turning Actions off, so a workflow such as `clear-handed-back.yml` still runs. |
| `allowed_actions` | all | all | organization Actions settings | The shared templates use `actions/checkout`, `actions/setup-node`, `actions/cache` and `shivammathur/setup-php`. Every target reads `all`. |
| `default_workflow_permissions` | write | write | organization Actions settings | Every target reads `write`. Each of the seven shared workflow templates declares its own `permissions:`, so the default reaches only a workflow that declares none. See *Proposals*. |
| `can_approve_pull_request_reviews` | true | true | organization Actions settings | Every target reads true. No ruleset requires an approving review (`pre-merge-check`), so an approval from a workflow gates nothing. See *Proposals*. |
| `run_remote_ci` | not visible | visible | organization variable `RUN_REMOTE_CI`, scoped to private repositories | Private repositories validate with the local CI runner and keep their Actions jobs behind this variable (`local-ci`). It does not reach a public repository, whose remote jobs run on every pull request (`UAMS-Web/uamswp-migration-api#7`). |
| `ci_workflow_gate` | not applicable | no ci.yml or ci.yml disabled or gated | the repository's `.github/workflows/ci.yml`, and its registration in Actions settings | A private repository validates with the local runner, so its `ci.yml` is deleted, disabled, or reads `RUN_REMOTE_CI`; a copy that names none runs the whole chain on every pull request while the variable is off (`UAMS-Web/uams-claude-skills#1016`, measured on a repository made from the plugin template: 25 jobs on three operating systems). The checker reads the file's text for the name and does not judge where the gate sits. A public repository runs its chain on every pull request, so the row does not apply. |
| `pull_request_secrets` | not used or in both stores | not used or in both stores | repository secrets, or an organization secret | A pull request Dependabot opens reads the Dependabot secrets store, not the Actions one. So a secret a pull-request workflow reads, `COMPOSER_AUTH_TOKEN` for the private submodules and packages, is set in both, or Dependabot's runs fail where everyone else's pass (`UAMS-Web/uams-statamic-archive#2657`). The checker knows only the names in `PULL_REQUEST_SECRETS`. |
| `vulnerability_alerts` | enabled | enabled | organization code security configuration | Both configurations turn Dependabot alerts on. |
| `automated_security_fixes` | enabled | enabled | organization code security configuration, or the repository | Every target reads enabled, and one public target reads it paused, which the checker reports as `paused`. "Dependabot only" turns them on, and "GitHub recommended" leaves them `not_set`, so on a public repository the repository's own setting decides. |
| `dependabot_version_updates` | open question | open question | the repository's `.github/dependabot.yml` (or `.yaml`) | See *Open questions*. The file copies with the tree. |
| `code_security_configuration` | GitHub recommended | Dependabot only | organization code security configuration | The organization's defaults, above. The public one attached on the switch for `aether-wordpress-importer`, `aether-wordpress-importer-cleanup` and `uams-statamic`; the new `uamswp-migration-api` kept the private one until an organization owner changed it (`UAMS-Web/uamswp-migration-api-archive#468`). |
| `secret_scanning` | enabled | disabled | organization code security configuration | Public: GitHub recommended turns it on, and every public repository published here was read back with it on. Private: Dependabot only turns it off and is enforced. |
| `secret_scanning_push_protection` | enabled | disabled | organization code security configuration | As above. GitHub's own check on pushes to a public repository refused the migration API's first snapshot push with `GH013` while this setting read off (`UAMS-Web/uamswp-migration-api-archive#468`), so that refusal is not evidence the setting is on. |
| `secret_scanning_non_provider_patterns` | enabled | disabled | organization code security configuration | As above. |
| `secret_scanning_validity_checks` | enabled | disabled | organization code security configuration | As above. |
| `rule_deletion` | present | present | organization ruleset `24525022` (`main: no deletion or force push`) | `pre-merge-check`, *Why this is a standing order* (`UAMS-Web/uams-statamic-archive#2016`). The ruleset targets the `ruleset_family` property, so a new repository receives it by being given a value that includes it. |
| `rule_non_fast_forward` | present | present | organization ruleset `24525022` | As above. |
| `rule_pull_request` | present | present | organization ruleset `24525074` (`main: pull request required`) | `pre-merge-check`, *Why this is a standing order*; the `closing-a-ticket` rule's step 1. |
| `rule_required_status_checks` | Attribution footer, CI, Closing keywords | none | the organization rulesets of the `required_checks` values `pr-body` and `ci-aggregate` for the Statamic add-ons; a repository ruleset for `aether-wordpress-migration-api` (`25835660`) and `aether-wordpress-importer` (`25970115`) | Public: `main` requires the `code-quality` skill's three contexts, which `apply-required-checks-ruleset.mjs` applies (`UAMS-Web/uamswp-migration-api#7`, `UAMS-Web/aether-wordpress-importer-cleanup#12`, `UAMS-Web/uams-statamic#337`). Private: remote CI is off (`RUN_REMOTE_CI`), so a required check would either block every merge or pass without running, depending on whether `CI` carries the switch (`pre-merge-check`, *Making CI a merge gate*), and the local runner is the gate. |
| `ruleset_family` | agrees | agrees | organization custom property `ruleset_family` on the repository | Reads `repos/{o}/{r}/properties/values` and compares the value (unset reads `none`) with the organization-sourced rules in effect: `deletion`, `non_fast_forward`, `pull_request` and the required check contexts, each from a ruleset whose `ruleset_source_type` is `Organization`. A repository-sourced ruleset is not counted. A departure reads `property <value>, rules <family>`. Until the owner applies the property, every repository reads `property none` against whatever it carries today. (`UAMS-Web/uams-claude-skills#415`) |
| `required_checks` | agrees | agrees | organization custom property `required_checks` (multi-select) on the repository | Reads the same property list and compares the declared values with the organization-sourced required status check contexts in effect. `pr-body` stands for `Attribution footer` and `Closing keywords`, `ci-aggregate` for `CI`. The contexts required must equal those of the declared values plus the family's own checks: a value whose contexts nothing requires, contexts required with no value to account for them, and a value outside the two read as a departure. An unset property reads as no values, so a repository still on a family agrees while it waits to migrate. A departure reads `property <values>, not required: <contexts>` or `required without a value: <contexts>`. (`UAMS-Web/uams-claude-skills#471`) |

**What the checker does not read:** labels, topics, the description and homepage, webhooks, deploy keys, collaborators and teams, environments, Pages, autolink references, GitHub App installations, tag rules, and the merge-commit title and message defaults, which matter only where merge commits are allowed. The going-public checklist below covers the ones a move has to recreate.

## CodeQL in a sync target

**A sync target keeps CodeQL default setup with the languages GitHub detects, and does not exclude the synced `.claude/` and `.agents/` folders** (`UAMS-Web/uams-claude-skills#1220`, decided by the repository owner). The scripts in those folders are written in `UAMS-Web/uams-claude-skills`, which is private and has no code scanning, so the targets are the only place CodeQL analyzes them. The repeated analysis costs runner time that is free on a public repository, and it has raised no alert in those folders.

An exclusion is for vendored third-party code only, and it goes through the shared CodeQL workflow (`UAMS-Web/uams-ci-workflows#130`), never through a path that holds synced scripts. A language is not dropped from a target's default setup because the synced folders are its only code in that language.

### A neutral `CodeQL` result on a Dependabot pull request is expected

**Default setup starts no analysis for a commit Dependabot pushes, so the `CodeQL` check on that head concludes `neutral` ("configurations not found"), and that is not a red** (`UAMS-Web/uams-claude-skills#1298`, decided by the repository owner). Measured on 2026-12-24 across six repositories: no Dependabot-pushed head had a default-setup run or an `Analyze` check, and three of them (`UAMS-Web/aether-targeted-content` #18, #19 and #20) were analyzed and read `success` once a person updated the branch. The `pull_request` workflows ran on every one of those heads, so it is the analysis that is skipped, not the event. GitHub's documentation does not describe this.

- **The merged change is still analyzed:** default setup runs on each push to the default branch, so the merge commit of a Dependabot pull request gets its analysis there.
- **It covers `neutral` on `CodeQL` only, and only on a head Dependabot pushed.** A head a person pushed (an update-branch merge, a fix commit) is analyzed, and its `CodeQL` must read `success`. A `failure`, any other check that is `neutral` or skipped, or a missing required check is still not a pass.
- **Rejected: advanced setup in the targets.** A caller of the shared CodeQL workflow analyzes Dependabot pull requests (`UAMS-Web/UAMSWP-shortcodes-ui` does), but it needs default setup turned off in each target's settings and one more pinned workflow to keep current, to scan pull requests that change only manifests, lock files and action pins, which the default branch analyzes on merge anyway.

## The ruleset family property

The two default-branch organization rulesets target repositories through one single-select organization custom property, `ruleset_family`, instead of a list of repository ids (`UAMS-Web/uams-claude-skills#415`; switched by the owner on 2026-11-02). A new repository gets its rules by being given a value; no ruleset is edited.

| Value | Rulesets that reach the repository | Today's repositories |
| --- | --- | --- |
| `none` (or unset) | none | the repositories with no value (99 on 2026-11-06) |
| `base` | `24525022`, `24525074` | the repositories with the default-branch rules (26 on 2026-11-06) |

The counts are the organization's property values as the owner read them on 2026-11-06; they change whenever a repository is given a value, so read them again before quoting one.

Each ruleset's repository condition is a `repository_property` include listing the values whose row names it: `24525022` and `24525074` list `base`. A ruleset condition is one of repository name, id or property, so a property condition cannot also exclude an id.

### The `required_checks` property

A second organization custom property, `required_checks`, is a multi-select that composes required status checks from atomic rulesets instead of one ruleset per family (`UAMS-Web/uams-claude-skills#471`). Each value has one organization ruleset, drafted as `required-checks-pr-body-ruleset.json` and `required-checks-ci-aggregate-ruleset.json` beside the `code-quality` skill's `required-checks-ruleset.json`, and a repository receives it by holding the value:

| Value | Required contexts |
| --- | --- |
| `pr-body` | `Attribution footer`, `Closing keywords` |
| `ci-aggregate` | `CI` |

A repository takes a value only after a green run on its default branch has reported that value's contexts, because a required context nothing reports leaves every pull request waiting. The per-job ruleset `25097852` was deleted by the owner on 2026-11-06 once no repository held `addon`, and `24965287` was deleted the same day once no repository held `addon-legacy`. The property definition is drafted as `required-checks-property.json` in the same folder. Creating the property and the rulesets, and setting values, are the owner's.

Setting the property and rewriting the rulesets are organization settings made by the owner. The `ruleset_family` row reports a repository whose property value and rules in effect disagree, before and after the switch.

## Open questions

The current repositories disagree on these, or agree only by default, and no reason is recorded for the other value. The checker prints their values with `--open` and never reports them as departures. Each is the project owner's to decide; once decided, the row takes a value and a reason here.

- **`allow_update_branch` on a private repository.** 31 of 32 private targets read off, GitHub's default, and one reads on. The public decision rests on required checks, which private repositories do not carry.
- **`dependabot_version_updates`.** 10 of 51 targets carry `.github/dependabot.yml`: `uams-statamic`, `aether-wordpress-importer`, `aether-wordpress-migration-api`, `aether-wordpress-importer-cleanup`, `uams-claude-skills` and the five add-ons. The other 41 carry none, and no decision records that every repository must. The `update-dependencies-ticket` skill ships a `templates/dependabot.yml` for a repository that takes one. Read 2026-10-28.
- **`has_wiki`.** On by default in 47 targets and off in 4 (`uams-statamic`, `aether-wordpress-migration-api` and two private repositories), with no reason recorded for either. `wordpress-importer` kept its wiki on through its move, and `UAMS-Web/wordpress-importer-archive#1299` notes that whether a wiki holds pages cannot be read through the REST API. The `github-wiki` skill covers a repository that publishes one.

## Proposals: rows the organization could set

Each row below is set per repository today and could be set or enforced once for the organization. Moving one is the project owner's act; none is moved by this skill. Rows only a repository can set (the squash commit defaults, branch deletion, update-branch, auto-merge, the feature toggles) stay what the checker mainly watches.

- **Merge methods, through the shared `pull_request` rule.** Ruleset `24525074`'s `pull_request` rule allows `merge`, `squash` and `rebase` (read 2026-10-28 through `rules/branches/main` on the 9 targets it reaches). Setting its `allowed_merge_methods` to `squash` alone would enforce `allow_merge_commit` and `allow_rebase_merge` on every repository the ruleset lists, whatever each repository's own toggles say. All 9 already allow only squash, so it changes nothing there today. It would bind any repository added to the list later.
- **The default branch rules for every repository.** Rulesets `24525022` and `24525074` target the `ruleset_family` property (*The ruleset family property*, #415), so a repository without a value carries none of the three rules, and 42 of the 51 targets carried none when this was read. Giving every repository a value would give each of them the deletion, force-push and pull-request rules at once, and would require a pull request on `main` in each of those 42.
- **The default workflow token.** Setting the organization's default workflow permissions to `read`, with *Allow GitHub Actions to create and approve pull requests* off, would change only workflows that declare no `permissions:`. Every shared template declares its own. A repository workflow written without a declaration would lose write access and need one added, so the change is preceded by a read of each repository's workflows.
- **`COMPOSER_AUTH_TOKEN` as an organization secret.** Today it is a repository secret in each store. An organization Actions secret and an organization Dependabot secret, each limited to the repositories that read it, would make a new repository's access one list entry instead of two secrets set by hand. Its value is a fine-grained token whose own repository access is also extended per repository (`UAMS-Web/uams-statamic-archive#2659`, step 7).
- **The required checks.** Settled by the `required_checks` property (`UAMS-Web/uams-claude-skills#471`): the add-ons receive them from the two atomic organization rulesets. `aether-wordpress-migration-api` and `aether-wordpress-importer` each carry a repository ruleset. The `code-quality` skill warns against adding the checks to a shared ruleset that reaches a repository with no job of those names, which it would block.

## Moving a repository to public

What a new repository does not copy from the old one, in the order the three moves needed it. Each item names the move tickets that recorded it: **A** is `UAMS-Web/uamswp-migration-api-archive#465` (creation `#468`, switch `#329`), **I** is `UAMS-Web/wordpress-importer-archive#1244` (`#1299`, `#1251`), and **S** is `UAMS-Web/uams-statamic-archive#2649` (`#2659`, `#2657`). Read every list from the REST API before the old repository is renamed, and read an empty list beside a non-empty one on the same credential, so an empty read is known to be an absence.

Before anything is transferred:

1. **Merge settings**: squash only, `PR_TITLE` and `PR_BODY`, auto-merge off, branch deletion and update-branch as the old repository had them (A, I, S).
2. **Features, topics, description and homepage**: issues, projects, wiki and discussions, the topics, and the description and homepage (S recorded neither). The migration API's topics were empty and were set during its move (A, I, S).
3. **Labels**, name, color and description, copied before any issue is transferred so the moved issues keep theirs (A, I, S).
4. **Actions permissions, variables and secrets.** Secret values cannot be read, so each is set again by its owner. `COMPOSER_AUTH_TOKEN` was set again, and the fine-grained token's repository access was extended to the new repository (S). Organization variables reach the new repository through their own scope (A, I, S).
5. **Dependabot**: alerts and security updates turned back on. `.github/dependabot.yml` copies with the tree. A secret a pull-request workflow reads is also set in the Dependabot store (A, I, S).
6. **Organization rulesets**: the `ruleset_family` property set on the new repository (a value that includes the rulesets it should receive; an add-on takes `base`, with its required checks from the `required_checks` property), which needs the organization's custom property permission, then read back from `repos/{o}/{r}/rules/branches/main` (A, I, S).
7. **GitHub App installations** that select repositories: the new repository added to each (S).
8. **Webhooks, deploy keys, collaborators and teams, environments, Pages and autolink references**: each read, and recreated where one exists (A, I, S).
9. **The sync target**: `shared/manifest.json` marks the repository `"public": true` and records its review in `shared/public-reviews.json` once it is public (S, `UAMS-Web/uams-claude-skills#352`).

Straight after the switch to public:

10. **Read back the code security configuration**: secret scanning, push protection, non-provider patterns and validity checks read `enabled`. On `aether-wordpress-importer`, `aether-wordpress-importer-cleanup` and `uams-statamic`, the organization's public configuration attached on the switch (S read all four `disabled` five seconds after it and `enabled` 25 seconds after). On the new migration API, which carried the enforced "Dependabot only" configuration, the change was refused with `422` until an organization owner attached one that includes them (A, I, S).
11. **Expect remote CI to run.** `RUN_REMOTE_CI` stops reaching the repository, so every gated job runs on every pull request (`UAMS-Web/uamswp-migration-api#7`, `UAMS-Web/aether-wordpress-importer#163`, `UAMS-Web/uams-statamic#337`).
12. **Require the three checks, and turn update-branch on**, through the `code-quality` skill's ruleset, once the workflows are on `main` (`UAMS-Web/uamswp-migration-api#7`, `UAMS-Web/aether-wordpress-importer-cleanup#12`, `UAMS-Web/uams-statamic#337`).
13. **Confirm a workflow actually runs**, from a run on a pull request, not from the settings. On the new `wordpress-importer`, Actions ran no workflow on 2026-10-26 although the API and the settings page both read enabled, as recorded in #358's *Why*.
14. **Run the checker** against the new repository: every departure it prints is a setting the move did not recreate.

## Merging a security advisory fix

A fix developed in a repository security advisory's temporary private fork is merged from the advisory page, and on a repository the organization rulesets reach that page reports the merge as blocked: it listed four rules (restrict deletions, block force pushes, require a pull request, require status checks) and disabled **Merge pull request** with "These changes may only be merged by someone that can bypass branch protections." Status checks do not run in a temporary private fork, so a required check can never report there. Decided on `UAMS-Web/uams-claude-skills#810` (2026-12-04): an organization owner adds a temporary `OrganizationAdmin` bypass to the organization rulesets, merges, and removes it at once. No ruleset keeps a bypass actor otherwise; a permanent one was rejected, because an admin could then skip the pull request requirement on any merge.

**Which rules actually block the merge is not measured.** GitHub's documentation says branch protection is not enforced on an advisory merge, while the advisory page reported the merge as blocked. A measurement needed a throwaway repository, and advisories with temporary private forks are documented for public repositories only, so it was dropped with the decision. The procedure therefore adds the bypass to every organization ruleset that reaches the repository, not only the required-checks ones.

**The settings scripts cannot make this change, by design.** `apply-addon-settings.mjs` and `apply-repository-settings.mjs` never use `admin:org`, and their write guard refuses any path outside the one named repository, `orgs/UAMS-Web/rulesets` included (a control in the script checks that refusal on every run). A bypass on an organization ruleset is the owner's change, made by hand with a token holding `admin:org`. What guards it instead is the order below: a read before the write that stops on anything unexpected, the removal straight after the merge whatever the merge did, a read-back that must show every list empty and the rules as saved, and the ruleset history, which records each version with its actor. The 2026-11-17 merge left that trace: the bypass was added to all four rulesets between 10:52 and 10:53 CT and removed by 10:54 (read 2026-12-04, taken to be that merge and not confirmed by a record of the merge itself).

The organization owner runs these steps, in order, from any checkout:

1. **List the rulesets that reach the repository's default branch, with where each comes from.** This read needs no `admin:org`:

   ```bash
   gh api 'repos/UAMS-Web/<repo>/rules/branches/main?per_page=100' --jq '[.[] | [.ruleset_source_type, .ruleset_id]] | unique'
   ```

   Read on 2026-12-04: `aether-search` gives `[["Organization",24525022],["Organization",24525074],["Organization",26449671],["Organization",26449830]]`, and `uams-claude-skills` gives the first two. An entry whose source type is `Repository` comes from a ruleset the repository carries alone; the decision does not cover it, so stop and ask before going on.

2. **Save each organization ruleset, and stop unless every bypass list is empty.** These steps use `jq` alongside `gh`. Put the organization ids from step 1 in the `IDS` array; the array form loops once per id under both `bash` and `zsh`, where a space-separated string loops once in `zsh`:

   ```bash
   IDS=(24525022 24525074 26449671 26449830)
   for id in "${IDS[@]}"; do gh api "orgs/UAMS-Web/rulesets/$id" > "ruleset-$id.before.json" && printf '%s ' "$id" && jq -c '.bypass_actors' "ruleset-$id.before.json"; done
   ```

   Each line must end in `[]`. A ruleset that already has a bypass actor is a state nobody recorded: writing over it in step 3 or emptying it in step 6 would lose it. The saved files are the copy to compare and, if needed, restore from.

3. **Add the bypass to each ruleset**:

   ```bash
   for id in "${IDS[@]}"; do gh api -X PUT "orgs/UAMS-Web/rulesets/$id" --input - <<< '{"bypass_actors":[{"actor_id":1,"actor_type":"OrganizationAdmin","bypass_mode":"always"}]}' --jq '[.id, (.bypass_actors | length)] | @tsv'; done
   ```

   Each line must print the id and `1`. GitHub's documentation ignores `actor_id` for `OrganizationAdmin` and lists every field of the update as optional, so a body naming only `bypass_actors` is meant to leave the rules unchanged; that has not been measured here.

4. **Read each ruleset back with the read that step 7 relies on**, and check it shows the bypass and the same rules:

   ```bash
   for id in "${IDS[@]}"; do printf '%s ' "$id"; gh api "orgs/UAMS-Web/rulesets/$id" | jq -c --slurpfile b "ruleset-$id.before.json" '[(.bypass_actors | map(.actor_type)), (.rules == $b[0].rules)]'; done
   ```

   Each line must print `[["OrganizationAdmin"],true]`. This shows the read can see a bypass actor, so the empty lists in step 7 mean a removal and not a read that cannot see one (GitHub returns `bypass_actors` only to a caller with write access to the ruleset). A `false` means the update changed the rules: restore them from the saved file before merging.

5. **Merge the fix from the advisory page.** Publishing the advisory is a separate act.

6. **Remove the bypass from each ruleset, straight after the merge**, whether or not the merge worked:

   ```bash
   for id in "${IDS[@]}"; do gh api -X PUT "orgs/UAMS-Web/rulesets/$id" --input - <<< '{"bypass_actors":[]}' --jq '[.id, (.bypass_actors | length)] | @tsv'; done
   ```

7. **Read every ruleset back and check that no bypass actor remains:**

   ```bash
   for id in "${IDS[@]}"; do printf '%s ' "$id"; gh api "orgs/UAMS-Web/rulesets/$id" | jq -c --slurpfile b "ruleset-$id.before.json" '[.bypass_actors, (.rules == $b[0].rules)]'; done
   ```

   The expected value on every line is `[[],true]`, and the number of lines must equal the number of ids in `IDS`. Step 4 showed the same read returning a bypass actor. Any line that does not read `[[],true]` means a bypass is still in place or a rule changed: repeat step 6 for that id, or restore its rules from the saved file, before doing anything else.

8. **Let the version-bump pull request run the checks.** The merge in step 5 put the fix on `main` with no check having run on it. The follow-up pull request that bumps the version and cuts the release is an ordinary pull request under rulesets with no bypass, so its required checks, and the gate's local run where remote CI is off, are the first checks on the code as merged. Read their result before the release is cut.

## Running the checker

From the root of a checkout that holds this skill:

```bash
node .claude/skills/repository-settings/scripts/check-repository-settings.mjs UAMS-Web/<repo>
```

Name as many repositories as needed, or pass `--manifest <path>` to check every target a sync manifest lists (in `UAMS-Web/uams-claude-skills`, `--manifest shared/manifest.json`). With `--manifest` it also reports, as `manifest_public`, a target whose manifest `public` flag disagrees with its visibility: the flag that holds a public target's sync back for review (checklist item 9). `--open` also prints each repository's value for every open-question row. `--from <dir>` reads `<dir>/<repo>.json` snapshots instead of calling the API.

**A `patches-*` repository is judged with the `patches` profile** (`UAMS-Web/uams-claude-skills#958`, decided 2026-12-02): the baseline with no required status checks, so `rule_required_status_checks` expects `none` for a public one too, and its `required_checks` property holds no value. Such a repository runs none of the jobs that report `CI`, `Attribution footer` or `Closing keywords`, so requiring them would block every merge. Every other row is the baseline's. `--profile patches` judges every named repository that way (`--profile addon` or `plugin` is the baseline itself), and with `--manifest` a target whose `profiles` list `patches` is judged with it unless `--profile` says otherwise. A line for a repository judged with it reads `<owner>/<repo> (<visibility>, patches): ...`. Measured on 2026-12-02: `UAMS-Web/patches-template` reports no departure under `--profile patches` and one, `rule_required_status_checks`, without it.

It makes twelve or thirteen REST reads per repository, all `GET` (the thirteenth looks for `.github/dependabot.yaml` when `.yml` is absent), and passes nothing to `gh api` but a `repos/` path and `-i`, so no flag that writes can reach it. A list read whose `total_count` differs from the items it returned, and an existence read answered with anything but `200`, `204` or `404`, are failed reads (exit 2), never values. It needs only a token that can read the repository; the organization's own settings are read through each repository, which shows the effective value. Before it reads anything, it runs its controls: a public and a private snapshot built to match the baseline must report nothing, a planted merge-commit departure must be the one departure reported, an open-question row must never be reported, and paused security updates must be. It prints how many repositories and rows it is checking before the first result.

| Exit | Meaning |
| --- | --- |
| 0 | Every repository read matches the baseline for its visibility. |
| 1 | At least one departure, each on its own line: `<owner>/<repo> (<visibility>): <row>: expected <value>, found <value>`. |
| 2 | The check did not run, or ran incompletely: a control failed, an argument or the manifest was wrong, or a repository could not be read. |

An archived repository is named and not judged. A departure is a question for the project owner, not a failure of the repository's own gate, so the checker is not a job in a repository's local CI.

## Applying the standard to a new add-on or plugin

A new Statamic add-on is created from the `statamic-addon-template` repository, and the steps that live outside its tree were done by hand (`UAMS-Web/uams-claude-skills#460`). One of them was missed once: `aether-search` sat in neither organization default-branch ruleset until 2026-11-02, so its `main` accepted a direct push. From the root of the new repository's checkout:

```bash
node .claude/skills/repository-settings/scripts/apply-addon-settings.mjs UAMS-Web/<repo>            # plan only, writes nothing
node .claude/skills/repository-settings/scripts/apply-addon-settings.mjs UAMS-Web/<repo> --apply    # asks "Apply N changes? [y/N]" first
```

`apply-repository-settings.mjs` is the same command for each kind of repository, public or private (`UAMS-Web/uams-claude-skills#565`). `--profile addon|plugin|patches` is required. Between `addon` and `plugin` it changes only what is printed for a person; the settings written are the same for both, and the visibility is read from the repository, never chosen:

```bash
node .claude/skills/repository-settings/scripts/apply-repository-settings.mjs --profile plugin UAMS-Web/<repo>          # plan only
node .claude/skills/repository-settings/scripts/apply-repository-settings.mjs --profile plugin UAMS-Web/<repo> --apply
```

`apply-addon-settings.mjs` keeps working unchanged and is the `addon` profile. A **private** repository follows the baseline's private column: it takes `ruleset_family` `base` and **no `required_checks` value**, because remote CI is off there and no job reports `CI`, `Attribution footer` or `Closing keywords`, so requiring them would leave every pull request waiting. The command prints that the owner decides whether this changes, and lists a value the repository already holds without removing it. Not measured: a live run on a repository created from the plugin template, and on a private add-on or plugin; the tests cover the plan and the read-back for all four combinations against a fake repository.

**`--profile patches`** is for a `patches-*` repository (`UAMS-Web/uams-claude-skills#958`): the same settings, Dependabot writes and default-branch rules, and **no `required_checks` value whether public or private**, since such a repository runs none of the jobs those values require. It reads back against the `patches` profile of the checker (*Running the checker*), and prints that the owner decides if that changes. Read on 2026-12-02 in plan mode, which writes nothing: `UAMS-Web/patches-template` has nothing to change, and `UAMS-Web/patches-pest-plugin-mutate` would take the five merge settings and the `ruleset_family` value `base`. Applying it to the existing `patches-*` repositories is `UAMS-Web/uams-claude-skills#961`.

It covers five things (the required checks of item 3 only for a public add-on or plugin), then prints what is left for a person:

1. **The settings the baseline fixes** that one `PATCH` of the repository can set: squash only, `PR_TITLE` and `PR_BODY`, auto-merge off, update-branch on, sign-off, and the feature toggles. A departure it cannot set (the code security configuration, secrets, `RUN_REMOTE_CI`) is listed, not changed.
2. **The organization default-branch rules.** When the organization defines the `ruleset_family` property it sets the value `base` on the repository, and the rulesets that target the property do the rest. Where the property is not defined, or a repository already carrying the value is not reached because the rulesets still list ids, it names the repository id and rulesets `24525022` and `24525074` for the owner: adding an id to an organization ruleset needs `admin:org`, which the command never uses.
3. **The required checks.** It adds `pr-body` and `ci-aggregate` to the repository's `required_checks` property (keeping any value already there), so the organization rulesets for those values require the `CI` job, `Attribution footer` and `Closing keywords`; it plans no per-job repository ruleset. Where the organization does not define the property, it names the value for the owner. A `main: required checks` repository ruleset left by an earlier run is reported, not changed: the command never deletes. Nothing is read from the checkout, so a repository generated from the template needs no per-job check script to run it (`UAMS-Web/uams-claude-skills#521`).
4. **Dependabot alerts and security updates** (`UAMS-Web/uams-claude-skills#460`, decided 2026-11-06). A repository created from the template reads both disabled, and the baseline expects both enabled, so a new add-on would fail the checker on `automated_security_fixes` after every other row passed. The command enables each one that reads disabled with a `PUT` to `vulnerability-alerts` and then to `automated-security-fixes`, alerts first, so the order does not depend on whether GitHub requires them for security updates (not measured; the command's tests pin the order). A feature that reads `paused` is listed for a person and not written: GitHub paused it, and resuming it is not this command's call. Both writes are planned, confirmed and read back like the rows above, and neither is made for a repository that already reads enabled.
5. **GitHub Actions** (`UAMS-Web/uams-claude-skills#1179`). Newly created repositories have arrived with Actions off, and a repository with Actions off runs no workflow, so the checks its `required_checks` value requires never report and every pull request waits. When `actions/permissions` reads `enabled: false`, the command plans a `PUT` of `actions/permissions` with `enabled: true` and `allowed_actions: all`, and after the write prints `read back: GitHub Actions enabled=…, allowed_actions=…` from the API. It writes this before the property values, so Actions is on before the run that requires checks ends. A repository with Actions on and `allowed_actions` other than `all` is listed for a person, not changed, and an unreadable permissions read writes nothing. The checker's `actions_enabled` and `allowed_actions` rows are unchanged and read back `true` and `all` after the write.

**Confirm a run from a pull request, not from the settings page.** The settings page shows that Actions is allowed, not that a workflow started. A repository created from a template already carries its workflows on `main`, so the first event that can start them after Actions is on is the next push or pull request. After the command applies, open the first pull request and read its runs:

```bash
gh api repos/UAMS-Web/<repo>/actions/permissions --jq '[.enabled, .allowed_actions]'
gh api repos/UAMS-Web/<repo>/actions/runs'?event=pull_request&per_page=5' --jq '.total_count, (.workflow_runs[] | [.name, .status, .conclusion] | @tsv)'
```

A `total_count` of 0 after a pull request was opened means no workflow ran: read the permissions line before anything else. The read through `actions/runs` was not measured against a repository with Actions off.

The default run reads and prints the plan. `--apply` asks for the owner's yes before the first write, and exits 2 with nothing written when there is no terminal to ask on or the answer is not yes; `--yes` answers for a run the owner has already approved. Writes are limited by an allow-list to five calls on the one named repository: `PATCH` of the repository, `PATCH` of its property values, `PUT` of its `actions/permissions`, `PUT` of its `vulnerability-alerts` and `PUT` of its `automated-security-fixes`. After writing it reads every setting, the property values and the effective rules back from the API (not from what it sent), reporting a `required_checks` value that did not take and an absent organization rule requiring `CI`. A second run finds nothing to change and says so.

| Exit | Meaning |
| --- | --- |
| 0 | A plan printed, nothing to change, or everything applied and read back clean. |
| 1 | Applied, but the read-back still shows a departure (an organization rule the owner has not yet added, a setting that did not take, a name drift). |
| 2 | A control failed, an argument was wrong, a read or write failed, or the run was not confirmed. |

What stays with a person, for every profile: the `shared/manifest.json` entry in `UAMS-Web/uams-claude-skills` and the approval of the sync dispatch, and the wiki's first page. An add-on adds tags, releases and Packagist. A plugin's entry takes the profiles `core`, `php`, `pest`, `wordpress-plugin`, `tests` and `quality` (and `local-ci` when private), and its first release is cut by the release workflow, which attaches the zip, with no Packagist step. A `patches-*` repository's entry takes the profiles `core` and `patches`, and its first release is a tag that consumers read through a `vcs` entry, with no Packagist step.

## Changing the baseline

The table and the checker's `BASELINE` hold the same rows in the same order, and a test in `UAMS-Web/uams-claude-skills` fails when they disagree. A decided open question, a moved proposal or a new setting changes both in one pull request, with the decision it rests on named in the row's reason.
