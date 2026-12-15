#!/usr/bin/env node
// Fails when the wiki in docs/wiki/ is behind the release being published or still holds template text
// (UAMS-Web/uams-claude-skills#910). It runs in the publish workflow before the publish step, so a stale wiki
// fails the run and the wiki published earlier stays up. It cannot stop a tag: a release is already published
// when the workflow starts.
//
// The wiki's one "Written against" line lives in _Footer.md, which GitHub shows on every page, so a page does
// not repeat it (UAMS-Web/uams-claude-skills#1105). The footer fails when it:
//   1. is missing, or has no "Written against" line, or has more than one;
//   2. names a version whose major.minor is older than the release (a patch release forces no edit);
//   3. names a version that no release in the repository carries.
// Every page whose name does not start with `_` fails when it:
//   4. carries a "Written against" line of its own, which the footer already states (in any form: a pre-release,
//      italic or quoted copy counts);
//   5. holds the template's placeholder text.
// `UAMS-Web/wordpress-plugin-template` keeps its "Replace this paragraph" instruction for the repositories created
// from it, so rule 5 accepts that instruction there and nowhere else (UAMS-Web/uams-claude-skills#1203). The
// repository is the one the wiki folder's `origin` remote names; when no remote can be read, the text is flagged.
// The sidebar, and any other `_` file but the footer, fails rule 4 too, since it also shows on every page.
// The footer may instead say `Written against the unreleased `main` branch.`, which passes rules 2 and 3 by design:
// it asserts that the wiki describes unreleased work, so it is the author's claim and the check cannot test it.
// The line must start a line, sit outside a code block, and carry no pre-release suffix. Placeholder text is read
// outside code blocks too. A flag the script does not know is exit 2, never ignored.
//
// Usage: node check-wiki-current.mjs [--wiki docs/wiki] [--release vX.Y.Z] [--tags v1.0.0,v1.1.0] [--require-release]
//   --release         the release being published; default is the highest semver tag
//   --tags            the releases that exist; default is `git tag` in the working directory
//   --require-release exit 2 when no release can be resolved, instead of skipping rule 2 (a release workflow
//                     passes it, so a checkout that fetched no tags cannot turn the check off)
//
// Exit 0: the footer and every page are current. Exit 1: at least one finding, each naming its file. Exit 2: the
// check could not run (no wiki folder, no page, a failed control, an unreadable release, a footer path that is not
// a file, or no release with --require-release).
// The page count prints before any finding, so a run over nothing cannot read as clean.

import { execFileSync } from 'node:child_process'
import { existsSync, readdirSync, readFileSync, realpathSync, statSync } from 'node:fs'
import { join } from 'node:path'
import { fileURLToPath } from 'node:url'

/** The line the footer carries: a release, or the unreleased default branch. */
export const WRITTEN_AGAINST = /^Written against (?:v?(\d+)\.(\d+)\.(\d+)(?:\.(\d+))?(?![\w-]|\.\d)|the (?:unreleased )?`?main`? branch\b)/gm

/**
 * Text a page keeps until someone writes it: the template's own instruction, and its name outside a link or path
 * (`statamic-addon-template` in a URL is a reference, not a skeleton).
 */
export const PLACEHOLDERS = [/replace\s+this\s+(?:paragraph|sentence|section|text|page|line)\b/i, /(?<![\w/-])addon[-_ ]?template/i]

/** The instruction among them, which the template repository itself keeps for the repositories made from it. */
const INSTRUCTION = PLACEHOLDERS[0]

/** A remote URL of the template repository: HTTPS (with or without credentials) or SSH, on github.com only. */
const TEMPLATE_REMOTE = /(?:\/\/|@)github\.com[:/]UAMS-Web\/wordpress-plugin-template(?:\.git)?\/?$/i

export function isTemplateRemote(url) {
    return TEMPLATE_REMOTE.test(String(url).trim())
}

/** Whether the repository holding `wiki` is the template. A folder with no readable remote is not. */
function inTemplateRepository(wiki) {
    try {
        return isTemplateRemote(execFileSync('git', ['-C', wiki, 'remote', 'get-url', 'origin'], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] }))
    } catch {
        return false
    }
}

const SEMVER = /^v?(\d+)\.(\d+)\.(\d+)(?:\.(\d+))?(?:[-+][\w.+-]+)?$/

