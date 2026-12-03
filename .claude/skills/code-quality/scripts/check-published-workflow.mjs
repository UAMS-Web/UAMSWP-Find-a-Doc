#!/usr/bin/env node
// check-published-workflow.mjs: fail when the published copy of the reusable CI workflow differs
// from its template (UAMS-Web/uams-claude-skills#490, follow-up to #485).
//
// The reusable workflow is authored at templates/ci-reusable.yml and published as a byte copy at
// .github/workflows/ci.yml in UAMS-Web/uams-ci-workflows, because a public repository can call only
// a public reusable workflow. A caller pins a release tag or commit of that published file, so the
// published copy at that ref is what callers run. Nothing else compares it with the template: an edit
// to either leaves callers running a workflow that differs from the checked and documented one.
//
// A published workflow can call another workflow of its own repository with a job-level
// `uses: ./.github/workflows/<file>` (the mutation jobs moved to mutate.yml this way, UAMS-Web/uams-ci-workflows#100).
// A caller never names that file, so it is not in the caller template, and a copy of ci.yml alone would
// leave most of the chain unchecked. The set of files to copy is therefore read from the published file
// itself: every workflow it calls (and every workflow those call) is compared with a template named
// <stem>-reusable.yml beside the root template (mutate.yml is mutate-reusable.yml), and a called
// workflow with no template is a finding.
//
// WHAT IT READS. The template, the published file at a ref, every workflow it calls at the same ref,
// and (when --ref is not given) the ref the caller template (templates/ci.yml) pins in its `uses:`
// line. The published files come from raw.githubusercontent.com, which needs no token because the
// repository is public.
//
// WHAT IT REPORTS. A difference names both files, the first differing line, and whether the two
// differ only in line endings. A published file it cannot read (a missing ref, a missing path, a
// network failure, an empty body) is exit 2, never a pass.
//
// CONTROLS, run before anything is compared: identical text must pass, text differing on one line
// must fail and name that line, and text differing only in line endings must fail and say so. A
// control misbehaving is exit 2.
//
// Usage, from the repository root of a checkout that carries the skill:
//     node .claude/skills/code-quality/scripts/check-published-workflow.mjs [--ref <tag-or-commit>]
//         [--repo <owner/name>] [--path <file>] [--template <file>] [--caller <file>]
//         [--published-file <file>]
//         [--published-dir <dir>]
// --published-file reads the published copy from a local file instead of GitHub (an offline run,
// or a clone of the published repository). The workflows it calls are then read from --published-dir
// (a directory holding them by file name), and without that option their copies are checked for
// presence only, and the output says their bytes were not compared and ends with a PARTIAL line.
// A called workflow that cannot be read is exit 2 even after a FAIL line has printed: the run could not tell, and the lines above it stand.
//
// EXIT CODES
//     0  the published copy is identical to the template, and so is every workflow it calls
//     1  a published copy differs, or a called workflow has no template; the finding is printed
//     2  the check did not run: a control failed, the pinned ref is unreadable, or the published file is unreadable

import { existsSync, readFileSync, realpathSync } from 'node:fs'
import { basename, dirname, join } from 'node:path'
import { fileURLToPath } from 'node:url'

export const PUBLISHED_REPO = 'UAMS-Web/uams-ci-workflows'
export const PUBLISHED_PATH = '.github/workflows/ci.yml'

const HERE = dirname(fileURLToPath(import.meta.url))
const DEFAULT_TEMPLATE = join(HERE, '..', 'templates', 'ci-reusable.yml')
const DEFAULT_CALLER = join(HERE, '..', 'templates', 'ci.yml')

/** The directory of workflows in a repository, and the prefix of a call to one of its own workflows. */
export const WORKFLOWS_DIR = '.github/workflows'

/**
 * The workflow files a workflow calls in its own repository: a `uses: ./.github/workflows/<file>` at any indentation, or
 * inside a flow mapping (`job: { uses: ... }`). A step can only use an action (`./.github/actions/...`), so the workflows
 * directory in the value is what separates a call, and a commented line is nothing.
 */
