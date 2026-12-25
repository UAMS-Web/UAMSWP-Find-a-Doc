<?php

declare(strict_types=1);

/**
 * Skip-baseline guard: fail a test run whose skipped-test count exceeds the count
 * recorded for it.
 *
 * A gate that treats "zero failures" as success reports PASS on a run that silently
 * skipped tests, having tested less than it should have. Skipping is a legitimate way
 * for a suite to degrade when an input it needs (a submodule, a fixture, a service) is
 * unavailable, and the guard does not forbid it. What it removes is the invisibility:
 * the coverage loss is indistinguishable, in the output, from a healthy run.
 *
 * Written in PHP rather than Node so that a CI job which sets up PHP and nothing else
 * can run it without a new toolchain pin.
 *
 * USAGE
 *     php check-skip-baseline.php --report=<junit.xml> --baseline=<baseline.json>
 *                                 [--band=<name>] [--base=<ref>]
 *
 *     --report    JUnit report written by `pest --log-junit=<path>` (or paratest's merge)
 *     --baseline  The baseline document; see "BASELINE FORMAT"
 *     --band      Which entry of the baseline applies. Defaults to `suite`. Use one name
 *                 per independently-run group of tests (for example `parallel` and
 *                 `serial`), each with its own report.
 *
 *     --base      A git revision, normally a pull request's base commit. Every band that
 *                 is new since <ref>, or whose entry differs from the same band at <ref>,
 *                 must carry `owner` (a GitHub handle, `@` optional) and `review`
 *                 (a date written YYYY-MM-DD). The check applies to every band in the
 *                 document, not only the one --band selects, since the pull request is
 *                 what added or changed it. A band unchanged since <ref> passes without
 *                 them, so a repository's existing bands stay green. No date is compared
 *                 with today: the monthly review is recorded in the tracking issue (the
 *                 `writing-issues` skill's exceptions section), not by a clock. Without
 *                 --base nothing about owners is read.
 *
 *     Every option is written `--name=<value>`. The space form (`--band serial`), a bare
 *     or empty option and an unrecognized flag all fail, since each would otherwise be
 *     dropped and the band judged against `suite`.
 *
 * BASELINE FORMAT
 *     {
 *         "bands": {
 *             "suite": { "expected": 3, "why": "Three cases skip when X is unavailable.",
 *                        "owner": "@example-user", "review": "2027-01-24" }
 *         }
 *     }
 *
 *     `expected` is a non-negative integer, the number of skipped cases the band is
 *     known to produce. `why` is free text and is not read by the script; it is the
 *     reviewer's record of what the skips are. `owner` and `review` are read only under
 *     --base. A top-level `_comment` is ignored.
 *     Raising `expected` is a reviewable change to this file, and the pull request
 *     should say why each new skip is correct.
 *
 * EXIT
 *     0  at or under the baseline
 *     1  above the baseline, a band added or changed since --base without a well-formed
 *        owner and review, or the report, the baseline or the band entry is missing,
 *        unreadable or malformed. A band that produced no usable report has not been
 *        verified, and treating that as a pass would reinstate the silence this guard
 *        exists to remove.
 */

/**
 * Extract every skipped `<testcase>` from a PHPUnit or paratest JUnit report.
 *
 * The discriminator is structure, not a tag count: a passing case is written
 * self-closing (`<testcase ... />`), a skipped one wraps a `<skipped/>` child. A
 * parser keying on `<testcase` reports every test in the suite as skipped.
 *
 * Parsed with DOM rather than by regex because a test name is free text that reaches
 * the report as an attribute value, and libxml does not escape `>` there. An
 * attribute-scanning pattern ends its match on that `>` and re-enters the document
 * mid-element, so case boundaries shift: a regex parser counted the single skip of a
 * report whose passing test was named `it prefers a > b`, but reported it as
 * `(unnamed)`, losing the identity this guard exists to print.
 *
 * The skip reason is deliberately not extracted: PHPUnit writes a bare `<skipped/>`
 * with no attributes, and paratest's merger does the same, so the report holds no
 * reason to read. The test identity is what the report can prove, and it is enough to
 * go and look.
 *
 * @param  string  $xml  The JUnit report contents
 * @return list<array{name: string, class: string}>
 *
 * @throws RuntimeException When the report is empty or not parseable XML
 */