/** A fenced code block, which can quote the marker or placeholder text as an example. */
const FENCE = /^(?<fence>`{3,}|~{3,}).*\n[\s\S]*?^\k<fence>[ \t]*$/gm

/**
 * `vX.Y.Z` or `X.Y.Z`, or a four-segment `vX.Y.Z.W` (a fork that versions under its upstream release), to
 * [major, minor, patch] or [major, minor, patch, fourth], or undefined. A pre-release or build suffix is ignored.
 */
export function parseVersion(text) {
    const match = SEMVER.exec(String(text).trim())
    return match === null ? undefined : segments(match)
}

/** The three or four numbers a version match captured, from groups 1 to 4. */
function segments(match) {
    const numbers = [Number(match[1]), Number(match[2]), Number(match[3])]
    if (match[4] !== undefined) numbers.push(Number(match[4]))
    return numbers
}

function compare(a, b) {
    // A missing fourth segment counts as 0, so v1.7.30 sorts below v1.7.30.1.
    for (let i = 0; i < 4; i++) if ((a[i] ?? 0) !== (b[i] ?? 0)) return (a[i] ?? 0) - (b[i] ?? 0)
    return 0
}

/**
 * Any form of the line on a page: at the start of a line after Markdown emphasis, quote, list or heading marks,
 * with any version, suffix or wording after it. The footer's own line is read strictly (WRITTEN_AGAINST); a page
 * is read loosely, so a pre-release, italic or quoted copy of the line cannot pass as no copy.
 */
export const ANY_WRITTEN_AGAINST = /^[ \t>*_#+-]*Written against\b/im

/** The footer: the one file that carries the "Written against" line. */
export const FOOTER = '_Footer.md'

/** The highest semver among the tags, ignoring tags that are not versions. */
export function latestRelease(tags) {
    const versions = tags.map(parseVersion).filter((v) => v !== undefined)
    return versions.length === 0 ? undefined : versions.sort(compare).at(-1)
}

/** The "Written against" lines in a text, outside code blocks. */
function writtenAgainstLines(text) {
    return [...text.replace(FENCE, '').matchAll(WRITTEN_AGAINST)]
}

/**
 * The findings for the footer's text, or for a missing footer when `text` is undefined. `release` is
 * [major, minor, patch], with a fourth segment where the release has one, or undefined; `tags` is the set of
 * existing versions as "major.minor.patch" or "major.minor.patch.fourth" strings.
 */
export function footerFindings(text, release, tags) {
    if (text === undefined) return [`${FOOTER}: missing; the footer carries the wiki's one "Written against" line`]
    const lines = writtenAgainstLines(text)
    const line = lines[0]
    if (lines.length === 0) {
        return [`${FOOTER}: no "Written against" line (expected "Written against vX.Y.Z." (or vX.Y.Z.W) or "Written against the unreleased \`main\` branch.", at the start of a line, outside a code block, with no pre-release suffix)`]
    }
    if (lines.length > 1) return [`${FOOTER}: ${lines.length} "Written against" lines; the footer carries exactly one`]
    const findings = []
    if (line[1] !== undefined) {
        const named = segments(line)
        const label = `v${named.join('.')}`
        if (!tags.has(named.join('.'))) findings.push(`${FOOTER}: names ${label}, which no release in the repository carries`)
        if (release !== undefined && (named[0] < release[0] || (named[0] === release[0] && named[1] < release[1]))) {
            findings.push(`${FOOTER}: written against ${label}, behind release v${release.join('.')} (the wiki is behind when the footer's major.minor is older)`)
        }
    }
    return findings
}

/**
 * The findings for one file other than the footer. A page (`placeholders` true) is also read for template text;
 * the sidebar and any other `_` file are read only for a copy of the line, since they show on every page too.
 * `template` marks a page of the template repository, which may hold the instruction.
 */
export function pageFindings(name, text, { placeholders = true, template = false } = {}) {
    const findings = []
    text = text.replace(FENCE, '')
    if (ANY_WRITTEN_AGAINST.test(text)) {
        findings.push(`${name}: carries its own "Written against" line; the wiki's one line lives in ${FOOTER}, which shows on every page, so remove it from this page`)
    }
    for (const pattern of placeholders ? PLACEHOLDERS : []) {
        if (template && pattern === INSTRUCTION) continue
        const hit = pattern.exec(text)
        if (hit !== null) findings.push(`${name}: holds template text (${JSON.stringify(hit[0])})`)
    }
    return findings
}

/**
 * The findings for a whole wiki: `pages` is [name, text] pairs, `footer` the footer's text or undefined, and
 * `others` the [name, text] pairs of the other `_` files (the sidebar). `template` marks the template repository.
 */
export function wikiFindings(pages, footer, release, tags, others = [], { template = false } = {}) {
    const findings = footerFindings(footer, release, tags)
    for (const [name, text] of others) findings.push(...pageFindings(name, text, { placeholders: false }))
    for (const [name, text] of pages) findings.push(...pageFindings(name, text, { template }))
    return findings
}

