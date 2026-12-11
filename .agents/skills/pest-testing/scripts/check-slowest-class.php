<?php

declare(strict_types=1);

/**
 * Slowest-class cost guard: fail a test run whose costliest test class takes too large
 * a share of the run's summed class time, or exceeds an absolute backstop.
 *
 * A gate reports PASS on any duration, so nothing pins what a suite costs, and a change
 * that doubles per-test cost, or lets one class grow until it binds a parallel run,
 * passes in silence. Both have happened without anything going red.
 *
 * WHAT THE NUMBER IS. A JUnit `time` attribute is the wall-clock time each test took,
 * not the CPU time it used, so a class's summed `time` moves with machine load exactly
 * as the run's wall time does: on an oversubscribed host every class inflates together.
 * An absolute ceiling on that number is a flaky wall-time assertion one level down.
 *
 * WHY A SHARE. The costliest class's share of the summed class time is dimensionless,
 * so inflation that hits every class alike cancels out of it. It is also the quantity
 * that decides whether a class binds a parallel run: paratest distributes by class, so
 * no scheduler finishes sooner than its largest single unit, and a class starts
 * costing wall-clock once its share passes 1/workers.
 *
 * WHY AN ABSOLUTE BACKSTOP AS WELL. A share cannot see growth that hits every class at
 * once, such as a per-test boot cost, which raises every class together and leaves
 * every share where it was. The backstop catches that, and it is set far enough above
 * contended readings that load alone does not reach it.
 *
 * WHY A FLOOR. A suite that sums to a fraction of a second has no parallel run worth
 * balancing, and with one booting class it takes most of the summed time however it is
 * split, so a share ceiling fails it with nothing to fix.
 * Below `--share-floor` seconds of summed class time the share check is skipped and says
 * so; the backstop is still checked.
 *
 * WHY ARCHITECTURE TESTS ARE A BAND OF THEIR OWN. Pest's `arch()` rules are static
 * checks, not test work that runs in parallel, and each rule that names a namespace in
 * `toUse()` pays a once-per-process warm-up for that namespace in the first test that
 * names it (measured: about 4 s each for two framework namespaces, then 0.01 s for
 * every later rule). The charge is fixed per namespace and grows with each namespace
 * a suite's rules name, so a class holding them is as slow split as whole, and
 * counting it as ordinary test time fails the share check with every test passing.
 * A class whose short name is `Arch`, `ArchTest`, `ArchitectureTest` (or the plural),
 * or one named with `--arch-class`, is reported as the architecture band: its time
 * is left out of the summed class time the share and the floor are taken from, and
 * the share is judged over the other classes. The backstop still applies to it.
 *
 * KNOWN LIMIT. A share cancels inflation spread across the run, not a load spike
 * confined to the window in which the costliest class runs. In a serial run that window
 * holds one class, so the share is less stable there and wants a looser ceiling.
 *
 * The signal costs nothing extra: a run already logging `--log-junit` carries a `time`
 * attribute per `<testcase>`.
 *
 * Written in PHP rather than Node so that a CI job which sets up PHP and nothing else
 * can run it without a new toolchain pin.
 *
 * USAGE
 *     php check-slowest-class.php --report=<junit.xml> [--band=<name>]
 *                                 [--share-ceiling=<percent>] [--ceiling=<seconds>]
 *                                 [--share-floor=<seconds>] [--arch-class=<class>]...
 *
 *     --report         JUnit report written by `pest --log-junit=<path>`
 *     --band           A label for the output only. Defaults to `suite`.
 *     --share-ceiling  The largest share of summed class time one class may take, in
 *                      percent. Defaults to 25.
 *     --ceiling        The largest time one class may take, in seconds. Defaults to 900.
 *     --share-floor    The summed class time, in seconds, below which the share check is
 *                      skipped. Defaults to 0, which never skips it. It is compared with the
 *                      summed class time without the architecture band.
 *     --arch-class     A class to treat as the architecture band, by full or short name.
 *                      Repeatable. Adds to the names recognized without it.
 *
 * THRESHOLDS
 *     The defaults are deliberately loose starting points, not measurements of any
 *     suite. Replace them with values derived from the suite being guarded: measure the
 *     costliest class's share and time on several quiet and several busy runs, then set
 *     the share ceiling a margin above the worst observed share and below 100 divided
 *     by the number of parallel workers (the point at which a class starts binding the
 *     run), and the backstop several times the worst quiet reading. Pass them as flags
 *     from the CI step so the numbers are reviewable beside the command that uses them.
 *     Raising either is a deliberate act: a class near its ceiling is closing on the
 *     point where it bounds the run while other workers idle, and splitting it is
 *     usually better than moving the number.
 *
 * EXIT
 *     0  the costliest class is within both its share ceiling and the backstop, or the
 *        summed class time is under the share floor and the class is within the backstop
 *     1  it is over either one, or the report is missing, cannot be parsed, or carries no
 *        durations. A run that produced no usable report has not been verified, and
 *        passing it would reinstate the silence this guard exists to remove.
 */
