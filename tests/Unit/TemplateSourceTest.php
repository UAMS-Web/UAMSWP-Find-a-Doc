<?php

/**
 * The test helper that reads a template with its parts put back.
 */

declare(strict_types=1);

use UamswpFindADoc\Tests\Support\TemplateSource;

test('the provider template reads as one source with each part in place', function (): void {
    $source = TemplateSource::read(UAMS_FAD_PATH.'templates/single-physicians.php');

    // A line from the first part, one from a middle part and one from the last part.
    expect($source)->toContain('// Set the "Dr." prefix')
        ->and($source)->toContain('// Check if Research section should be displayed')
        ->and($source)->toContain('"@type": "Physician"');
});

test('a part of the template folder is put back, and the partials of other folders stay as includes', function (): void {
    $source = TemplateSource::read(UAMS_FAD_PATH.'templates/single-physicians.php');

    expect($source)->not->toContain('templates/single-physicians/')
        ->and($source)->toContain("include UAMS_FAD_PATH.'/templates/blocks/appointment-provider.php'")
        ->and(substr_count($source, 'declare(strict_types=1);'))->toBe(1);
});

test('the location template, which declares no strict types, reads as one source with each part in place', function (): void {
    $source = TemplateSource::read(UAMS_FAD_PATH.'templates/single-locations.php');

    // A line from the first part, one from a middle part and one from the last part.
    expect($source)->toContain('// Check if the word "the" should be prepended to the location name')
        ->and($source)->toContain('// Begin Parking and Directions Section')
        ->and($source)->toContain('} // End if for enhanced schema')
        ->and($source)->not->toContain('templates/single-locations/')
        ->and($source)->not->toContain('Set by the template that includes this part')
        ->and($source)->not->toContain('declare(strict_types=1);');
});

test('a part that opens with a closing tag before an opening tag and a comment reads as the opening tag alone', function (): void {
    $source = TemplateSource::read(UAMS_FAD_PATH.'templates/single-locations.php');

    expect($source)->toContain("\t</section>\n\n\t<?php // Begin Jump Links Section\n")
        ->and($source)->not->toContain("?>\t<?php // Begin Jump Links Section");
});

test('a template with no folder of parts is read as written', function (): void {
    $file = UAMS_FAD_PATH.'templates/single-treatment.php';

    expect(TemplateSource::read($file))->toBe(file_get_contents($file));
});

test('a template that cannot be read is reported', function (): void {
    expect(fn (): string => TemplateSource::read(UAMS_FAD_PATH.'templates/no-such-template.php'))
        ->toThrow(RuntimeException::class);
});