/** Controls: each rule fires on a known-bad wiki and stays silent on a known-good one. Returns the failures. */
export function controlFailures() {
    const failed = []
    const tags = new Set(['1.2.0', '1.3.0'])
    const release = [1, 3, 0]
    const footer = 'Menu\n\nWritten against v1.3.0. Edit these pages through a pull request.\n'
    const page = [['Home.md', 'Body.\n']]
    const count = (pages, foot, rel = release, known = tags, others = []) => wikiFindings(pages, foot, rel, known, others).length
    if (count(page, footer) !== 0) failed.push('a current wiki was flagged')
    if (count(page, undefined) !== 1) failed.push('a missing footer was not flagged once')
    if (count(page, 'Menu.\n') !== 1) failed.push('a footer without the line was not flagged once')
    if (count(page, 'Written against v1.3.0.\n\nWritten against v1.2.0.\n') !== 1) failed.push('a footer with two lines was not flagged once')
    if (count(page, 'Written against v1.2.0.\n') !== 1) failed.push('a footer behind by a minor was not flagged once')
    if (count(page, 'Written against v1.3.5.\n') !== 1) failed.push('a footer naming a version with no release was not flagged once')
    if (count(page, 'Written against v1.3.0-rc1.\n') !== 1) failed.push('a footer with a pre-release suffix was not flagged once')
    if (count(page, 'Written against the unreleased `main` branch.\n') !== 0) failed.push('the unreleased main line was flagged')
    if (count(page, 'Written against v1.3.0.\n', [1, 3, 4], new Set(['1.3.0', '1.3.4'])) !== 0) failed.push('a patch release forced an edit')
    const repeated = wikiFindings([['Home.md', 'Written against v1.3.0.\n\nBody.\n']], footer, release, tags)
    if (repeated.length !== 1 || !repeated[0].includes(FOOTER)) failed.push('a page repeating the line was not flagged once, naming the footer')
    if (count([['Home.md', '_Written against v1.2.0-rc1._\n']], footer) !== 1) failed.push('a page repeating the line in another form was not flagged once')
    if (count(page, footer, release, tags, [['_Sidebar.md', 'Written against v1.3.0.\n\nReplace this paragraph.\n']]) !== 1) failed.push('a sidebar repeating the line was not flagged once, or was read for template text')
    if (count([['Home.md', 'Replace this paragraph.\n']], footer) !== 1) failed.push('template text was not flagged once')
    const own = wikiFindings([['Home.md', 'Replace this paragraph.\n\nThe addon template.\n']], footer, release, tags, [], { template: true })
    if (own.length !== 1 || !own[0].includes('addon template')) failed.push('the template repository was not allowed its instruction alone')
    if (!isTemplateRemote('git@github.com:UAMS-Web/wordpress-plugin-template.git') || isTemplateRemote('https://github.com/UAMS-Web/wordpress-plugin-template-copy.git')) failed.push('the template remote was read wrongly')
    if (parseVersion('v1.2.3')?.join('.') !== '1.2.3' || parseVersion('v1.7.30.1')?.join('.') !== '1.7.30.1' || parseVersion('main') !== undefined) failed.push('a version was read wrongly')
    if (count(page, 'Written against v1.7.30.1.\n', [1, 7, 30, 1], new Set(['1.7.30.1'])) !== 0) failed.push('a footer naming a four-segment release was flagged')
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
const RELEASE_TAG = /^v?\d+\.\d+\.\d+(?:\.\d+)?$/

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

    let footer
    const footerPath = join(wiki, FOOTER)
    if (existsSync(footerPath)) {
        if (!statSync(footerPath).isFile()) {
            out(`check-wiki-current: ${footerPath} is not a file`)
            return 2
        }
        footer = readFileSync(footerPath, 'utf8')
    }
    let others
    try {
        others = readdirSync(wiki).filter((file) => file.endsWith('.md') && file.startsWith('_') && file !== FOOTER && statSync(join(wiki, file)).isFile()).sort()
    } catch (error) {
        out(`check-wiki-current: cannot read ${wiki}: ${error.message}`)
        return 2
    }
    const read = (file) => [file, readFileSync(join(wiki, file), 'utf8')]
    const template = inTemplateRepository(wiki)
    if (template) out('check-wiki-current: the plugin template repository, so its own "Replace this ..." instruction is accepted')
    const findings = wikiFindings(pages.map(read), footer, release, tags, others.map(read), { template })
    for (const finding of findings) out(`FAIL: ${finding}`)
    if (findings.length === 0) out(`check-wiki-current: clean (${pages.length} page(s) and ${FOOTER} current)`)
    return findings.length === 0 ? 0 : 1
}

if (process.argv[1] !== undefined && realpathSync(fileURLToPath(import.meta.url)) === realpathSync(process.argv[1])) process.exitCode = main(process.argv.slice(2))