function parseSkippedCases(string $xml): array
{
    if (trim($xml) === '') {
        throw new RuntimeException('The JUnit report is empty, so the band cannot be verified.');
    }

    $document = new DOMDocument;

    // A truncated report (a run killed mid-write) must fail, never read as zero.
    if (! @$document->loadXML($xml)) {
        throw new RuntimeException('The JUnit report is not parseable XML, so the band cannot be verified.');
    }

    $skipped = [];

    /** @var DOMNodeList<DOMElement> $cases */
    $cases = (new DOMXPath($document))->query('//testcase[skipped]');

    foreach ($cases as $case) {
        // paratest's merger writes `class`; PHPUnit's own logger writes `classname`.
        $class = $case->getAttribute('class') !== ''
            ? $case->getAttribute('class')
            : $case->getAttribute('classname');

        $skipped[] = [
            'name' => $case->getAttribute('name') !== '' ? $case->getAttribute('name') : '(unnamed)',
            'class' => $class,
        ];
    }

    return $skipped;
}

/**
 * Compare a band's skips against its baseline.
 *
 * Under baseline never fails: fewer skips means more tests ran, and failing there would
 * punish the fix for a skip.
 *
 * @param  list<array{name: string, class: string}>  $skippedCases
 * @param  int  $expected  The recorded baseline for this band
 * @return array{ok: bool, actual: int, expected: int, excess: int, under: bool}
 */
function evaluateSkipBaseline(array $skippedCases, int $expected): array
{
    $actual = count($skippedCases);
    $excess = $actual - $expected;

    return [
        'ok' => $excess <= 0,
        'actual' => $actual,
        'expected' => $expected,
        'excess' => $excess,
        'under' => $excess < 0,
    ];
}

/**
 * Read a band's expected skip count out of the baseline document.
 *
 * @param  string  $baselineRaw  The baseline JSON
 * @param  string  $band  The band key
 * @return int The expected skip count
 *
 * @throws RuntimeException When the document is not JSON, or the band has no valid entry
 */
function expectedSkipsForBand(string $baselineRaw, string $band): int
{
    /** @var array{bands?: array<string, array{expected?: mixed}>}|null $parsed */
    $parsed = json_decode($baselineRaw, true);

    if (! is_array($parsed)) {
        throw new RuntimeException('The baseline document is not valid JSON.');
    }

    $expected = $parsed['bands'][$band]['expected'] ?? null;

    if (! is_int($expected) || $expected < 0) {
        throw new RuntimeException("No skip baseline recorded for band \"{$band}\": expected a non-negative integer at bands.{$band}.expected.");
    }

    return $expected;
}

/**
 * Whether a band entry names a well-formed owner and review date.
 *
 * @param  mixed  $entry  The band's entry from the baseline document
 * @return list<string> What is missing or malformed; empty when both are well formed
 */
function ownerProblems($entry): array
{
    $problems = [];
    $owner = is_array($entry) ? ($entry['owner'] ?? null) : null;
    $review = is_array($entry) ? ($entry['review'] ?? null) : null;

    if (! is_string($owner) || preg_match('/^@?[A-Za-z0-9](?:[A-Za-z0-9]|-(?=[A-Za-z0-9])){0,38}$/', $owner) !== 1) {
        $problems[] = 'owner (a GitHub handle)';
    }

    if (! is_string($review) || ! isIsoDate($review)) {
        $problems[] = 'review (a date written YYYY-MM-DD)';
    }

    return $problems;
}

/**
 * Whether a string is a calendar date written YYYY-MM-DD. Never compared with today.
 */
