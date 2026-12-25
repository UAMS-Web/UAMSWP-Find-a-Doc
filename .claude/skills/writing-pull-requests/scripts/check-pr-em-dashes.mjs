#!/usr/bin/env node
// check-pr-em-dashes.mjs: fail when a pull request's title, body or any commit message carries an em
// dash (U+2014), which the no-em-dashes rule bans in "issue or pull-request titles, bodies, and
// comments" and "commit messages" (UAMS-Web/uams-claude-skills#1319).
//
// The tree sweep (writing-comments/scripts/check-no-em-dashes.mjs) reads files. A pull-request body
// and a commit message are not files, and the squash merge composes both into a message on the
// default branch that is never rewritten, so a dash that reaches the merge stays. This reads the
// title and body of the pull request and every commit message of its branch from the API.
//
// NO CARVE-OUTS APPLY HERE. The rule's carve-outs are a rule H1, a release title and a verbatim
// external file; none of them is a title, body or commit message, and the rule says "Do not spread
// the character into the body under the title". A release title is written with `gh release`, not
// in a pull request.
//
// WHAT IT READS. `GET repos/{owner}/{repo}/pulls/{n}` for the title, body and commit count, then
// `GET .../pulls/{n}/commits`, through the helpers check-commit-session-links.mjs already proves: the
// commits read must equal the pull request's own count, or the read is refused as truncated and not
// reported clean.
//
// CONTROLS, run before the pull request is read: a planted dash on a known line of a multi-line text is
// found on that line, a CRLF text is split the same way, clean prose and the en dash (U+2013) are not,
// and the report never carries the character. A control misbehaving is exit 2.
//
// FINDINGS ARE WHERE, NEVER THE CHARACTER: the title, the body line, or the commit short SHA and line.
// This file carries no literal U+2014: it is built from the code point.
//
// EXIT CODES
//     0  the title, body and every commit message are free of it
//     1  one or more carry it; each is reported by location
//     2  the check did not run: a control failed, a read failed or was truncated, or the arguments were wrong
//
// USAGE
//     node check-pr-em-dashes.mjs --repo <owner/name> --pr <number>

import { realpathSync } from 'node:fs'
import { resolve } from 'node:path'
import { fileURLToPath } from 'node:url'

import { ghRead, readCommits } from './check-commit-session-links.mjs'

const DASH = String.fromCodePoint(0x2014)

/** The lines of one text that carry the dash, as 1-based numbers. */
export function dashLines(text) {
    return String(text ?? '').split(/\r?\n/).flatMap((line, index) => (line.includes(DASH) ? [index + 1] : []))
}

/** The report for one pull request: `{ status, lines }`. `pull` is the API object, `commits` its commits. */
export function report(pull, commits) {
    const lines = []
    const titleCount = dashLines(pull?.title).length
    if (titleCount > 0) lines.push('::error::The pull request title carries an em dash (U+2014). Use a colon, commas or parentheses.')
    for (const line of dashLines(pull?.body)) lines.push(`::error::The pull request body carries an em dash (U+2014) on line ${line}. A squash merge writes the body into the default branch's history, which is not rewritten.`)
    for (const commit of commits) {
        for (const line of dashLines(commit.commit?.message)) lines.push(`::error::Commit ${String(commit.sha).slice(0, 7)} carries an em dash (U+2014) on line ${line}. Reword the commit; a merged commit is not rewritten.`)
    }
    if (lines.length === 0) return { status: 0, lines: [`pr-em-dashes check: clean (title, body and ${commits.length} commit message(s) read, controls passed).`] }
    return { status: 1, lines }
}

/** Controls over `dashLines` and `report`, run before any read. Each failure is a returned message. */
export function controlFailures() {
    const failures = []
    const expect = (label, actual, wanted) => {
        if (actual !== wanted) failures.push(`${label}: got ${actual}, expected ${wanted}`)
    }
    expect('a dash on line 3 is found on line 3', dashLines(`one\ntwo\nthree ${DASH} x\nfour`).join(), '3')
    expect('CRLF text is split the same way', dashLines(`one\r\ntwo ${DASH}\r\nthree`).join(), '2')
    expect('two lines are both found', dashLines(`${DASH}\nx\n${DASH}`).join(), '1,3')
    expect('clean prose is not a hit', dashLines('plain prose, with a colon: and (parentheses).').length, 0)
    expect('the en dash is not a hit', dashLines(`1${String.fromCodePoint(0x2013)}2`).length, 0)
    expect('an empty or missing body is not a hit', dashLines(null).length + dashLines('').length, 0)
    const planted = report({ title: `a ${DASH} b`, body: `ok\n${DASH}` }, [{ sha: 'abcdef0123', commit: { message: `s\n\nx ${DASH} y` } }])
    expect('a planted title, body line and commit are all reported', planted.lines.length, 3)
    expect('the planted report is a finding', planted.status, 1)
    if (planted.lines.join('\n').includes(DASH)) failures.push('the report must not echo the character')
    expect('a clean pull request is exit 0', report({ title: 't', body: 'b' }, [{ sha: 'abcdef0123', commit: { message: 'm' } }]).status, 0)
    return failures
}

/** The command. `read` is injectable for tests. @returns {{status: number, lines: string[]}} */
export function main(argv = process.argv.slice(2), read = (path) => ghRead(path)) {
    let repo = ''
    let number = ''
    for (let i = 0; i < argv.length; i++) {
        if (argv[i] === '--repo') repo = argv[++i] ?? ''
        else if (argv[i] === '--pr') number = argv[++i] ?? ''
        else return { status: 2, lines: [`pr-em-dashes check: unknown argument ${argv[i]}`] }
    }
    if (!/^[\w.-]+\/[\w.-]+$/.test(repo) || !/^[1-9]\d*$/.test(number)) return { status: 2, lines: ['pr-em-dashes check: usage: node check-pr-em-dashes.mjs --repo <owner/name> --pr <number>'] }
    const failures = controlFailures()
    if (failures.length > 0) return { status: 2, lines: ['pr-em-dashes check: a control failed, so no pull request was read:', ...failures.map((line) => `  ${line}`)] }
    let pull
    let commits
    try {
        pull = read(`repos/${repo}/pulls/${number}`)
        commits = readCommits(repo, number, read)
    } catch (error) {
        return { status: 2, lines: [`pr-em-dashes check: could not read ${repo}#${number}: ${error.message}`] }
    }
    return report(pull, commits)
}

function invokedDirectly() {
    if (!process.argv[1]) return false
    try {
        return realpathSync(resolve(process.argv[1])) === realpathSync(fileURLToPath(import.meta.url))
    } catch {
        return false
    }
}

if (invokedDirectly()) {
    const { status, lines } = main()
    lines.forEach((line) => (status === 0 ? console.log(line) : console.error(line)))
    process.exitCode = status
}
