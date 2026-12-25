#!/usr/bin/env node
//
// check-no-em-dashes.mjs: sweep a repository's durable prose for the em dash (U+2014) the
// no-em-dashes rule bans (UAMS-Web/uams-claude-skills#1319).
//
// Scope is the path classes the sibling check-no-emoji.mjs sweeps, from the repository root:
//     .claude/   every file under it, except .claude/worktrees/ and the marketplace-review skill
//     docs/      every file under it
//     .github/   every file under it
//     README.md, AGENTS.md, and CLAUDE.md where the repository has one
// `--include <path>` adds a file or directory (repeatable), for the source and test trees the
// rule also covers ("code comments, or string literals"), which a repository opts into.
// A path that is absent is announced and skipped. node_modules, vendor and .git are never read.
//
// CARVE-OUTS, each one the rule's own, and nothing wider:
//     1. a shared rule H1, `# Rule <em dash> <title>`, at the start of a line in a file directly
//        under a `.claude/rules/` directory;
//     2. the same form quoted in backticks, with or without the `# `, where the rule documents it;
//     3. a release title, `vX.Y.Z <em dash> Theme` or `v1.2.3 <em dash> Theme`;
//     4. the marketplace-review skill, delivered verbatim from an external source
//        (.claude/skills/marketplace-review/ and .agents/skills/marketplace-review/).
// A line is a finding when an em dash remains after the allowed spans are removed.
//
// EXISTING PROSE (the rule's step 6) is not rewritten on sight, so a repository that already
// carries some records a baseline: `--write-baseline` writes the per-file counts to
// `.github/no-em-dash-baseline.json` (or `--baseline <file>`), and a later run fails only
// where a file holds MORE than its recorded count. A count below the record is reported so the
// baseline can be lowered. Without a baseline file every finding fails.
//
// CONTROLS RUN ON EVERY INVOCATION, BEFORE THE SWEEP, AND A FAILING ONE IS EXIT 2:
//     1. the pattern matches U+2014 and does not match clean ASCII or the en dash (U+2013);
//     2. a multi-line buffer of known UTF-8 BYTES goes through the decode-and-scan path the
//        files take and must yield the exact lines;
//     3. each carve-out is found allowed where it applies, and the same text is a finding
//        where it does not (an H1 form outside a rules file, a bare dash after a version).
//
// THE FILE COUNT IS PRINTED BEFORE ANYTHING IS SCANNED, so a crash leaves a visibly incomplete
// run. FINDINGS ARE PATHS AND LINES, NEVER THE CHARACTER: echoing it crashes on the legacy code
// page the sibling rule exists to protect. This file carries no literal U+2014 either; the
// character is built from its code point.
//
// EXIT CODES
//     0  swept, controls held, nothing beyond the carve-outs and the baseline
//     1  at least one finding; printed as path:line
//     2  the instrument is broken: a control failed, a file could not be read, nothing was read,
//        or the arguments or the baseline were wrong
//
// USAGE
//     node .claude/skills/writing-comments/scripts/check-no-em-dashes.mjs [--root <dir>]
//         [--include <path>]... [--baseline <file>] [--write-baseline]

import { existsSync, mkdirSync, readdirSync, readFileSync, realpathSync, statSync, writeFileSync } from 'node:fs'
import { dirname, join, relative, resolve, sep } from 'node:path'
import { fileURLToPath } from 'node:url'

export const DIRECTORIES = ['.claude', 'docs', '.github']
export const FILES = ['README.md', 'AGENTS.md', 'CLAUDE.md']
export const DEFAULT_BASELINE = '.github/no-em-dash-baseline.json'

const SKIP_DIRECTORIES = new Set(['.git', 'node_modules', 'vendor'])
const SKIP_PATHS = ['.claude/worktrees', '.claude/skills/marketplace-review', '.agents/skills/marketplace-review']
// Matched as a path suffix, so `shared/.claude/skills/marketplace-review` (the source copy) is skipped like the delivered ones.
const isSkippedPath = (path) => SKIP_PATHS.some((skipped) => path === skipped || path.endsWith(`/${skipped}`))

const DASH = String.fromCodePoint(0x2014)
const EN_DASH = String.fromCodePoint(0x2013)
const RULE_FILE = /(?:^|\/)\.claude\/rules\/[^/]+\.md$/
const H1 = new RegExp(`^# Rule ${DASH} `)
const QUOTED_H1 = new RegExp(`\`(?:# )?Rule ${DASH}(?=[ \`])`, 'g')
const RELEASE_TITLE = new RegExp(`v(?:\\d+\\.\\d+\\.\\d+|X\\.Y\\.Z) ${DASH} `, 'g')

export const pattern = () => new RegExp(DASH, 'g')