function isIsoDate(string $value): bool
{
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $part) !== 1) {
        return false;
    }

    return checkdate((int) $part[2], (int) $part[3], (int) $part[1]);
}

/**
 * Whether two band entries are the same in every field, compared strictly so that `true` does not
 * equal a string. The order of the fields does not count.
 *
 * @param  mixed  $a
 * @param  mixed  $b
 */
function sameEntry($a, $b): bool
{
    if (is_array($a) && is_array($b)) {
        ksort($a);
        ksort($b);
    }

    return $a === $b;
}

/**
 * The bands added or changed since the base document that lack a well-formed owner and review.
 *
 * A band counts as changed when its entry differs from the same band at the base in any field,
 * so an edit that removes or breaks the owner of an existing band is caught as well.
 *
 * @param  string  $currentRaw  The baseline JSON in the working tree
 * @param  string|null  $baseRaw  The baseline JSON at the base, or null when the file did not exist there
 * @return array<string, list<string>> Band name => what is missing
 *
 * @throws RuntimeException When either document is not JSON with a `bands` object
 */
function unownedChangedBands(string $currentRaw, ?string $baseRaw): array
{
    $current = json_decode($currentRaw, true);

    if (! is_array($current) || ! is_array($current['bands'] ?? null)) {
        throw new RuntimeException('The baseline document has no "bands" object.');
    }

    $baseBands = [];

    if ($baseRaw !== null) {
        $base = json_decode($baseRaw, true);

        if (! is_array($base) || ! is_array($base['bands'] ?? null)) {
            throw new RuntimeException('The baseline document at the base revision has no "bands" object.');
        }

        $baseBands = $base['bands'];
    }

    $unowned = [];

    foreach ($current['bands'] as $name => $entry) {
        if (array_key_exists($name, $baseBands) && sameEntry($baseBands[$name], $entry)) {
            continue;
        }

        $problems = ownerProblems($entry);

        if ($problems !== []) {
            $unowned[(string) $name] = $problems;
        }
    }

    return $unowned;
}

/**
 * Read a file as it stood at a git revision.
 *
 * @return string|null The contents, or null when the revision has no such file
 *
 * @throws RuntimeException When git cannot run or the revision does not resolve
 */
function fileAtRevision(string $ref, string $path): ?string
{
    $git = static function (array $args): array {
        $process = proc_open(array_merge(['git'], $args), [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);

        if (! is_resource($process)) {
            throw new RuntimeException('git could not be started.');
        }

        $out = (string) stream_get_contents($pipes[1]);
        $err = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $out, $err];
    };

    [$status, , $err] = $git(['rev-parse', '--verify', '--quiet', $ref.'^{commit}']);

    if ($status !== 0) {
        throw new RuntimeException("The base revision \"{$ref}\" does not resolve to a commit".($err !== '' ? ': '.trim($err) : '').'; fetch it before running with --base.');
    }

    // Read the baseline at the revision by its path from the repository's top level, so a relative
    // or an absolute --baseline names the same file. A file the revision does not hold is absent;
    // any other git failure is an error, never "absent".
    [$status, $top, $err] = $git(['rev-parse', '--show-toplevel']);
    $top = realpath(trim($top));
    $file = realpath($path);

    if ($status !== 0 || $top === false || $file === false) {
        throw new RuntimeException("{$path} could not be placed in a git checkout to read it at {$ref}".($err !== '' ? ': '.trim($err) : '.'));
    }

    $top = rtrim($top, '/\\');

    if (strncasecmp($file, $top.DIRECTORY_SEPARATOR, strlen($top) + 1) !== 0) {
        throw new RuntimeException("{$path} is outside the git checkout at {$top}, so it cannot be read at {$ref}.");
    }

    $relative = str_replace('\\', '/', substr($file, strlen($top) + 1));
    [$status, $listed, $err] = $git(['-C', $top, 'ls-tree', '--full-tree', '--name-only', $ref, '--', $relative]);

    if ($status !== 0) {
        throw new RuntimeException("git could not list {$relative} at {$ref}: ".trim($err));
    }

    if (trim($listed) === '') {
        return null;
    }

    [$status, $out, $err] = $git(['-C', $top, 'show', $ref.':'.$relative]);

    if ($status !== 0) {
        throw new RuntimeException("git could not read {$path} at {$ref}: ".trim($err));
    }

    return $out;
}