const DEFAULT_SHARE_CEILING_PERCENT = 25.0;
const DEFAULT_BACKSTOP_SECONDS = 900.0;
const DEFAULT_SHARE_FLOOR_SECONDS = 0.0;

/**
 * Whether a class is an architecture test: a short name of `Arch`, `ArchTest`,
 * `ArchitectureTest` or the plural, or a name given with `--arch-class`.
 *
 * @param  list<string>  $extra  Full or short class names to treat as architecture tests
 */
function isArchitectureClass(string $class, array $extra = []): bool
{
    $position = strrpos($class, '\\');
    $short = $position === false ? $class : substr($class, $position + 1);

    return preg_match('/^(?:Arch|Architecture)(?:Test)?s?$/i', $short) === 1
        || in_array($class, $extra, true)
        || in_array($short, $extra, true);
}

/**
 * Sum each test class's `time` across every `<testcase>` in a JUnit report.
 *
 * Parsed with DOM rather than by regex because a test name is free text that reaches
 * the report as an attribute value, and libxml does not escape `>` there. An
 * attribute-scanning pattern ends its match on that `>` and re-enters the document
 * mid-element, shifting every case boundary after it.
 *
 * Aggregated from `<testcase>` rather than read off `<testsuite time="...">` because
 * paratest merges per-process reports: one class can appear as several `<testsuite>`
 * elements, and taking any single one under-reports the class. Summing the leaves is
 * correct under either shape.
 *
 * @param  string  $xml  The JUnit report contents
 * @return array<string, float> Total seconds per class, highest first
 *
 * @throws RuntimeException When the report is not parseable XML, or carries no timings
 */
function slowestClassTotals(string $xml): array
{
    if (trim($xml) === '') {
        throw new RuntimeException('The JUnit report is empty, so the band cannot be verified.');
    }

    $document = new DOMDocument;

    // A truncated report (a run killed mid-write) must fail, never read as zero.
    if (! @$document->loadXML($xml)) {
        throw new RuntimeException('The JUnit report is not parseable XML, so the band cannot be verified.');
    }

    $totals = [];

    /** @var DOMNodeList<DOMElement> $cases */
    $cases = (new DOMXPath($document))->query('//testcase');

    foreach ($cases as $case) {
        // paratest's merger writes `class`; PHPUnit's own logger writes `classname`.
        // A case carrying neither is still counted, under a name that says so:
        // dropping it would be the silent under-report this guard exists to remove.
        $class = $case->getAttribute('class') !== ''
            ? $case->getAttribute('class')
            : ($case->getAttribute('classname') !== '' ? $case->getAttribute('classname') : '(unattributed)');

        $totals[$class] = ($totals[$class] ?? 0.0) + (float) $case->getAttribute('time');
    }

    if ($totals === []) {
        throw new RuntimeException('The JUnit report holds no <testcase> elements, so the band cannot be verified.');
    }

    // Every case timed at zero means the report carries no usable durations, so a PASS
    // here would assert nothing at all. That is a setup failure, not a pass.
    if (array_sum($totals) <= 0.0) {
        throw new RuntimeException('The JUnit report carries no test durations, so the band cannot be verified.');
    }

    arsort($totals);

    return $totals;
}

/**
 * Judge the costliest class against its share ceiling and the absolute backstop, with
 * architecture classes set apart: they are left out of the summed class time and the
 * share, and judged against the backstop alone.
 *
 * @param  array<string, float>  $totals  Total seconds per class, highest first
 * @param  float  $shareCeiling  The share ceiling, in percent of summed class time
 * @param  float  $backstop  The absolute per-class backstop in seconds
 * @param  float  $shareFloor  The summed class time in seconds below which the share check is skipped
 * @param  list<string>  $archClasses  Extra class names to treat as architecture tests
 * @return array{ok: bool, class: string, seconds: float, summed: float, share: float, shareCeiling: float, shareOk: bool, shareSkipped: bool, shareFloor: float, backstop: float, backstopOk: bool, arch: array<string, float>, archSummed: float, archClass: string, archSeconds: float, archBackstopOk: bool}
 */