/** Count of em dashes left on one line after the rule's carve-outs are removed. `path` is slash-separated. */
export function disallowedCount(line, path) {
    let text = line
    if (RULE_FILE.test(path) && H1.test(text)) text = text.replace(H1, '# Rule - ')
    text = text.replace(QUOTED_H1, (match) => match.replace(DASH, '-')).replace(RELEASE_TITLE, (match) => match.replace(DASH, '-'))
    return (text.match(pattern()) ?? []).length
}

/** Findings for one text: `{ line, count }` for each line with a disallowed em dash. */
export function scanText(text, path) {
    const findings = []
    text.split(/\r?\n/).forEach((line, offset) => {
        const count = disallowedCount(line, path)
        if (count > 0) findings.push({ line: offset + 1, count })
    })
    return findings
}

/** The one path every file takes: bytes, decoded as UTF-8, split by line, scanned. */
export const sweepBuffer = (buffer, path) => scanText(buffer.toString('utf8'), path)

// UTF-8 bytes of U+2014 (e2 80 94) on line 2, and of the en dash U+2013 (e2 80 93) on line 3.
const CONTROL_BYTES = Buffer.from([
    ...Buffer.from('clean first line\r\n'),
    ...Buffer.from('a '), 0xe2, 0x80, 0x94, ...Buffer.from(' b\n'),
    ...Buffer.from('a '), 0xe2, 0x80, 0x93, ...Buffer.from(' b\n'),
])

/** Control failures, as messages: empty when the instrument can tell the two answers apart. */
export function controlFailures() {
    const failures = []
    const expect = (label, actual, wanted) => {
        if (actual !== wanted) failures.push(`${label}: got ${actual}, expected ${wanted}`)
    }
    expect('positive arm (the dash is matched)', (`x ${DASH} y`.match(pattern()) ?? []).length, 1)
    expect('negative arm (clean ASCII)', ('plain text, punctuated normally: no dash.'.match(pattern()) ?? []).length, 0)
    expect('negative arm (the en dash)', (`1${EN_DASH}2`.match(pattern()) ?? []).length, 0)
    expect('byte arm (known bytes: line 2 only)', sweepBuffer(CONTROL_BYTES, 'docs/x.md').map(({ line }) => line).join(','), '2')
    const rule = '.claude/rules/example.md'
    expect('carve-out 1 (H1 in a rules file)', disallowedCount(`# Rule ${DASH} title`, rule), 0)
    expect('carve-out 1 limits (H1 form in a doc)', disallowedCount(`# Rule ${DASH} title`, 'docs/x.md'), 1)
    expect('carve-out 1 limits (inside a sentence in a rules file)', disallowedCount(`text # Rule ${DASH} title`, rule), 1)
    expect('carve-out 2 (backticked H1 form)', disallowedCount(`write \`# Rule ${DASH} title\` there`, 'docs/x.md'), 0)
    expect('carve-out 3 (release title, placeholder)', disallowedCount(`\`vX.Y.Z ${DASH} Theme\``, 'docs/x.md'), 0)
    expect('carve-out 3 (release title, version)', disallowedCount(`v0.13.0 ${DASH} Upgrade`, 'docs/x.md'), 0)
    expect('carve-out 3 limits (a bare dash after other text)', disallowedCount(`thing ${DASH} aside`, 'docs/x.md'), 1)
    expect('two dashes, one carved out', disallowedCount(`v1.0.0 ${DASH} Theme and a ${DASH} b`, 'docs/x.md'), 1)
    return failures
}

const display = (root, file) => relative(root, file).split(sep).join('/')

function collect(root, directory, files) {
    for (const entry of readdirSync(directory, { withFileTypes: true })) {
        const path = join(directory, entry.name)
        if (entry.isDirectory()) {
            if (!SKIP_DIRECTORIES.has(entry.name) && !isSkippedPath(display(root, path))) collect(root, path, files)
        } else if (entry.isFile()) {
            files.push(path)
        }
    }
}

function parseArguments(argv) {
    const options = { root: null, include: [], baseline: null, writeBaseline: false }
    for (let i = 0; i < argv.length; i++) {
        const argument = argv[i]
        if (argument === '--write-baseline') options.writeBaseline = true
        else if (argument === '--root' || argument === '--include' || argument === '--baseline') {
            const value = argv[++i]
            if (value === undefined) return { error: `${argument} needs a value.` }
            if (argument === '--include') options.include.push(value)
            else options[argument.slice(2)] = value
        } else return { error: `unknown argument ${argument}.` }
    }
    return { options }
}

