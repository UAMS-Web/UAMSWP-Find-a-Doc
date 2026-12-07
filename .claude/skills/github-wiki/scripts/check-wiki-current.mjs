#!/usr/bin/env node
// Fails when a wiki page in docs/wiki/ is behind the release being published or still holds template text
// (UAMS-Web/uams-claude-skills#910). It runs in the publish workflow before the publish step, so a stale wiki
// fails the run and the wiki published earlier stays up. It cannot stop a tag: a release is already published
// when the workflow starts.
//
// Every page whose name does not start with `_` (the sidebar and the footer) is read, and fails when it:
//   1. has no "Written against" line;
//   2. names a version whose major.minor is older than the release (a patch release forces no edit);
//   3. names a version that no release in the repository carries;
//   4. holds the template's placeholder text.
// A page may instead say `Written against the unreleased `main` branch.`, which passes rules 2 and 3 by design: it
// asserts that the page describes unreleased work, so it is the author's claim and the check cannot test it.
// The line must start a line, appear once, sit outside a code block, and carry no pre-release suffix.
// Placeholder text is read outside code blocks too. A flag the script does not know is exit 2, never ignored.
//
// Usage: node check-wiki-current.mjs [--wiki docs/wiki] [--release vX.Y.Z] [--tags v1.0.0,v1.1.0] [--require-release]
//   --release         the release being published; default is the highest semver tag
//   --tags            the releases that exist; default is `git tag` in the working directory
//   --require-release exit 2 when no release can be resolved, instead of skipping rule 2 (a release workflow
//                     passes it, so a checkout that fetched no tags cannot turn the check off)
//
// Exit 0: every page is current. Exit 1: at least one finding, each naming the page. Exit 2: the check could not
// run (no wiki folder, no page, a failed control, an unreadable release, or no release with --require-release).
// The page count prints before any finding, so a run over nothing cannot read as clean.

import { execFileSync } from 'node:child_process'
import { readdirSync, readFileSync, realpathSync, statSync } from 'node:fs'
import { join } from 'node:path'
import { fileURLToPath } from 'node:url'

/** The line every page carries: a release, or the unreleased default branch. */
export const WRITTEN_AGAINST = /^Written against (?:v?(\d+)\.(\d+)\.(\d+)(?![\w-])|the (?:unreleased )?`?main`? branch\b)/gm

/**
 * Text a page keeps until someone writes it: the template's own instruction, and its name outside a link or path
 * (`statamic-addon-template` in a URL is a reference, not a skeleton).
 */
export const PLACEHOLDERS = [/replace\s+this\s+(?:paragraph|sentence|section|text|page|line)\b/i, /(?<![\w/-])addon[-_ ]?template/i]

const SEMVER = /^v?(\d+)\.(\d+)\.(\d+)(?:[-+][\w.+-]+)?$/