export function calledWorkflows(text) {
    const files = []
    for (const line of text.split(/\r?\n/)) {
        if (/^\s*#/.test(line)) continue
        const match = line.match(/(?:^|[\s{,])uses:\s*["']?\.\/\.github\/workflows\/([\w.-]+\.ya?ml)["']?\s*(?:#.*|[,}].*)?$/)
        if (match !== null && !files.includes(match[1])) files.push(match[1])
    }
    return files
}

/** The template a published workflow file is kept as: ci.yml is ci-reusable.yml, mutate.yml is mutate-reusable.yml. */
export const templateName = (file) => file.replace(/\.ya?ml$/, '-reusable.yml')

/**
 * The workflows a template calls, walked through their own templates, that have no template copy in `dir`. Each entry
 * names the called file and the template it would need. `read` returns a template's text and throws when it is absent.
 */
export function templateGaps(rootText, dir, read = (path) => readFileSync(path, 'utf8')) {
    const gaps = []
    const seen = new Set()
    const queue = calledWorkflows(rootText)
    while (queue.length > 0) {
        const file = queue.shift()
        if (seen.has(file)) continue
        seen.add(file)
        const template = join(dir, templateName(file))
        let text
        try {
            text = read(template)
        } catch {
            gaps.push({ file, template })
            continue
        }
        queue.push(...calledWorkflows(text))
    }
    return gaps
}

/** True for a release tag (vX.Y.Z) or a full commit hash: the only refs a caller may pin. */
export const isReleaseRef = (ref) => /^v\d+\.\d+\.\d+$/.test(ref) || /^[0-9a-f]{40}$/.test(ref)

/** The ref a caller template pins, or undefined when it has no `uses:` line of the published workflow. */
export function pinnedRef(callerText, repo = PUBLISHED_REPO, path = PUBLISHED_PATH) {
    const escaped = `${repo}/${path}`.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
    const line = new RegExp(`^\\s*(?:-\\s*)?uses:\\s*["']?${escaped}@([^\\s"'#]+)`)
    for (const text of callerText.split(/\r?\n/)) {
        const match = text.match(line)
        if (match !== null) return match[1]
    }
    return undefined
}

/**
 * Findings for a published copy against the template, compared as bytes. Each finding names the first
 * differing line, and says when the only difference is the line endings or the bytes alone (a byte
 * order mark, or sequences that are not valid UTF-8 and decode alike).
 */
export function compare(templateInput, publishedInput, names = { template: 'template', published: 'published copy' }) {
    const templateBytes = Buffer.isBuffer(templateInput) ? templateInput : Buffer.from(templateInput, 'utf8')
    const publishedBytes = Buffer.isBuffer(publishedInput) ? publishedInput : Buffer.from(publishedInput, 'utf8')
    if (templateBytes.equals(publishedBytes)) return []
    const templateText = templateBytes.toString('utf8')
    const publishedText = publishedBytes.toString('utf8')
    const where = `${names.published} differs from ${names.template}`
    const withoutBom = (text) => text.replace(/^﻿/, '')
    if (withoutBom(templateText) === withoutBom(publishedText)) return [`${where} in bytes only (a byte order mark or invalid UTF-8), not in any line`]
    const normalize = (text) => text.replace(/\r\n/g, '\n')
    if (normalize(templateText) === normalize(publishedText)) return [`${where} in line endings only (CRLF against LF)`]
    const a = normalize(templateText).split('\n')
    const b = normalize(publishedText).split('\n')
    const count = Math.max(a.length, b.length)
    const show = (line) => (line === undefined ? '(end of file)' : JSON.stringify(line))
    for (let i = 0; i < count; i++) {
        if (a[i] !== b[i]) return [`${where}, first at line ${i + 1}: template has ${show(a[i])}, published has ${show(b[i])}`]
    }
    return [where]
}

/** Control failures; empty when the comparison tells the three cases apart. */
export function controlFailures() {
    const failed = []
    const base = 'name: CI chain\non: workflow_call\njobs: {}\n'
    if (compare(base, base).length !== 0) failed.push('identical text was reported as different')
    const changed = compare(base, base.replace('jobs: {}', 'jobs: { a: {} }'))
    if (changed.length !== 1 || !/first at line 3/.test(changed[0])) failed.push('a one-line difference was not reported at its line')
    const endings = compare(base, base.replace(/\n/g, '\r\n'))
    if (endings.length !== 1 || !/line endings only/.test(endings[0])) failed.push('a line-ending difference was not reported as one')
    const shorter = compare(base, 'name: CI chain\non: workflow_call\n')
    if (shorter.length !== 1) failed.push('a truncated copy was not reported')
    if (compare(base, '\uFEFF' + base).length !== 1 || !/bytes only/.test(compare(base, '\uFEFF' + base)[0])) failed.push('a byte order mark was not reported')
    if (compare(Buffer.from([0x61, 0xff]), Buffer.from([0x61, 0xfe])).length !== 1) failed.push('differing invalid UTF-8 bytes were reported as identical')
    if (!isReleaseRef('v1.2.3') || !isReleaseRef('a'.repeat(40)) || isReleaseRef('main') || isReleaseRef('v1.2') || isReleaseRef('A'.repeat(40))) failed.push('the pin rule accepted or rejected the wrong refs')
    const pin = pinnedRef('jobs:\n  checks:\n    uses: UAMS-Web/uams-ci-workflows/.github/workflows/ci.yml@v1.2.3\n')
    if (pin !== 'v1.2.3') failed.push('the pinned ref was not read from a uses line')
    if (pinnedRef('# uses: UAMS-Web/uams-ci-workflows/.github/workflows/ci.yml@v9.9.9\n') !== undefined) failed.push('a commented uses line was read as a pin')
    if (pinnedRef('x: y # uses: UAMS-Web/uams-ci-workflows/.github/workflows/ci.yml@v9.9.9\n') !== undefined) failed.push('a trailing comment was read as a pin')
    if (pinnedRef('    uses: "UAMS-Web/uams-ci-workflows/.github/workflows/ci.yml@v1.2.3"\n') !== 'v1.2.3') failed.push('a quoted pin was misread')
    const calls = ['jobs:', '  a:', '    uses: ./.github/workflows/mutate.yml', '  b:', '    uses: "./.github/workflows/mutate.yml" # again', '  c:', '    steps:', '      - uses: ./.github/actions/setup', '  # d:', '  #   uses: ./.github/workflows/commented.yml', '  e:', '    uses: org/repo/.github/workflows/other.yml@v1', ''].join('\n')
    if (calledWorkflows(calls).join() !== 'mutate.yml') failed.push('the called workflows were not read as exactly mutate.yml from job-level own-repository calls')
    const indented = ['jobs:', '    mutation:', '        uses: ./.github/workflows/mutate.yml', '    other: { uses: ./.github/workflows/b.yml, with: {} }', ''].join('\n')
    if (calledWorkflows(indented).join() !== 'mutate.yml,b.yml') failed.push('a call at four-space indentation or in a flow mapping was not read')
    if (templateName('mutate.yml') !== 'mutate-reusable.yml' || templateName('ci.yml') !== 'ci-reusable.yml') failed.push('a workflow file was not mapped to its template name')
    const files = new Map([['x/ci-reusable.yml', calls], ['x/mutate-reusable.yml', 'jobs:\n  z:\n    uses: ./.github/workflows/deeper.yml\n']])
    const gaps = templateGaps(calls, 'x', (path) => {
        const text = files.get(path.replace(/\\/g, '/'))
        if (text === undefined) throw new Error('absent')
        return text
    })
    if (gaps.length !== 1 || gaps[0].file !== 'deeper.yml') failed.push('a workflow called through a template with no copy of its own was not reported')
    return failed
}

/** Why a repository, ref or path cannot be put in the fetch URL as given, or undefined when it can. */
export function unsafeParts({ repo, ref, path }) {
    if (!/^[\w.-]+\/[\w.-]+$/.test(repo)) return `the repository ${JSON.stringify(repo)} is not owner/name`
    if (!/^[A-Za-z0-9._-]+$/.test(ref) || ref.includes('..')) return `the ref ${JSON.stringify(ref)} is not a tag, commit or plain branch name`
    if (!/^[\w./-]+$/.test(path) || path.split('/').includes('..')) return `the path ${JSON.stringify(path)} is not a plain relative path`
    return undefined
}

/** The published bytes at a ref, or an error naming why they could not be read. */
export async function readPublished({ repo, ref, path }, fetchImpl = fetch) {
    const unsafe = unsafeParts({ repo, ref, path })
    if (unsafe !== undefined) return { error: unsafe }
    const url = `https://raw.githubusercontent.com/${repo}/${ref}/${path}`
    let response
    try {
        response = await fetchImpl(url)
    } catch (error) {
        return { error: `could not fetch ${url}: ${error.message}` }
    }
    if (!response.ok) return { error: `${url} answered ${response.status}; the ref or the path does not exist, or the repository is not public` }
    const bytes = Buffer.from(await response.arrayBuffer())
    if (bytes.toString('utf8').trim() === '') return { error: `${url} answered an empty body` }
    return { bytes, url }
}

const option = (argv, name) => {
    const index = argv.indexOf(name)
    return index === -1 ? undefined : argv[index + 1]
}

export async function main(argv, out = (line) => console.log(line), fetchImpl = fetch) {
    const broken = controlFailures()
    if (broken.length > 0) {
        out(`check-published-workflow: BROKEN INSTRUMENT, a control failed: ${broken.join('; ')}`)
        return 2
    }
    const repo = option(argv, '--repo') ?? PUBLISHED_REPO
    const path = option(argv, '--path') ?? PUBLISHED_PATH
    const templatePath = option(argv, '--template') ?? DEFAULT_TEMPLATE
    let templateBytes
    try {
        templateBytes = readFileSync(templatePath)
    } catch (error) {
        out(`check-published-workflow: cannot read the template ${templatePath}: ${error.message}`)
        return 2
    }
    let ref = option(argv, '--ref')
    if (ref === undefined) {
        const callerPath = option(argv, '--caller') ?? DEFAULT_CALLER
        try {
            ref = pinnedRef(readFileSync(callerPath, 'utf8'), repo, path)
        } catch (error) {
            out(`check-published-workflow: cannot read the caller template ${callerPath}: ${error.message}`)
            return 2
        }
        if (ref === undefined) {
            out(`check-published-workflow: ${callerPath} pins no ref of ${repo}/${path}; pass --ref`)
            return 2
        }
        if (!isReleaseRef(ref)) {
            out(`check-published-workflow: ${callerPath} pins ${ref}, which is not a release tag (vX.Y.Z) or a full commit hash; a branch moves under its callers`)
            return 2
        }
    }
    let published
    const local = option(argv, '--published-file')
    const localDir = option(argv, '--published-dir')
    if (local !== undefined) {
        try {
            published = { bytes: readFileSync(local), url: local }
        } catch (error) {
            out(`check-published-workflow: cannot read the published file ${local}: ${error.message}`)
            return 2
        }
        if (published.bytes.toString('utf8').trim() === '') {
            out(`check-published-workflow: ${local} is empty`)
            return 2
        }
    } else {
        published = await readPublished({ repo, ref, path }, fetchImpl)
        if (published.error !== undefined) {
            out(`check-published-workflow: ${published.error}`)
            return 2
        }
    }
    out(`check-published-workflow: comparing ${templatePath} with ${repo}/${path}@${ref}`)
    const findings = compare(templateBytes, published.bytes, { template: templatePath, published: `${repo}/${path}@${ref}` })
    for (const finding of findings) out(`FAIL: ${finding}`)
    if (findings.length === 0) out('check-published-workflow: clean (the published copy is identical to the template)')

    // Every workflow the published file calls, and every workflow those call, at the same ref.
    const templateDir = dirname(templatePath)
    const seen = new Set([basename(path)])
    let unread = 0
    const queue = calledWorkflows(published.bytes.toString('utf8')).map((file) => [file, basename(path)])
    while (queue.length > 0) {
        const [file, caller] = queue.shift()
        if (seen.has(file)) continue
        seen.add(file)
        const calledTemplate = join(templateDir, templateName(file))
        const label = `${repo}/${WORKFLOWS_DIR}/${file}@${ref}`
        let calledBytes
        if (local !== undefined && localDir === undefined) {
            out(`check-published-workflow: ${file} is called by ${caller}; its bytes were not compared (offline run with no --published-dir)`)
            unread++
            if (!existsSync(calledTemplate)) {
                const finding = `${label} is called by ${caller} (uses: ./${WORKFLOWS_DIR}/${file}) and has no template: expected ${calledTemplate}`
                out(`FAIL: ${finding}`)
                findings.push(finding)
            } else {
                // Without the called bytes, the calls it makes are read from its template, so a gap below it is still found.
                queue.push(...calledWorkflows(readFileSync(calledTemplate, 'utf8')).map((next) => [next, file]))
            }
            continue
        }
        if (local !== undefined) {
            try {
                calledBytes = readFileSync(join(localDir, file))
            } catch (error) {
                out(`check-published-workflow: cannot read the called workflow ${join(localDir, file)}: ${error.message}`)
                return 2
            }
        } else {
            const calledPublished = await readPublished({ repo, ref, path: `${WORKFLOWS_DIR}/${file}` }, fetchImpl)
            if (calledPublished.error !== undefined) {
                out(`check-published-workflow: ${calledPublished.error}`)
                return 2
            }
            calledBytes = calledPublished.bytes
        }
        queue.push(...calledWorkflows(calledBytes.toString('utf8')).map((next) => [next, file]))
        if (!existsSync(calledTemplate)) {
            const finding = `${label} is called by ${caller} (uses: ./${WORKFLOWS_DIR}/${file}) and has no template: expected ${calledTemplate}`
            out(`FAIL: ${finding}`)
            findings.push(finding)
            continue
        }
        out(`check-published-workflow: comparing ${calledTemplate} with ${label}`)
        const calledFindings = compare(readFileSync(calledTemplate), calledBytes, { template: calledTemplate, published: label })
        for (const finding of calledFindings) out(`FAIL: ${finding}`)
        if (calledFindings.length === 0) out(`check-published-workflow: clean (${file} is identical to ${templateName(file)})`)
        findings.push(...calledFindings)
    }
    if (unread > 0 && findings.length === 0) out(`check-published-workflow: PARTIAL: ${unread} called workflow(s) were not compared byte for byte; the clean line above covers the root file only`)
    return findings.length === 0 ? 0 : 1
}

if (process.argv[1] !== undefined && realpathSync(fileURLToPath(import.meta.url)) === realpathSync(process.argv[1])) process.exitCode = await main(process.argv.slice(2))