$options = getopt('', ['report:', 'baseline:']);
$report = $options['report'] ?? null;
$baselinePath = $options['baseline'] ?? null;

// --band selects which baseline entry applies, so a value that is not read must fail
// rather than fall back to `suite`: judging a band against another band's entry reports
// a pass for the wrong question. getopt cannot be trusted with it. An optional-value
// option accepts only `--band=<name>`; `--band serial` (a space) reads as a flag with no
// value, and a misspelled flag is dropped without a word. Read every argument from argv,
// and refuse anything that is not one of the three documented `--name=value` forms.
$band = 'suite';
$baseRef = null;

foreach (array_slice($argv, 1) as $argument) {
    if (preg_match('/^--(report|baseline|band|base)=(.+)$/s', (string) $argument, $flag) !== 1) {
        fwrite(STDERR, "Skip baseline: unrecognized or valueless argument \"{$argument}\"; every option is written --name=<value> (--report, --baseline, --band, --base).\n");
        exit(1);
    }

    if ($flag[1] === 'band') {
        $band = $flag[2];
    }

    if ($flag[1] === 'base') {
        $baseRef = $flag[2];
    }
}

if (! is_string($report) || ! is_string($baselinePath)) {
    fwrite(STDERR, "Usage: php check-skip-baseline.php --report=<junit.xml> --baseline=<baseline.json> [--band=<name>] [--base=<ref>]\n");
    exit(1);
}

if (! is_file($report)) {
    fwrite(STDERR, "Skip baseline: no JUnit report at {$report}, so the {$band} band cannot be verified.\n");
    exit(1);
}

if (! is_file($baselinePath)) {
    fwrite(STDERR, "Skip baseline: no baseline document at {$baselinePath}.\n");
    exit(1);
}

// A misconfigured guard must read as a failure, not as a stack trace.
try {
    $baselineRaw = (string) file_get_contents($baselinePath);
    $expected = expectedSkipsForBand($baselineRaw, $band);
    $unowned = $baseRef === null ? [] : unownedChangedBands($baselineRaw, fileAtRevision($baseRef, $baselinePath));
    $skipped = parseSkippedCases((string) file_get_contents($report));
} catch (RuntimeException $failure) {
    fwrite(STDERR, "Skip baseline: {$failure->getMessage()}\n");
    exit(1);
}

$result = evaluateSkipBaseline($skipped, $expected);

foreach ($unowned as $name => $problems) {
    fwrite(STDERR, "Skip baseline: band \"{$name}\" was added or changed since {$baseRef} and is missing a well-formed ".implode(' and ', $problems).". Every exception names its owner and next review date (the writing-issues skill's exceptions section).\n");
}

if ($result['ok'] && $unowned !== []) {
    exit(1);
}

if ($result['ok']) {
    $note = $result['under'] ? ' (below baseline: more tests ran than expected)' : '';
    echo "Skip baseline OK: {$band} band skipped {$result['actual']}, baseline {$result['expected']}{$note}.\n";
    exit(0);
}

fwrite(STDERR, "Skip baseline EXCEEDED: {$band} band skipped {$result['actual']}, baseline {$result['expected']} (+{$result['excess']}).\n");
fwrite(STDERR, "Tests skipped in this band:\n");

foreach ($skipped as $case) {
    fwrite(STDERR, "  - {$case['class']}::{$case['name']}\n");
}

fwrite(
    STDERR,
    "\nA skip above baseline means the band tested LESS than it should have and would "
    .'otherwise have reported PASS. Find why the test stopped running (an unavailable '
    .'submodule, fixture or service, or a guard firing on an input that should have '
    ."resolved) before touching {$baselinePath}.\n"
);

exit(1);