/** A fenced code block, which can quote the marker or placeholder text as an example. */
const FENCE = /^(?<fence>`{3,}|~{3,}).*\n[\s\S]*?^\k<fence>[ \t]*$/gm

/** `vX.Y.Z` or `X.Y.Z` (a pre-release or build suffix is ignored) to [major, minor, patch], or undefined. */
export function parseVersion(text) {
    const match = SEMVER.exec(String(text).trim())
    return match === null ? undefined : [Number(match[1]), Number(match[2]), Number(match[3])]
}

function compare(a, b) {
    for (let i = 0; i < 3; i++) if (a[i] !== b[i]) return a[i] - b[i]
    return 0
}

/** The highest semver among the tags, ignoring tags that are not versions. */
export function latestRelease(tags) {
    const versions = tags.map(parseVersion).filter((v) => v !== undefined)
    return versions.length === 0 ? undefined : versions.sort(compare).at(-1)
}

/**
 * The findings for one page. `release` is [major, minor, patch] or undefined; `tags` is the set of existing
 * versions as "major.minor.patch" strings.
 */
export function pageFindings(name, text, release, tags) {
    const findings = []
    text = text.replace(FENCE, '')
    const lines = [...text.matchAll(WRITTEN_AGAINST)]
    const line = lines[0]
    if (lines.length === 0) {
        findings.push(`${name}: no "Written against" line (expected "Written against vX.Y.Z." or "Written against the unreleased \`main\` branch.", at the start of a line, outside a code block, with no pre-release suffix)`)
    } else if (lines.length > 1) {
        findings.push(`${name}: ${lines.length} "Written against" lines; a page carries exactly one`)
    } else if (line[1] !== undefined) {
        const named = [Number(line[1]), Number(line[2]), Number(line[3])]
        const label = `v${named.join('.')}`
        if (!tags.has(named.join('.'))) findings.push(`${name}: names ${label}, which no release in the repository carries`)
        if (release !== undefined && (named[0] < release[0] || (named[0] === release[0] && named[1] < release[1]))) {
            findings.push(`${name}: written against ${label}, behind release v${release.join('.')} (a page is behind when its major.minor is older)`)
        }
    }
    for (const pattern of PLACEHOLDERS) {
        const hit = pattern.exec(text)
        if (hit !== null) findings.push(`${name}: holds template text (${JSON.stringify(hit[0])})`)
    }
    return findings
}

/** Controls: each rule fires on a known-bad page and stays silent on a known-good one. Returns the failures. */
export function controlFailures() {
    const failed = []
    const tags = new Set(['1.2.0', '1.3.0'])
    const release = [1, 3, 0]
    const good = 'Written against v1.3.0.\n\nBody.\n'
    if (pageFindings('good.md', good, release, tags).length !== 0) failed.push('a current page was flagged')
    if (pageFindings('a.md', 'Body.\n', release, tags).length !== 1) failed.push('a page without the line was not flagged once')
    if (pageFindings('b.md', 'Written against v1.2.0.\n', release, tags).length !== 1) failed.push('a page behind by a minor was not flagged once')
    if (pageFindings('c.md', 'Written against v1.3.5.\n', release, tags).length !== 1) failed.push('a version with no release was not flagged once')
    if (pageFindings('d.md', 'Written against v1.3.0.\nReplace this paragraph.\n', release, tags).length !== 1) failed.push('template text was not flagged once')
    if (pageFindings('e.md', 'Written against the unreleased `main` branch.\n', release, tags).length !== 0) failed.push('the unreleased main line was flagged')
    if (pageFindings('f.md', 'Written against v1.3.0.\n', [1, 3, 4], new Set(['1.3.0', '1.3.4'])).length !== 0) failed.push('a patch release forced an edit')
    if (parseVersion('v1.2.3')?.join('.') !== '1.2.3' || parseVersion('main') !== undefined) failed.push('a version was read wrongly')
    return failed
}

const VALUE_FLAGS = ['--wiki', '--release', '--tags']
const SWITCH_FLAGS = ['--require-release']

/** The arguments as given, or an error naming the first one that is unknown or lacks its value. */
function parseArguments(args) {
    const values = new Map()
    const switches = new Set()
    for (let i = 0; i < args.length; i++) {
        const arg = args[i]
        if (SWITCH_FLAGS.includes(arg)) {
            switches.add(arg)
        } else if (VALUE_FLAGS.includes(arg)) {
            const value = args[i + 1]
            if (value === undefined || value.startsWith('--')) return { error: `${arg} needs a value` }
            values.set(arg, value)
            i++
        } else {
            return { error: `unknown argument ${JSON.stringify(arg)} (flags take their value as the next argument, not after "=")` }
        }
    }
    return { values, switches }
}

/** A release tag: a plain version, so a pre-release tag is not a release a page may name. */
const RELEASE_TAG = /^v?\d+\.\d+\.\d+$/

export function main(args, { out = console.log } = {}) {
    const parsed = parseArguments(args)
    if (parsed.error !== undefined) {
        out(`check-wiki-current: ${parsed.error}`)
        return 2
    }
    const argument = (flag) => parsed.values.get(flag)
    const wiki = argument('--wiki') ?? 'docs/wiki'
    const failedControls = controlFailures()
    if (failedControls.length > 0) {
        for (const failure of failedControls) out(`check-wiki-current: control failed: ${failure}`)
        return 2
    }

    let pages
    try {
        pages = readdirSync(wiki).filter((file) => file.endsWith('.md') && !file.startsWith('_') && statSync(join(wiki, file)).isFile()).sort()
    } catch (error) {
        out(`check-wiki-current: cannot read ${wiki}: ${error.message}`)
        return 2
    }
    out(`check-wiki-current: ${pages.length} page(s) under ${wiki}`)
    if (pages.length === 0) {
        out('check-wiki-current: no page to check, so a pass would mean nothing')
        return 2
    }

    let tagList = argument('--tags')?.split(',').filter(Boolean)
    if (tagList === undefined) {
        try {
            tagList = execFileSync('git', ['tag', '--list'], { encoding: 'utf8' }).split(/\r?\n/).filter(Boolean)
        } catch (error) {
            out(`check-wiki-current: cannot list tags: ${error.message}`)
            return 2
        }
    }
    tagList = tagList.filter((tag) => RELEASE_TAG.test(tag))
    const tags = new Set(tagList.map(parseVersion).filter((v) => v !== undefined).map((v) => v.join('.')))

    // An empty value is "not given": a manual workflow run expands the release name to nothing.
    const requested = argument('--release') || undefined
    let release
    if (requested !== undefined) {
        release = parseVersion(requested)
        if (release === undefined) {
            out(`check-wiki-current: --release ${JSON.stringify(requested)} is not a version`)
            return 2
        }
    } else {
        release = latestRelease(tagList)
    }
    if (release === undefined && parsed.switches.has('--require-release')) {
        out('check-wiki-current: no release could be resolved (no --release, and no version tag; a checkout without tags reads this way)')
        return 2
    }
    out(`check-wiki-current: release ${release === undefined ? 'none (version order not checked)' : `v${release.join('.')}`}; ${tags.size} release tag(s)`)

    const findings = []
    for (const page of pages) findings.push(...pageFindings(page, readFileSync(join(wiki, page), 'utf8'), release, tags))
    for (const finding of findings) out(`FAIL: ${finding}`)
    if (findings.length === 0) out(`check-wiki-current: clean (${pages.length} page(s) current)`)
    return findings.length === 0 ? 0 : 1
}

if (process.argv[1] !== undefined && realpathSync(fileURLToPath(import.meta.url)) === realpathSync(process.argv[1])) process.exitCode = main(process.argv.slice(2))