export function main(argv = process.argv.slice(2), { cwd = process.cwd(), log = console.log, error = console.error } = {}) {
    const parsed = parseArguments(argv)
    if (parsed.error) {
        error(`em dash sweep cannot run: ${parsed.error}`)
        return 2
    }
    const { options } = parsed
    const root = options.root === null ? cwd : resolve(cwd, options.root)
    const baselinePath = resolve(root, options.baseline ?? DEFAULT_BASELINE)

    const failures = controlFailures()
    if (failures.length > 0) {
        error('em dash sweep control arms FAILED, refusing to report on the tree:')
        failures.forEach((failure) => error(`  ${failure}`))
        return 2
    }
    log('Controls held: the dash is matched, clean prose and the en dash are not, known bytes land on the right line, each carve-out is allowed only where it applies.')

    let baseline = {}
    if (!options.writeBaseline && existsSync(baselinePath)) {
        try {
            baseline = JSON.parse(readFileSync(baselinePath, 'utf8'))
            if (baseline === null || typeof baseline !== 'object' || Array.isArray(baseline) || Object.values(baseline).some((count) => !Number.isInteger(count) || count < 1)) throw new Error('expected an object of file paths to positive integer counts')
        } catch (failure) {
            error(`em dash sweep cannot run: the baseline ${display(root, baselinePath)} is unreadable: ${failure.message}`)
            return 2
        }
        log(`Baseline read: ${Object.keys(baseline).length} file(s) with recorded counts.`)
    }

    const files = []
    const absent = []
    try {
        for (const name of DIRECTORIES) {
            const path = resolve(root, name)
            if (existsSync(path) && statSync(path).isDirectory()) collect(root, path, files)
            else absent.push(name)
        }
        for (const name of [...FILES, ...options.include]) {
            const path = resolve(root, name)
            if (!existsSync(path)) absent.push(name)
            else if (statSync(path).isDirectory()) collect(root, path, files)
            else files.push(path)
        }
    } catch (failure) {
        error(`em dash sweep cannot run: could not list files under ${root}: ${failure.message}`)
        return 2
    }
    absent.forEach((name) => log(`Not present, skipped: ${name}`))
    const unique = [...new Set(files)]

    // The denominator, before any file is read.
    log(`Files to sweep: ${unique.length}`)
    if (unique.length === 0) {
        error(`em dash sweep cannot run: none of the swept paths exists under ${root}, so nothing would be read.`)
        return 2
    }

    const counts = {}
    const lines = {}
    const skipped = []
    for (const file of unique) {
        let buffer
        try {
            buffer = readFileSync(file)
        } catch (failure) {
            error(`em dash sweep cannot run: could not read ${display(root, file)}: ${failure.message}`)
            return 2
        }
        if (buffer.includes(0)) {
            skipped.push(display(root, file))
            continue
        }
        const name = display(root, file)
        const found = sweepBuffer(buffer, name)
        if (found.length > 0) {
            counts[name] = found.reduce((sum, { count }) => sum + count, 0)
            lines[name] = found.map(({ line }) => line)
        }
    }
    skipped.forEach((file) => log(`Skipped (contains a NUL byte, not text): ${file}`))
    if (unique.length === skipped.length) {
        error('em dash sweep cannot run: every file was skipped as binary, so nothing was read as text.')
        return 2
    }
    log(`Files scanned: ${unique.length - skipped.length}`)

    if (options.writeBaseline) {
        mkdirSync(dirname(baselinePath), { recursive: true })
        writeFileSync(baselinePath, `${JSON.stringify(counts, Object.keys(counts).sort(), 2)}\n`)
        log(`Baseline written to ${display(root, baselinePath)}: ${Object.keys(counts).length} file(s), ${Object.values(counts).reduce((a, b) => a + b, 0)} em dash(es) recorded.`)
        return 0
    }

    const over = Object.keys(counts).filter((name) => counts[name] > (baseline[name] ?? 0))
    const lowered = Object.keys(baseline).filter((name) => (counts[name] ?? 0) < baseline[name])
    lowered.forEach((name) => log(`Baseline can be lowered: ${name} records ${baseline[name]}, now ${counts[name] ?? 0}. Re-run with --write-baseline.`))
    if (over.length > 0) {
        error('')
        error('Em dashes found (U+2014); see .claude/rules/no-em-dashes.md:')
        for (const name of over) error(`  ${name}:${lines[name].join(',')}${baseline[name] ? ` (${counts[name]} found, ${baseline[name]} recorded)` : ''}`)
        error('Use a colon, commas, parentheses or a new sentence. The path and lines are printed rather than the character, per the sibling rule.')
        return 1
    }
    log('No em dashes beyond the carve-outs and the baseline.')
    return 0
}

function invokedDirectly() {
    if (!process.argv[1]) return false
    try {
        return realpathSync(resolve(process.argv[1])) === realpathSync(fileURLToPath(import.meta.url))
    } catch {
        return false
    }
}

if (invokedDirectly()) process.exitCode = main()
