<?php

/**
 * Keeps two structural decisions true: shipped code carries no debugging dump or `eval`, and the three
 * Business Profile sync classes, which document that they need no WordPress, stay free of it.
 *
 * These are token scans rather than Pest `arch()` rules. `arch()` reads classes it can reach through
 * Composer's PSR-4 map, and this plugin's code is procedural files and global-namespace classes loaded by
 * `require`, so an `arch()` rule over it matches nothing and passes whatever the code does (#1527).
 */

declare(strict_types=1);

namespace UamswpFindADoc\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use UamswpFindADoc\Tests\Support\SourceCalls;
use UamswpFindADoc\Tests\Support\UnitTestCase;

final class ShippedCodeRulesTest extends UnitTestCase
{
    /** Debugging output and code evaluation, none of which belongs in a plugin that serves a public site. */
    private const FORBIDDEN = ['var_dump', 'print_r', 'dd', 'dump', 'eval'];

    /** The plugin root with forward slashes, so a path compares the same on every platform. */
    private function root(): string
    {
        return str_replace(chr(92), '/', dirname(__DIR__, 2));
    }

    /**
     * The first-party PHP the plugin runs: everything under `includes/` (less `_unused/`) and `templates/`, and
     * the two root files. `tgm/` is a vendored library and `assets/` holds generated data, so neither is read.
     *
     * @return list<string> Absolute paths.
     */
    private function shippedFiles(): array
    {
        $root = $this->root();
        $files = [$root.'/uamswp-find-a-doc.php', $root.'/required-plugins.php'];

        foreach (['includes', 'templates'] as $directory) {
            $walk = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$directory, RecursiveDirectoryIterator::SKIP_DOTS));

            foreach ($walk as $file) {
                $path = str_replace(chr(92), '/', $file->getPathname());

                if ($file->getExtension() === 'php' && ! str_contains($path, '/_unused/')) {
                    $files[] = $path;
                }
            }
        }

        sort($files);

        return $files;
    }

    public function test_the_call_finder_sees_each_form_of_a_forbidden_call_and_ignores_look_alikes(): void
    {
        $code = <<<'PHP'
        <?php
        var_dump(1);
        print_r (2);
        \dd(3);
        namespace\dump(4);
        eval('1;');
        $object->dump(5);
        $object?->var_dump(6);
        Debug::print_r(7);
        function dd() {}
        $thing = new dump();
        // var_dump(8);
        $text = 'print_r(9)';
        PHP;

        $calls = SourceCalls::in($code, self::FORBIDDEN);

        $this->assertSame(
            [['line' => 2, 'name' => 'var_dump'], ['line' => 3, 'name' => 'print_r'], ['line' => 4, 'name' => 'dd'], ['line' => 5, 'name' => 'dump'], ['line' => 6, 'name' => 'eval']],
            $calls
        );
    }

    public function test_the_sweep_reads_the_shipped_tree_it_means_to_guard(): void
    {
        $files = $this->shippedFiles();

        // A sweep over nothing reports clean, so the denominator is part of the result.
        $this->assertGreaterThan(70, count($files));
        $this->assertContains($this->root().'/includes/class.fad-helper-functions.php', $files);
        $this->assertContains($this->root().'/uamswp-find-a-doc.php', $files);
        $this->assertNotEmpty(array_filter($files, static fn (string $path): bool => str_contains($path, '/templates/')));
        $this->assertSame([], array_filter($files, static fn (string $path): bool => str_contains($path, '/_unused/') || str_contains($path, '/tests/')));
    }

    public function test_shipped_code_calls_no_debugging_dump_or_eval(): void
    {
        $found = [];

        foreach ($this->shippedFiles() as $path) {
            foreach (SourceCalls::in((string) file_get_contents($path), self::FORBIDDEN) as $call) {
                $found[] = substr($path, strlen($this->root()) + 1).':'.$call['line'].' '.$call['name'];
            }
        }

        $this->assertSame([], $found, 'Shipped code calls a debugging dump or eval.');
    }

    public function test_the_wordpress_call_finder_sees_wordpress_calls_in_code_that_makes_them(): void
    {
        $functions = SourceCalls::wordPressFunctions();

        // The names come from a file read at run time, so an empty or truncated list must fail here, not pass below.
        $this->assertGreaterThan(4000, count($functions));
        $this->assertContains('add_action', $functions);
        $this->assertContains('wp_remote_request', $functions);
        $this->assertNotContains('array_map', $functions);

        $planted = SourceCalls::in("<?php\n\$a = \\wp_remote_request(1);\nadd_action('a', 'b');\n\$o->get_option();\n// sanitize_text_field(1);\n", $functions);
        $this->assertSame([['line' => 2, 'name' => 'wp_remote_request'], ['line' => 3, 'name' => 'add_action']], $planted);

        // A real file that is full of WordPress calls: the finder must report some.
        $helpers = SourceCalls::in((string) file_get_contents($this->root().'/includes/class.fad-provider-text-helpers.php'), $functions);
        $this->assertContains('esc_html', array_column($helpers, 'name'));
        $this->assertGreaterThan(10, count($helpers));
    }

    /**
     * The classes whose own header says they need no WordPress.
     *
     * @return array<string, array{string, string}> The path under the plugin root, and the declaration the file must hold.
     */
    public static function wordPressFreeFiles(): array
    {
        return [
            'logic' => ['includes/class.fad-gbp-logic.php', 'class UAMSWP_FAD_GBP_Logic'],
            'client' => ['includes/class.fad-gbp-client.php', 'class UAMSWP_FAD_GBP_Client'],
            'sync' => ['includes/class.fad-gbp-sync.php', 'class UAMSWP_FAD_GBP_Sync'],
        ];
    }

    #[DataProvider('wordPressFreeFiles')]
    public function test_a_business_profile_sync_class_calls_no_wordpress_function(string $path, string $declaration): void
    {
        $source = (string) file_get_contents($this->root().'/'.$path);

        // A file that is read as empty would pass, so the file must hold the class this case is named for.
        $this->assertStringContainsString($declaration, $source);

        $calls = SourceCalls::in($source, SourceCalls::wordPressFunctions());

        $this->assertSame([], $calls, $path.' calls a WordPress function.');
    }
}