function evaluateSlowestClass(array $totals, float $shareCeiling, float $backstop, float $shareFloor = DEFAULT_SHARE_FLOOR_SECONDS, array $archClasses = []): array
{
    $arch = array_filter($totals, static fn (string $class): bool => isArchitectureClass($class, $archClasses), ARRAY_FILTER_USE_KEY);
    $ordinary = array_diff_key($totals, $arch);

    $class = (string) array_key_first($ordinary);
    $seconds = $ordinary === [] ? 0.0 : $ordinary[$class];
    $summed = array_sum($ordinary);
    $share = $summed > 0.0 ? 100.0 * $seconds / $summed : 0.0;

    $archClass = (string) array_key_first($arch);
    $archSeconds = $arch === [] ? 0.0 : $arch[$archClass];

    // A suite under the floor has no parallel run worth balancing, so its share is not judged.
    // With no ordinary class there is no share to judge at all.
    $shareSkipped = $ordinary === [] || $summed < $shareFloor;

    // Compared without dividing: `100 * x / x` can round above 100 (x = 0.007), which would
    // fail a one-class suite at --share-ceiling=100. Multiplied out, a class that is the
    // whole suite compares identical products.
    $shareOk = $shareSkipped || 100.0 * $seconds <= $shareCeiling * $summed;
    $backstopOk = $seconds <= $backstop;
    $archBackstopOk = $archSeconds <= $backstop;

    return [
        'ok' => $shareOk && $backstopOk && $archBackstopOk,
        'class' => $class,
        'seconds' => $seconds,
        'summed' => $summed,
        'share' => $share,
        'shareCeiling' => $shareCeiling,
        'shareOk' => $shareOk,
        'shareSkipped' => $shareSkipped,
        'shareFloor' => $shareFloor,
        'backstop' => $backstop,
        'backstopOk' => $backstopOk,
        'arch' => $arch,
        'archSummed' => array_sum($arch),
        'archClass' => $archClass,
        'archSeconds' => $archSeconds,
        'archBackstopOk' => $archBackstopOk,
    ];
}

$options = getopt('', ['report:', 'band::', 'share-ceiling::', 'ceiling::', 'share-floor::', 'arch-class::']);
$report = $options['report'] ?? null;
$band = is_string($options['band'] ?? null) ? $options['band'] : 'suite';

// getopt returns a string for one `--arch-class` and a list for several.
$archClasses = array_values(array_filter(
    (array) ($options['arch-class'] ?? []),
    static fn ($name): bool => is_string($name) && $name !== '',
));

if (! is_string($report)) {
    fwrite(STDERR, "Usage: php check-slowest-class.php --report=<junit.xml> [--band=<name>] [--share-ceiling=<percent>] [--ceiling=<seconds>] [--share-floor=<seconds>] [--arch-class=<class>]...\n");
    exit(1);
}

// An override that does not parse must fail rather than fall back to the default,
// since judging the band against a ceiling nobody asked for is a verdict on the wrong
// question. Read from argv rather than from getopt, which reports `--share-ceiling 5`
// (a space, not `=`) as a flag with no value and drops an empty `--ceiling=` altogether.
foreach (array_slice($argv, 1) as $argument) {
    if (preg_match('/^--(share-ceiling|ceiling)(?:=(.*))?$/', (string) $argument, $flag) === 1) {
        $value = $flag[2] ?? '';

        if (! is_numeric($value) || (float) $value <= 0.0) {
            fwrite(STDERR, "Slowest class: --{$flag[1]} needs a positive number, written as --{$flag[1]}=<value>.\n");
            exit(1);
        }
    }

    // The floor may be 0, which turns the skip off.
    if (preg_match('/^--share-floor(?:=(.*))?$/', (string) $argument, $flag) === 1) {
        $value = $flag[1] ?? '';

        if (! is_numeric($value) || ! is_finite((float) $value) || (float) $value < 0.0) {
            fwrite(STDERR, "Slowest class: --share-floor needs a number of seconds, 0 or more, written as --share-floor=<value>.\n");
            exit(1);
        }
    }
}

$shareCeiling = is_string($options['share-ceiling'] ?? null)
    ? (float) $options['share-ceiling']
    : DEFAULT_SHARE_CEILING_PERCENT;

$backstop = is_string($options['ceiling'] ?? null)
    ? (float) $options['ceiling']
    : DEFAULT_BACKSTOP_SECONDS;

// Printed as given, so a floor never reads the same as a summed time it is above.
$shareFloorText = is_string($options['share-floor'] ?? null) ? trim($options['share-floor']) : '0';
$shareFloor = (float) $shareFloorText;

if (! is_file($report)) {
    fwrite(STDERR, "Slowest class: no JUnit report at {$report}, so the {$band} band cannot be verified.\n");
    exit(1);
}

// A misconfigured guard must read as a failure, not as a stack trace.
try {
    $totals = slowestClassTotals((string) file_get_contents($report));
} catch (RuntimeException $failure) {
    fwrite(STDERR, "Slowest class: {$failure->getMessage()}\n");
    exit(1);
}

