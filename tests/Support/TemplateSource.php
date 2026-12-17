<?php

/**
 * Reads a template's source with the parts it includes from its own folder put back in place.
 */

declare(strict_types=1);

namespace UamswpFindADoc\Tests\Support;

use RuntimeException;

/**
 * A template split into parts keeps one `include` line per part, at the position its code held. The tests that
 * read a template's source to check a condition, a call or a hook registration read the whole template, so
 * this puts each part's code back where its `include` line sits.
 *
 * Only a part in a folder named for the template is put back: `templates/single-physicians.php` takes in
 * `templates/single-physicians/*.php`, and its includes of `templates/blocks/*.php` stay as written.
 */
final class TemplateSource
{
    /**
     * The template's source, with each part of its own folder spliced in.
     *
     * @param  string  $file  Path to the template, absolute.
     */
    public static function read(string $file): string
    {
        if (! is_file($file)) {
            throw new RuntimeException('The template could not be read: '.$file);
        }

        $source = (string) file_get_contents($file);

        $folder = preg_quote(basename($file, '.php'), '/');
        $directory = dirname($file).'/'.basename($file, '.php').'/';

        $spliced = preg_replace_callback(
            '/^[ \t]*include UAMS_FAD_PATH\.\'\/templates\/'.$folder.'\/([\w-]+)\.php\';[^\n]*$/m',
            static fn (array $match): string => self::part($directory.$match[1].'.php'),
            $source,
        );

        if ($spliced === null) {
            throw new RuntimeException('The parts of the template could not be spliced in: '.$file);
        }

        return $spliced;
    }

    /**
     * One part's code: no opening tag and strict-types line (a part of a template without strict types has none),
     * no docblock of variables, and no final newline.
     */
    private static function part(string $path): string
    {
        if (! is_file($path)) {
            throw new RuntimeException('The template part could not be read: '.$path);
        }

        $code = (string) preg_replace('/\A<\?php\n\n(?:declare\(strict_types=1\);\n\n)?/', '', (string) file_get_contents($path));
        $code = (string) preg_replace('/\A\/\*\*\n \* Set by the template.*? \*\/\n+/s', '', $code, 1);

        // The part after one that ends in markup opens with a closing tag and the indent of the opening tag that followed
        // it, which a comment may follow on the same line.
        $code = (string) preg_replace('/\A\?>([ \t]*<\?php[ \n])/', "\n$1", $code);

        return rtrim($code, "\n");
    }
}