$result = evaluateSlowestClass($totals, $shareCeiling, $backstop, $shareFloor, $archClasses);

// Named whenever an architecture class is present, so its time is never read as part of the total.
$archNote = $result['arch'] === []
    ? ''
    : sprintf(
        ' Architecture band, outside the share and the floor: %d class(es), %.1fs summed, costliest %s at %.1fs (backstop %.1fs, applied).',
        count($result['arch']),
        $result['archSummed'],
        $result['archClass'],
        $result['archSeconds'],
        $result['backstop'],
    );

$skipped = $result['summed'] <= 0.0
    ? sprintf("share check skipped: every class in the %s band is an architecture class, so there is no other class to take a share of.%s\n", $band, $archNote)
    : sprintf(
        "share check skipped: %s band's summed class time %.3fs%s is under the share floor %ss. Its costliest class is %s at %.3fs, %.2f%% of the summed time (share ceiling %.2f%%, not applied; backstop %.1fs, applied).%s\n",
        $band,
        $result['summed'],
        $result['arch'] === [] ? '' : sprintf(", without the architecture band's %.3fs,", $result['archSummed']),
        $shareFloorText,
        $result['class'],
        $result['seconds'],
        $result['share'],
        $result['shareCeiling'],
        $result['backstop'],
        $archNote,
    );

if ($result['ok'] && $result['shareSkipped']) {
    echo 'Slowest class OK, '.$skipped;
    exit(0);
}

if ($result['shareSkipped']) {
    fwrite(STDERR, 'Slowest class: '.$skipped);
}

if ($result['ok']) {
    printf(
        "Slowest class OK: %s band's costliest class is %s at %.1fs, %.2f%% of %.1fs summed class time (share ceiling %.2f%%, backstop %.1fs).%s\n",
        $band,
        $result['class'],
        $result['seconds'],
        $result['share'],
        $result['summed'],
        $result['shareCeiling'],
        $result['backstop'],
        $archNote,
    );
    exit(0);
}

if (! $result['shareOk']) {
    fwrite(STDERR, sprintf(
        "Slowest class EXCEEDED: %s band's %s is %.2f%% of %.1fs summed class time%s, share ceiling %.2f%% (over by %.2f points).\n",
        $band,
        $result['class'],
        $result['share'],
        $result['summed'],
        $result['arch'] === [] ? '' : sprintf(' (without the architecture band\'s %.1fs)', $result['archSummed']),
        $result['shareCeiling'],
        $result['share'] - $result['shareCeiling'],
    ));
}

if (! $result['archBackstopOk']) {
    fwrite(STDERR, sprintf(
        "Slowest class EXCEEDED: %s band's architecture class %s cost %.1fs, backstop %.1fs (over by %.1fs).\n",
        $band,
        $result['archClass'],
        $result['archSeconds'],
        $result['backstop'],
        $result['archSeconds'] - $result['backstop'],
    ));
}

if (! $result['backstopOk']) {
    fwrite(STDERR, sprintf(
        "Slowest class EXCEEDED: %s band's %s cost %.1fs, backstop %.1fs (over by %.1fs).\n",
        $band,
        $result['class'],
        $result['seconds'],
        $result['backstop'],
        $result['seconds'] - $result['backstop'],
    ));
}

fwrite(STDERR, "Costliest classes in this band:\n");

foreach (array_slice(array_diff_key($totals, $result['arch']), 0, 5, true) as $class => $seconds) {
    fwrite(STDERR, sprintf("  %8.1fs  %6.2f%%  %s\n", $seconds, 100.0 * $seconds / $result['summed'], $class));
}

foreach (array_slice($result['arch'], 0, 5, true) as $class => $seconds) {
    fwrite(STDERR, sprintf("  %8.1fs  %7s  %s (architecture band)\n", $seconds, 'no share', $class));
}

if ($result['shareOk'] && $result['backstopOk']) {
    // Only an architecture class failed. It is static checks with a per-namespace warm-up,
    // so splitting it moves the warm-up to whichever file names the namespace first.
    fwrite(STDERR, "\nAn architecture class is not test work that runs in parallel, so splitting it does not help: a once-per-process warm-up is paid for each namespace its rules name. Find which rule or namespace grew.\n");
    exit(1);
}

fwrite(
    STDERR,
    "\nparatest distributes by CLASS, so a run cannot finish sooner than its largest "
    .'one: a class this size bounds the whole run while the other workers idle. Split the '
    .'class rather than raising a ceiling. A share is load-invariant, so a share failure '
    .'is a property of the change, not of a busy host. `vendor/bin/pest --update-shards` '
    .'writes a per-class profile to diagnose it, but it runs the suite functionally at '
    ."roughly 4x the CPU, so it is a follow-up diagnostic and never a band time.\n"
);

exit(1);
