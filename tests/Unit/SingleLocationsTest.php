<?php

/**
 * The location profile template (templates/single-locations.php): the values it prepares before the markup, such
 * as the description, the parent location, the images, the alert, the closing notice and the prescription text.
 */

declare(strict_types=1);

require_once __DIR__.'/../Support/single-location.php';

test('the meta description is the short description of the location', function (): void {
    $vars = single_location(['location_short_desc' => 'Short.', 'location_about' => '<p>About.</p>']);

    expect($vars['excerpt'])->toBe('Short.');
});

test('the meta description falls back to the start of the about text without its markup', function (): void {
    $vars = single_location(['location_about' => '<p>'.str_repeat('x', 200).'</p>']);

    expect($vars['excerpt'])->toBe(str_repeat('x', 152).'...');
});

test('a location with no description has none', function (): void {
    expect(single_location()['excerpt'])->toBeNull();
});

test('the title for attributes swaps quotes and entities', function (): void {
    $vars = single_location([], ['titles' => [0 => 'The "Heart" Clinic&#8217;s <b>']]);

    expect($vars['page_title'])->toBe('The "Heart" Clinic&#8217;s <b>')
        ->and($vars['page_title_attr'])->toBe("The 'Heart' Clinic's <b>");
});

test('a location with no parent is its own source of images', function (): void {
    $vars = single_location();

    // WordPress answers get_the_ID() with the queried post before the loop starts, so the location is its own source.
    expect($vars['post_id'])->toBe($vars['single_location_id'])
        ->and($vars['parent_location'])->toBe('')
        ->and($vars['parent_title_phrase'])->toBe('');
});

test('a child location reads the parent title and address', function (): void {
    $vars = single_location(
        ['location_parent' => true, 'location_parent_id' => 90],
        ['posts' => [90 => (object) ['ID' => 90, 'post_title' => 'Medical Center']], 'fields_by_id' => [90 => ['location_prepend_the' => true]]],
    );

    expect($vars['post_id'])->toBe(90)
        ->and($vars['parent_title'])->toBe('Medical Center')
        ->and($vars['parent_url'])->toBe('https://example.test/p/90/')
        ->and($vars['parent_title_prepend'])->toBe('the ')
        ->and($vars['parent_title_phrase'])->toBe('the Medical Center');
});

test('a parent without the article has a bare title phrase', function (): void {
    $vars = single_location(
        ['location_parent' => true, 'location_parent_id' => 91],
        ['posts' => [91 => (object) ['ID' => 91, 'post_title' => 'Medical Center']], 'fields_by_id' => [91 => []]],
    );

    expect($vars['parent_title_prepend'])->toBe('')
        ->and($vars['parent_title_phrase'])->toBe('Medical Center');
});

test('a parent flag without a parent id leaves the location on its own', function (): void {
    $vars = single_location(['location_parent' => true]);

    expect($vars['parent_location'])->toBe('')
        ->and($vars['post_id'])->toBe($vars['single_location_id']);
});

test('the images are the wayfinding photo followed by the gallery', function (): void {
    $vars = single_location(['location_wayfinding_photo' => 501, 'location_photo_gallery' => [502, 503]]);

    expect($vars['location_images'])->toBe([501, 502, 503])
        ->and($vars['location_images_count'])->toBe(3);
});

test('a location with no photos has no images', function (): void {
    $vars = single_location();

    expect($vars['location_images'])->toBe([])
        ->and($vars['location_images_count'])->toBe(0)
        ->and($vars['schema_image'])->toBe('');
});

test('a child location uses its own wayfinding photo and gallery when it overrides the parent', function (): void {
    $fields = ['location_parent' => true, 'location_parent_id' => 92, 'location_image_override_parent' => true, 'location_image_override_parent_wayfinding' => true, 'location_image_override_parent_gallery' => true, 'location_wayfinding_photo' => 601, 'location_photo_gallery' => [602]];
    $options = ['posts' => [92 => (object) ['ID' => 92, 'post_title' => 'Parent']], 'fields_by_id' => [92 => ['location_wayfinding_photo' => 701, 'location_photo_gallery' => [702]]]];

    expect(single_location($fields, $options)['location_images'])->toBe([601, 602]);
});

test('a child location uses the parent photos unless it overrides each kind', function (): void {
    $options = ['posts' => [93 => (object) ['ID' => 93, 'post_title' => 'Parent']], 'fields_by_id' => [93 => ['location_wayfinding_photo' => 701, 'location_photo_gallery' => [702]]]];
    $fields = ['location_parent' => true, 'location_parent_id' => 93, 'location_wayfinding_photo' => 601, 'location_photo_gallery' => [602]];

    expect(single_location($fields, $options)['location_images'])->toBe([701, 702])
        ->and(single_location($fields + ['location_image_override_parent' => true], $options)['location_images'])->toBe([701, 702])
        ->and(single_location($fields + ['location_image_override_parent' => true, 'location_image_override_parent_wayfinding' => true], $options)['location_images'])->toBe([601, 702])
        ->and(single_location($fields + ['location_image_override_parent' => true, 'location_image_override_parent_gallery' => true], $options)['location_images'])->toBe([701, 602]);
});

test('the schema image is the featured image, or else the first location image', function (): void {
    expect(single_location(['location_wayfinding_photo' => 501], ['thumbnail' => 900])['schema_image'])->toBe(900)
        ->and(single_location(['location_wayfinding_photo' => 501])['schema_image'])->toBe(501);
});

test('the location photo is sized for the schema image', function (): void {
    expect(single_location(['location_wayfinding_photo' => 501])['locationphoto'])->toBe('https://example.test/photo-501-640x480.jpg');
});

test('a location without an image has no photo address', function (): void {
    expect(single_location()['locationphoto'])->toBe(false)
        ->and(single_location(['location_wayfinding_photo' => 0])['locationphoto'])->toBe(false);
});

test('the telemedicine values come from the hours group', function (): void {
    $row = ['day' => 'Mon', 'closed' => false, 'open' => '08:00:00', 'close' => '17:00:00', 'comment' => ''];
    $group = [
        'location_telemed_query' => true,
        'location_telemed_patients' => 'both',
        'location_telemed_24_7' => false,
        'location_telemed_hours' => [$row],
        'location_telemed_modified_hours_query' => true,
        'location_telemed_modified_hours_reason' => 'Holiday',
        'location_telemed_modified_hours_start_date' => 'May 1, 2026',
        'location_telemed_modified_hours_end' => true,
        'location_telemed_modified_hours_end_date' => 'May 9, 2026',
        'location_telemed_modified_hours_24_7' => true,
    ];
    $vars = single_location(['location_hours_group' => $group]);

    expect($vars['telemed_query'])->toBeTrue()
        ->and($vars['telemed_patients'])->toBe('both')
        ->and($vars['telemed_hours247'])->toBeFalse()
        ->and($vars['telemed_hours'])->toBe([$row])
        ->and($vars['telemed_modified'])->toBeTrue()
        ->and($vars['telemed_modified_reason'])->toBe('Holiday')
        ->and($vars['telemed_modified_start'])->toBe('May 1, 2026')
        ->and($vars['telemed_modified_end'])->toBeTrue()
        ->and($vars['telemed_modified_end_date'])->toBe('May 9, 2026')
        ->and($vars['telemed_modified_hours247'])->toBeTrue()
        ->and($vars['single_location_warnings'])->toBe([]);
});

test('a location with no hours group raises no warnings and reads each hours value as empty', function (): void {
    $vars = single_location();

    expect($vars['single_location_warnings'])->toBe([])
        ->and($vars['telemed_query'])->toBeNull()
        ->and($vars['location_hours_group']['location_hours'])->toBeNull();
});

test('an hours group that lacks a field raises no warnings', function (): void {
    $vars = single_location(['location_hours_group' => ['location_hours_variable' => true, 'location_hours_variable_info' => 'By appointment.']]);

    expect($vars['single_location_warnings'])->toBe([])
        ->and($vars['single_location_output'])->toContain('By appointment.');
});

test('the phone block reads the fields of the location being shown, not the parent', function (): void {
    $vars = single_location(
        ['location_phone' => '501-own', 'location_parent' => true, 'location_parent_id' => 90],
        ['posts' => [90 => (object) ['ID' => 90, 'post_title' => 'Medical Center']], 'fields_by_id' => [90 => ['location_phone' => '501-parent']]],
    );

    expect($vars['phone_output_id'])->toBe($vars['single_location_id'])
        ->and($vars['single_location_output'])->toContain('dash:501-own')
        ->and($vars['single_location_output'])->not->toContain('dash:501-parent');
});

test('the system telemedicine text and the after hours text come from the options page', function (): void {
    $vars = single_location([], ['option' => ['location_telemed_descr_system' => '<p>Telemedicine.</p>', 'location_afterhours_descr_system' => '<p>After hours.</p>']]);

    expect($vars['telemed_info'])->toBe('<p>Telemedicine.</p>')
        ->and($vars['afterhours_system'])->toBe('<p>After hours.</p>');
});

test('the after hours text has a default for emergencies', function (): void {
    expect(single_location()['afterhours_system'])->toStartWith('<p>If you are in need of urgent or emergency care, call 911');
});

test('the alert is the system alert when the location does not modify it', function (): void {
    $vars = single_location(['location_alert_heading' => 'Local', 'location_alert_body' => 'Local text', 'location_alert_color' => 'red'], ['option' => ['location_alert_heading_system' => 'System', 'location_alert_body_system' => 'System text.', 'location_alert_color_system' => 'blue']]);

    expect($vars['location_alert_title'])->toBe('System')
        ->and($vars['location_alert_text'])->toBe('System text.')
        ->and($vars['location_alert_color'])->toBe('blue');
});

test('an override replaces the title, color and text of the alert', function (): void {
    $fields = ['location_alert_modification' => 'override', 'location_alert_heading' => 'Local', 'location_alert_body' => 'Local text', 'location_alert_color' => 'red'];
    $vars = single_location($fields, ['option' => ['location_alert_heading_system' => 'System', 'location_alert_body_system' => 'System text.', 'location_alert_color_system' => 'blue']]);

    expect($vars['location_alert_title'])->toBe('Local')
        ->and($vars['location_alert_text'])->toBe('Local text')
        ->and($vars['location_alert_color'])->toBe('red');
});

test('an override that inherits the color or leaves values empty keeps the system ones', function (): void {
    $fields = ['location_alert_modification' => 'override', 'location_alert_heading' => '', 'location_alert_body' => '', 'location_alert_color' => 'inherit'];
    $vars = single_location($fields, ['option' => ['location_alert_heading_system' => 'System', 'location_alert_body_system' => 'System text.', 'location_alert_color_system' => 'blue']]);

    expect($vars['location_alert_title'])->toBe('System')
        ->and($vars['location_alert_text'])->toBe('System text.')
        ->and($vars['location_alert_color'])->toBe('blue');
});

test('the local alert text goes before or after the system text', function (): void {
    $option = ['option' => ['location_alert_body_system' => 'System.']];

    expect(single_location(['location_alert_modification' => 'prepend', 'location_alert_body' => 'Local.'], $option)['location_alert_text'])->toBe('Local.System.')
        ->and(single_location(['location_alert_modification' => 'append', 'location_alert_body' => 'Local.'], $option)['location_alert_text'])->toBe('System.Local.')
        ->and(single_location(['location_alert_modification' => 'append', 'location_alert_body' => ''], $option)['location_alert_text'])->toBe('System.')
        ->and(single_location(['location_alert_modification' => 'prepend', 'location_alert_body' => ''], $option)['location_alert_text'])->toBe('System.');
});

test('suppressing the alert clears its title and text', function (): void {
    $vars = single_location(['location_alert_modification' => 'suppress'], ['option' => ['location_alert_heading_system' => 'System', 'location_alert_body_system' => 'System text.']]);

    expect($vars['location_alert_suppress'])->toBeTrue()
        ->and($vars['location_alert_title'])->toBe('')
        ->and($vars['location_alert_text'])->toBe('');
});

test('a location that is not closing has no closing values', function (): void {
    $vars = single_location();

    expect($vars['location_closing_display'])->toBeFalse()
        ->and($vars['location_closing_date_past'])->toBeFalse()
        ->and($vars['location_reopen_date_past'])->toBeFalse()
        ->and($vars['location_closing_telemed'])->toBe('');
});

test('a permanent closing is displayed', function (): void {
    $vars = single_location(['location_closing' => true, 'location_closing_length' => 'permanent', 'location_closing_date' => 'January 1, 2020', 'location_closing_info' => 'Closed.']);

    expect($vars['location_closing_display'])->toBeTrue()
        ->and($vars['location_closing_date_past'])->toBeTrue()
        ->and($vars['location_closing_info'])->toBe('Closed.')
        ->and($vars['location_closing_telemed'])->toBe('');
});

test('a closing that starts in the future is not yet past', function (): void {
    $vars = single_location(['location_closing' => true, 'location_closing_length' => 'permanent', 'location_closing_date' => 'January 1, 2099']);

    expect($vars['location_closing_date_past'])->toBeFalse();
});

test('a temporary closing is displayed until the reopening date passes', function (): void {
    $fields = ['location_closing' => true, 'location_closing_length' => 'temporary', 'location_closing_date' => 'January 1, 2020', 'location_reopen_known' => true, 'location_closing_telemed' => 'yes'];

    $future = single_location($fields + ['location_reopen_date' => 'January 1, 2099']);
    $past = single_location($fields + ['location_reopen_date' => 'January 2, 2020']);

    expect($future['location_closing_display'])->toBeTrue()
        ->and($future['location_reopen_date_past'])->toBeFalse()
        ->and($future['location_closing_telemed'])->toBe('yes')
        ->and($past['location_closing_display'])->toBeFalse()
        ->and($past['location_reopen_date_past'])->toBeTrue();
});

test('a closing of another length is not displayed', function (): void {
    $vars = single_location(['location_closing' => true, 'location_closing_length' => 'other', 'location_closing_date' => 'January 1, 2020']);

    expect($vars['location_closing_display'])->toBeFalse();
});

test('the prescription text depends on the type chosen', function (string $type, string $expected): void {
    $vars = single_location(
        ['location_prescription_query' => true, 'location_prescription_type' => $type, 'location_prescription' => 'Custom text.'],
        ['option' => ['location_prescription_clinic_system' => 'Call the clinic.', 'location_prescription_pharm_system' => 'Call the pharmacy.']],
    );

    expect($vars['prescription'])->toBe($expected)
        ->and($vars['prescription_query'])->toBeTrue();
})->with([
    'the clinic' => ['clinic', 'Call the clinic.'],
    'the pharmacy' => ['pharm', 'Call the pharmacy.'],
    'custom text' => ['custom', 'Custom text.'],
]);

test('the prescription section is off when it has no text', function (): void {
    $vars = single_location(['location_prescription_query' => true, 'location_prescription_type' => 'clinic']);

    expect($vars['prescription'])->toBeNull()
        ->and($vars['prescription_query'])->toBeFalse();
});

test('no prescription query leaves the prescription empty', function (): void {
    $vars = single_location(['location_prescription_type' => 'clinic'], ['option' => ['location_prescription_clinic_system' => 'Call the clinic.']]);

    expect($vars['prescription'])->toBe('');
});

test('the medical ontology is hidden by a region rule', function (): void {
    $fields = ['location_region' => 'north', 'location_service_line' => [7]];
    $rules = [['remove_regions' => ['north'], 'remove_service_lines' => null]];

    expect(single_location($fields, ['rows' => ['remove_ontology_criteria' => $rules]])['hide_medical_ontology'])->toBeTrue()
        ->and(single_location(['location_region' => 'south', 'location_service_line' => [7]], ['rows' => ['remove_ontology_criteria' => $rules]])['hide_medical_ontology'])->toBeFalse();
});

test('the medical ontology is hidden by a service line rule', function (): void {
    $rules = [['remove_regions' => null, 'remove_service_lines' => [7]]];

    expect(single_location(['location_service_line' => [3, 7]], ['rows' => ['remove_ontology_criteria' => $rules]])['hide_medical_ontology'])->toBeTrue()
        ->and(single_location(['location_service_line' => [3]], ['rows' => ['remove_ontology_criteria' => $rules]])['hide_medical_ontology'])->toBeFalse();
});

test('a rule with a region and a service line needs both', function (): void {
    $options = ['rows' => ['remove_ontology_criteria' => [['remove_regions' => ['north'], 'remove_service_lines' => [7]]]]];

    expect(single_location(['location_region' => 'north', 'location_service_line' => [7]], $options)['hide_medical_ontology'])->toBeTrue()
        ->and(single_location(['location_region' => 'north', 'location_service_line' => [3]], $options)['hide_medical_ontology'])->toBeFalse()
        ->and(single_location(['location_region' => 'south', 'location_service_line' => [7]], $options)['hide_medical_ontology'])->toBeFalse();
});

test('a location with no service lines never hides the ontology', function (): void {
    $options = ['rows' => ['remove_ontology_criteria' => [['remove_regions' => ['north'], 'remove_service_lines' => null]]]];

    expect(single_location(['location_region' => 'north'], $options)['hide_medical_ontology'])->toBeFalse();
});

test('the clinical resources query asks for the resources of the location', function (): void {
    single_location(['location_clinical_resources' => [4, 5]]);

    expect(WP_Query::$queries[0])->toBe(['post_type' => 'clinical-resource', 'order' => 'DESC', 'orderby' => 'post_date', 'posts_per_page' => 4, 'post_status' => 'publish', 'post__in' => [4, 5]]);
});

test('the template overrides the theme titles', function (): void {
    single_location();

    expect(uamswp_test_render_hooks()['add_filter'])->toBe([
        ['seopress_titles_desc', 'sp_titles_desc'],
        ['seopress_titles_title', 'uamswp_fad_title_single_locations', 15, 1],
    ]);
});

test('the alert section shows when the alert has a title or text and the location is not closing', function (): void {
    expect(single_location([], ['option' => ['location_alert_heading_system' => 'Heads up']])['show_location_alert_section'])->toBeTrue()
        ->and(single_location([], ['option' => ['location_alert_body_system' => 'Text']])['show_location_alert_section'])->toBeTrue()
        ->and(single_location()['show_location_alert_section'])->toBeFalse();
});

test('the alert section follows the closing dates of the location', function (): void {
    $option = ['option' => ['location_alert_heading_system' => 'Heads up']];
    $closing = ['location_closing' => true, 'location_closing_length' => 'temporary', 'location_reopen_known' => true];

    $future = single_location($closing + ['location_closing_date' => 'January 1, 2099', 'location_reopen_date' => 'January 2, 2099'], $option);
    $closed = single_location($closing + ['location_closing_date' => 'January 1, 2020', 'location_reopen_date' => 'January 2, 2099'], $option);
    $reopened = single_location($closing + ['location_closing_date' => 'January 1, 2020', 'location_reopen_date' => 'January 2, 2020'], $option);

    expect($future['show_location_alert_section'])->toBeTrue()
        ->and($closed['show_location_alert_section'])->toBeFalse()
        ->and($reopened['show_location_alert_section'])->toBeTrue();
});

test('the closing section needs a closing notice with information', function (): void {
    $fields = ['location_closing' => true, 'location_closing_length' => 'permanent', 'location_closing_date' => 'January 1, 2020'];

    expect(single_location($fields + ['location_closing_info' => 'Moving.'])['show_closing_section'])->toBeTrue()
        ->and(single_location($fields)['show_closing_section'])->toBeFalse()
        ->and(single_location(['location_closing_info' => 'Moving.'])['show_closing_section'])->toBeFalse();
});

test('the about section is titled for the location when it has a description', function (): void {
    $vars = single_location(['location_about' => '<p>About.</p>', 'location_prepend_the' => true], ['titles' => [0 => 'Heart Clinic']]);

    expect($vars['show_about_section'])->toBeTrue()
        ->and($vars['page_title_phrase'])->toBe('the Heart Clinic')
        ->and($vars['about_section_title'])->toBe('About the Heart Clinic')
        ->and($vars['about_section_title_short'])->toBe('About')
        ->and($vars['about_section_submenu'])->toBeFalse()
        ->and($vars['about_section_label'])->toBe('Jump to the section of this page with the location description');
});

test('a video also gives the about section the location title', function (): void {
    $vars = single_location(['location_affiliation' => 'UAMS', 'location_youtube_link' => 'https://youtu.be/abc']);

    expect($vars['about_section_title'])->toBe('About Clinic')
        ->and($vars['about_section_submenu'])->toBeTrue();
});

test('the about section has a submenu when the description comes with an affiliation or prescription text', function (): void {
    expect(single_location(['location_about' => 'x', 'location_affiliation' => 'UAMS'])['about_section_submenu'])->toBeTrue()
        ->and(single_location(['location_about' => 'x', 'location_prescription_query' => true, 'location_prescription_type' => 'custom', 'location_prescription' => 'Rx'])['about_section_submenu'])->toBeTrue();
});

test('an affiliation alone gives the about section its own title and jump label', function (): void {
    $vars = single_location(['location_affiliation' => 'UAMS']);

    expect($vars['show_about_section'])->toBeTrue()
        ->and($vars['about_section_title'])->toBe('Affiliation')
        ->and($vars['about_section_title_short'])->toBe('Affiliation')
        ->and($vars['about_section_label'])->toBe('Jump to the section of this page about Affiliation');
});

test('prescription text alone gives the about section its own title and jump label', function (): void {
    $vars = single_location(['location_prescription_query' => true, 'location_prescription_type' => 'custom', 'location_prescription' => 'Rx']);

    expect($vars['about_section_title'])->toBe('Prescription Information')
        ->and($vars['about_section_title_short'])->toBe('Prescription Information')
        ->and($vars['about_section_label'])->toBe('Jump to the section of this page about Prescription Information');
});

test('a location with no description, affiliation or prescription has no about section', function (): void {
    $vars = single_location();

    expect($vars['show_about_section'])->toBeFalse()
        ->and($vars['about_section_title'])->toBe('');
});

test('the parking section shows for parking text, directions or a parking map', function (string $field, mixed $value): void {
    expect(single_location([$field => $value])['show_parking_section'])->toBeTrue();
})->with([
    'parking text' => ['location_parking', 'x'],
    'directions' => ['location_direction', 'x'],
    'a parking map' => ['location_parking_map', ['lat' => 1.5, 'lng' => 2.5]],
]);

test('a location with nothing about parking has no parking section', function (): void {
    expect(single_location()['show_parking_section'])->toBeFalse();
});

test('the appointment section shows for appointment text, what to bring or what to expect', function (string $field): void {
    expect(single_location([$field => 'x'])['show_appointment_section'])->toBeTrue();
})->with(['location_appointment', 'location_appointment_bring', 'location_appointment_expect']);

test('a location with no appointment information has no appointment section', function (): void {
    expect(single_location()['show_appointment_section'])->toBeFalse();
});

test('the scheduling section needs MyChart scheduling on for the system and the location', function (): void {
    $on = ['option' => ['mychart_scheduling_query_system' => true]];

    expect(single_location(['location_scheduling_query' => true], $on)['show_mychart_scheduling_section'])->toBeTrue()
        ->and(single_location(['location_scheduling_query' => true])['show_mychart_scheduling_section'])->toBeFalse()
        ->and(single_location([], $on)['show_mychart_scheduling_section'])->toBeFalse();
});

test('the scheduling section has a default title, intro and link source', function (): void {
    $vars = single_location();

    expect($vars['location_scheduling_title'])->toBe('Schedule an Appointment Online')
        ->and($vars['location_scheduling_intro'])->toBe('Use your UAMS Health MyChart account to schedule an appointment at this clinic. If you are not a MyChart user, you can continue as a guest.')
        ->and($vars['mychart_scheduling_linksource'])->toBe('uamshealth.com');
});

test('the scheduling section takes the general title and intro and the system link source', function (): void {
    $vars = single_location(
        ['location_scheduling_title_general' => 'Book online', 'location_scheduling_intro_general' => 'Pick a time.'],
        ['option' => ['mychart_scheduling_linksource' => 'example.test', 'mychart_scheduling_domain' => 'chart.test', 'mychart_scheduling_instance' => 'prod']],
    );

    expect($vars['location_scheduling_title'])->toBe('Book online')
        ->and($vars['location_scheduling_intro'])->toBe('Pick a time.')
        ->and($vars['mychart_scheduling_linksource'])->toBe('example.test')
        ->and($vars['mychart_scheduling_domain'])->toBe('chart.test')
        ->and($vars['mychart_scheduling_instance'])->toBe('prod');
});

test('one scheduling widget takes over the title and intro of the section', function (): void {
    $fields = ['location_scheduling_query' => true, 'location_scheduling_title_general' => 'Book online', 'location_scheduling_intro_general' => 'Pick a time.'];
    $one = single_location($fields + ['location_scheduling_options' => [['location_scheduling_title' => 'Visit', 'location_scheduling_intro' => 'Choose a visit.']]]);
    $blank = single_location($fields + ['location_scheduling_options' => [['location_scheduling_title' => '', 'location_scheduling_intro' => '']]]);
    $two = single_location($fields + ['location_scheduling_options' => [['location_scheduling_title' => 'A', 'location_scheduling_intro' => 'a'], ['location_scheduling_title' => 'B', 'location_scheduling_intro' => 'b']]]);

    expect($one['location_scheduling_title'])->toBe('Visit')
        ->and($one['location_scheduling_intro'])->toBe('Choose a visit.')
        ->and($blank['location_scheduling_title'])->toBe('Book online')
        ->and($blank['location_scheduling_intro'])->toBe('Pick a time.')
        ->and($two['location_scheduling_title'])->toBe('Book online')
        ->and($two['location_scheduling_intro'])->toBe('Pick a time.');
});

test('the telemedicine section shows when the location offers it', function (): void {
    expect(single_location(['location_hours_group' => ['location_telemed_query' => true]])['show_telemed_section'])->toBeTrue()
        ->and(single_location(['location_hours_group' => ['location_telemed_query' => false]])['show_telemed_section'])->toBeFalse();
});

test('the portal section shows for a portal with a link', function (): void {
    $vars = single_location(['location_portal' => 60], ['terms' => [60 => 'Patient "Portal"&#8217;s']]);

    expect($vars['portal_slug'])->toBe('slug-60')
        ->and($vars['portal_name'])->toBe('Patient "Portal"&#8217;s')
        ->and($vars['portal_name_attr'])->toBe("Patient 'Portal''s")
        ->and($vars['show_portal_section'])->toBeTrue();
});

test('a location without a portal has no portal section', function (): void {
    expect(single_location()['show_portal_section'])->toBeFalse();
});

test('the providers section lists the published providers of the location', function (): void {
    $vars = single_location(['physician_locations' => [7, 8]], ['queries' => [[], [7, 8]]]);

    expect($vars['show_providers_section'])->toBeTrue()
        ->and($vars['provider_ids'])->toBe([7, 8])
        ->and(WP_Query::$queries[1])->toBe(['post_type' => 'provider', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids', 'post__in' => [7, 8]]);
});

test('the providers section is off when no provider is published', function (): void {
    expect(single_location(['physician_locations' => [7]], ['queries' => [[], []]])['show_providers_section'])->toBeFalse()
        ->and(single_location()['show_providers_section'])->toBeFalse();
});

test('the conditions, treatments and areas of expertise sections need posts', function (): void {
    $fields = ['location_conditions_cpt' => [1], 'location_treatments_cpt' => [2], 'location_expertise' => [3]];
    $on = single_location($fields, ['queries' => [[], [1], [2], [3]]]);
    $off = single_location($fields, ['queries' => [[], [], [], []]]);
    $none = single_location([], ['queries' => [[], [1], [2], [3]]]);

    expect($on['show_conditions_section'])->toBeTrue()
        ->and($on['show_treatments_section'])->toBeTrue()
        ->and($on['show_aoe_section'])->toBeTrue()
        ->and($off['show_conditions_section'])->toBeFalse()
        ->and($off['show_treatments_section'])->toBeFalse()
        ->and($off['show_aoe_section'])->toBeFalse()
        ->and($none['show_conditions_section'])->toBeFalse()
        ->and($none['show_treatments_section'])->toBeFalse()
        ->and($none['show_aoe_section'])->toBeFalse();
});

test('the ontology rules hide the conditions, treatments and areas of expertise', function (): void {
    $fields = ['location_conditions_cpt' => [1], 'location_treatments_cpt' => [2], 'location_expertise' => [3], 'location_region' => 'north', 'location_service_line' => [7]];
    $rules = ['remove_ontology_criteria' => [['remove_regions' => ['north'], 'remove_service_lines' => null]]];
    $vars = single_location($fields, ['queries' => [[], [1], [2], [3]], 'rows' => $rules]);

    expect($vars['show_conditions_section'])->toBeFalse()
        ->and($vars['show_treatments_section'])->toBeFalse()
        ->and($vars['show_aoe_section'])->toBeFalse();
});

test('the queries for the ontology sections ask for published posts by title', function (): void {
    single_location(['location_conditions_cpt' => [1], 'location_treatments_cpt' => [2], 'location_expertise' => [3]]);

    expect(WP_Query::$queries[1])->toBe(['post_type' => 'condition', 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC', 'posts_per_page' => -1, 'post__in' => [1]])
        ->and(WP_Query::$queries[2])->toBe(['post_type' => 'treatment', 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC', 'posts_per_page' => -1, 'post__in' => [2]])
        ->and(WP_Query::$queries[3])->toBe(['post_type' => 'expertise', 'order' => 'ASC', 'orderby' => 'title', 'posts_per_page' => -1, 'post_status' => 'publish', 'post__in' => [3]]);
});

test('the child locations section lists the visible child locations', function (): void {
    $vars = single_location([], ['pages' => [1], 'queries' => [[], [], [], [], [11, 12]]]);

    expect($vars['show_child_locations_section'])->toBeTrue()
        ->and(WP_Query::$queries[4])->toBe([
            'post_type' => 'location',
            'post_status' => 'publish',
            'post_parent' => $vars['current_id'],
            'order' => 'ASC',
            'orderby' => 'title',
            'posts_per_page' => -1,
            'meta_query' => [['key' => 'location_hidden', 'value' => '1', 'compare' => '!=']],
        ]);
});

test('the child locations section is off with no child pages or no visible children', function (): void {
    expect(single_location()['show_child_locations_section'])->toBeFalse()
        ->and(single_location([], ['pages' => [1]])['show_child_locations_section'])->toBeFalse();
});

test('the related resources section needs resources that are published', function (): void {
    expect(single_location(['location_clinical_resources' => [4]], ['queries' => [[4]]])['show_related_resource_section'])->toBeTrue()
        ->and(single_location(['location_clinical_resources' => [4]], ['queries' => [[]]])['show_related_resource_section'])->toBeFalse()
        ->and(single_location([], ['queries' => [[4]]])['show_related_resource_section'])->toBeFalse();
});

test('the jump links show once two sections have links', function (): void {
    $one = single_location(['location_parking' => 'x']);
    $two = single_location(['location_parking' => 'x', 'location_appointment' => 'y']);

    expect($one['jump_link_count'])->toBe(1)
        ->and($one['show_jump_links_section'])->toBeFalse()
        ->and($two['jump_link_count'])->toBe(2)
        ->and($two['show_jump_links_section'])->toBeTrue();
});

test('the title for attributes keeps the text it was given apart from the entities', function (): void {
    $title = fn (string $text): string => single_location([], ['titles' => [0 => $text]])['page_title_attr'];

    expect($title('Heart&nbsp;Clinic'))->toBe('Heart Clinic')
        ->and($title("Heart\u{00A0}Clinic"))->toBe('Heart Clinic')
        ->and($title('Heart &amp; Lung'))->toBe('Heart &amp; Lung');
});

test('the description is cut from the first character of the about text', function (): void {
    $vars = single_location(['location_about' => 'A'.str_repeat('x', 300)]);

    expect($vars['excerpt'])->toBe('A'.str_repeat('x', 151).'...');
});

test('a location with no parent has an empty value for each parent variable', function (): void {
    $vars = single_location();

    expect($vars['parent_title'])->toBe('')
        ->and($vars['parent_url'])->toBe('')
        ->and($vars['parent_location_prepend_the'])->toBe('')
        ->and($vars['parent_title_prepend'])->toBe('')
        ->and($vars['parent_title_phrase'])->toBe('');
});

test('a child location takes its own photos only when the override and the kind are both on', function (bool $override, bool $parent, bool $kind, bool $own): void {
    $fields = ['location_image_override_parent' => $override, 'location_image_override_parent_wayfinding' => $kind, 'location_image_override_parent_gallery' => $kind, 'location_wayfinding_photo' => 601, 'location_photo_gallery' => [602]];
    $options = ['fields_by_id' => [94 => ['location_wayfinding_photo' => 701, 'location_photo_gallery' => [702]]]];

    if ($parent) {
        $fields += ['location_parent' => true, 'location_parent_id' => 94];
        $options['posts'] = [94 => (object) ['ID' => 94, 'post_title' => 'Parent']];
    }

    // A location with no parent reads its own photos under its own id, which the stub answers with the fields.
    $expected = $own ? [601, 602] : ($parent ? [701, 702] : [601, 602]);

    expect(single_location($fields, $options)['location_images'])->toBe($expected);
})->with([
    'no override' => [false, true, true, false],
    'no parent' => [true, false, true, true],
    'no kind' => [true, true, false, false],
    'all on' => [true, true, true, true],
]);

test('the featured image comes from the location only when it overrides the parent featured image', function (bool $override, bool $parent, bool $featured, int $expected): void {
    $fields = ['location_image_override_parent' => $override, 'location_image_override_parent_featured' => $featured];
    $options = ['thumbnail' => 801, 'parent_thumbnail' => 802];

    if ($parent) {
        $fields += ['location_parent' => true, 'location_parent_id' => 95];
        $options['posts'] = [95 => (object) ['ID' => 95, 'post_title' => 'Parent']];
    }

    expect(single_location($fields, $options)['featured_image'])->toBe($expected);
})->with([
    'no override' => [false, true, true, 802],
    'no parent' => [true, false, true, 802],
    'not the featured kind' => [true, true, false, 802],
    'all on' => [true, true, true, 801],
]);

test('the hours group holds every field the template reads, each empty when missing', function (): void {
    $group = single_location(['location_hours_group' => ['location_hours' => 'x']])['location_hours_group'];

    expect($group)->toHaveCount(25)
        ->and($group['location_hours'])->toBe('x')
        ->and($group)->toHaveKeys(['location_telemed_modified_hours_group', 'location_telemed_modified_hours_times', 'location_hours_variable_calendar', 'location_hours_variable_calendar_id'])
        ->and($group['location_hours_variable_calendar_id'])->toBeNull();
});

test('an empty after hours text takes the default for emergencies', function (): void {
    expect(single_location([], ['option' => ['location_afterhours_descr_system' => '']])['afterhours_system'])->toContain('call 911')
        ->and(single_location([], ['option' => ['location_afterhours_descr_system' => '<p>Custom.</p>']])['afterhours_system'])->toBe('<p>Custom.</p>');
});

test('a modification that only loosely equals a name does not change the alert', function (): void {
    $option = ['option' => ['location_alert_heading_system' => 'System', 'location_alert_body_system' => 'System.', 'location_alert_color_system' => 'blue']];
    $fields = ['location_alert_modification' => true, 'location_alert_heading' => 'Local', 'location_alert_body' => 'Local.', 'location_alert_color' => 'red'];
    $vars = single_location($fields, $option);

    expect($vars['location_alert_title'])->toBe('System')
        ->and($vars['location_alert_text'])->toBe('System.')
        ->and($vars['location_alert_color'])->toBe('blue');
});

test('each section that has content adds one jump link', function (array $fields, array $options): void {
    expect(single_location($fields, $options)['jump_link_count'])->toBe(1);
})->with([
    'telemedicine' => [['location_hours_group' => ['location_telemed_query' => true]], []],
    'a portal' => [['location_portal' => 60], ['terms' => [60 => 'Portal']]],
    'providers' => [['physician_locations' => [7]], ['queries' => [[], [7]]]],
    'conditions' => [['location_conditions_cpt' => [1]], ['queries' => [[], [1]]]],
    'treatments' => [['location_treatments_cpt' => [2]], ['queries' => [[], [], [2]]]],
    'areas of expertise' => [['location_expertise' => [3]], ['queries' => [[], [], [], [3]]]],
    'child locations' => [[], ['pages' => [1], 'queries' => [[], [], [], [], [11]]]],
    'clinical resources' => [['location_clinical_resources' => [4]], ['queries' => [[4]]]],
]);

test('the providers section resets the post data once', function (): void {
    $on = single_location(['physician_locations' => [7]], ['queries' => [[], [7]]]);
    $off = single_location(['physician_locations' => [7]], ['queries' => [[], []]]);

    // The section and the provider card it prints each reset the post data once.
    expect(($on['single_location_resets'] ?? 0) - ($off['single_location_resets'] ?? 0))->toBe(2);
});

test('the title appendix names the location and the child page lookup asks for locations', function (): void {
    $vars = single_location();

    expect($vars['title_append'])->toBe(' at '.$vars['page_title_phrase'])
        ->and($vars['single_location_pages_args'])->toBe(['child_of' => $vars['current_id'], 'post_type' => 'location'])
        ->and($vars['show_child_locations_section'])->toBeFalse()
        ->and(WP_Query::$queries)->toHaveCount(4);
});

test('the portal name is cleaned for attributes', function (string $name, string $expected): void {
    expect(single_location(['location_portal' => 60], ['terms' => [60 => $name]])['portal_name_attr'])->toBe($expected);
})->with([
    'an entity written as text' => ['A&nbsp;B', 'A B'],
    'an ampersand entity' => ['Fish &amp; Chips', 'Fish &amp; Chips'],
    'a non-breaking space' => ["A\u{00A0}B", 'A B'],
    'a bare ampersand' => ['x&y', 'x&y'],
]);

test('the scheduling text falls back to the default only when empty', function (): void {
    $blank = single_location(['location_scheduling_title_general' => '', 'location_scheduling_intro_general' => '']);
    $set = single_location(['location_scheduling_title_general' => 'Book', 'location_scheduling_intro_general' => 'Pick.']);

    expect($blank['location_scheduling_title'])->toBe('Schedule an Appointment Online')
        ->and($set['location_scheduling_title'])->toBe('Book')
        ->and($set['location_scheduling_intro'])->toBe('Pick.');
});

test('the address block prints each address line with a line break', function (): void {
    $suite = single_location(['location_address_1' => '1 Main St', 'location_suite' => 'Suite 4'])['single_location_output'];
    $deprecated = single_location(['location_address_1' => '1 Main St', 'location_address_2' => 'Old line'])['single_location_output'];

    expect(preg_replace('/\s+/', ' ', $suite))->toContain('1 Main St<br/> Suite 4<br/> ')
        ->and(preg_replace('/\s+/', ' ', $deprecated))->toContain('1 Main St<br/> Old line<br/> ');
});

test('the address block escapes the suite before printing it', function (): void {
    $output = single_location(['location_address_1' => '1 Main St', 'location_suite' => 'Suites 4 & 5'])['single_location_output'];

    expect(preg_replace('/\s+/', ' ', $output))->toContain('1 Main St<br/> Suites 4 &amp; 5<br/> ')
        ->not->toContain('Suites 4 & 5');
});

test('the structured data holds the street address, city, state and zip', function (): void {
    $vars = single_location(['location_address_1' => '1 Main St', 'location_suite' => 'Suite 4', 'location_city' => 'Little Rock', 'location_state' => 'AR', 'location_zip' => '72205']);
    $address = json_decode('{'.rtrim(trim($vars['location_schema']), ',').'}', true);

    expect($address)->toBe(['address' => ['@type' => 'PostalAddress', 'streetAddress' => '1 Main St Suite 4', 'addressLocality' => 'Little Rock', 'addressRegion' => 'AR', 'postalCode' => '72205']]);
});

/**
 * Render a closing location and return the closing alert text, with the whitespace collapsed.
 *
 * @param  array<string, mixed>  $fields
 */
function single_location_closing_alert(array $fields): string
{
    $output = single_location($fields + ['location_closing' => true, 'location_closing_date' => 'January 1, 2020'])['single_location_output'];

    return preg_match('#<div class="alert alert-warning" role="alert">(.*?)</div>#s', $output, $match) === 1 ? trim((string) preg_replace('/\s+/', ' ', $match[1])) : '';
}

test('the closing alert says how the location closes and when it reopens', function (): void {
    $permanent = single_location_closing_alert(['location_closing_length' => 'permanent', 'location_reopen_known' => 'date', 'location_reopen_date' => 'January 1, 2099']);
    $temporary = single_location_closing_alert(['location_closing_length' => 'temporary', 'location_reopen_known' => 'date', 'location_reopen_date' => 'January 1, 2099']);
    $same = single_location_closing_alert(['location_closing_date' => 'January 1, 2099', 'location_closing_length' => 'temporary', 'location_reopen_known' => 'date', 'location_reopen_date' => 'January 1, 2099']);
    $unknown = single_location_closing_alert(['location_closing_length' => 'temporary', 'location_reopen_known' => 'tbd']);
    $tbdPermanent = single_location_closing_alert(['location_closing_length' => 'permanent', 'location_reopen_known' => 'tbd']);
    $noDate = single_location_closing_alert(['location_closing_length' => 'temporary', 'location_reopen_known' => 'date', 'location_reopen_date' => '']);

    expect($permanent)->toContain('permanently closed.')->not->toContain('reopen')
        ->and($temporary)->toContain('temporarily closed.')->toContain('It is scheduled to reopen on January 1, 2099.')
        ->and($same)->toContain('It is scheduled to reopen on January 1, 2099.')
        ->and($unknown)->toContain('It will remain closed until further notice.')
        ->and($tbdPermanent)->not->toContain('until further notice')
        ->and($noDate)->not->toContain('scheduled to reopen')->not->toContain('until further notice');
});

test('the closing alert announces a closing that has not started', function (): void {
    $future = single_location_closing_alert(['location_closing_date' => 'January 1, 2099', 'location_closing_length' => 'temporary', 'location_reopen_known' => 'tbd']);
    $permanent = single_location_closing_alert(['location_closing_date' => 'January 1, 2099', 'location_closing_length' => 'permanent']);

    expect($future)->toContain('This location will be closing temporarily beginning on January 1, 2099.')
        ->and($permanent)->toContain('This location will be closing permanently on January 1, 2099.');
});

test('a location that is not closing has empty closing text values', function (): void {
    $vars = single_location();

    expect($vars['location_closing_date'])->toBe('')
        ->and($vars['location_closing_length'])->toBe('')
        ->and($vars['location_reopen_known'])->toBe('')
        ->and($vars['location_reopen_date'])->toBe('')
        ->and($vars['location_closing_info'])->toBe('');
});

test('only the exact closing length and prescription type words select a branch', function (): void {
    $closing = single_location(['location_closing' => true, 'location_closing_length' => true, 'location_closing_date' => 'January 1, 2020', 'location_closing_telemed' => 'yes']);
    $prescription = single_location(
        ['location_prescription_query' => true, 'location_prescription_type' => true, 'location_prescription' => 'Custom text.'],
        ['option' => ['location_prescription_clinic_system' => 'Call the clinic.', 'location_prescription_pharm_system' => 'Call the pharmacy.']],
    );

    expect($closing['location_closing_telemed'])->toBe('')
        ->and($closing['location_closing_display'])->toBeFalse()
        ->and($prescription['prescription'])->toBe('Custom text.');
});

test('the ontology scan stops at the first rule that hides it', function (array $rule, array $fields): void {
    $rows = [$rule, $rule];
    $vars = single_location($fields + ['location_service_line' => [3, 7]], ['rows' => ['remove_ontology_criteria' => $rows]]);

    expect($vars['hide_medical_ontology'])->toBeTrue()
        ->and($vars['single_location_rows']['remove_ontology_criteria'])->toBe(0);
})->with([
    'a region' => [['remove_regions' => ['north'], 'remove_service_lines' => null], ['location_region' => 'north']],
    'a service line' => [['remove_regions' => null, 'remove_service_lines' => [7]], []],
    'both' => [['remove_regions' => ['north'], 'remove_service_lines' => [7]], ['location_region' => 'north']],
]);

test('the template asks the theme for its header once', function (): void {
    expect(single_location()['single_location_headers'])->toBe(1);
});

test('the address lines read the building, floor and suite', function (): void {
    $fields = ['location_building' => 5, 'location_suite' => 'Suite 4'];
    $options = ['terms' => [5 => 'Main Hospital'], 'objects' => ['location_building_floor' => ['value' => '2', 'choices' => ['2' => 'Second Floor']]]];
    $vars = single_location($fields, $options);

    expect($vars['location_address_2'])->toBe('Main Hospital<br />Second Floor, Suite 4')
        ->and($vars['location_address_2_schema'])->toBe('Main Hospital Second Floor Suite 4')
        ->and($vars['location_floor_label'])->toBe('Second Floor');

    $none = single_location($fields, $options + ['slugs' => [5 => '_none']]);

    expect($none['location_address_2'])->toBe('Second Floor, Suite 4')
        ->and($none['location_address_2_schema'])->toBe('Second Floor Suite 4');
});

test('a floor without a label and a location without a floor have empty floor values', function (): void {
    $unlabeled = single_location([], ['objects' => ['location_building_floor' => ['value' => '9', 'choices' => []]]]);
    $without = single_location();

    expect($unlabeled['location_floor_value'])->toBe('9')
        ->and($unlabeled['location_floor_label'])->toBe('')
        ->and($without['location_floor_value'])->toBe('')
        ->and($without['location_floor_label'])->toBe('');
});

test('the about section has an empty short title without text to show', function (): void {
    expect(single_location()['about_section_title_short'])->toBe('');
});

/**
 * Render a location with its full address, its pin and a parking pin, whose one location type has the slug given.
 *
 * @return array<string, mixed>
 */
function single_location_of_type(string $slug): array
{
    return single_location([
        'location_address_1' => '1 Main St', 'location_city' => 'Little Rock', 'location_state' => 'AR', 'location_zip' => '72205',
        'location_map' => ['lat' => 34.75, 'lng' => -92.32],
        'location_parking_map' => ['lat' => 34.76, 'lng' => -92.33],
        'location_type' => [77],
    ], ['terms' => [77 => 'Type'], 'slugs' => [77 => $slug]]);
}

test('a mobile unit page leaves out its address, pin, directions and structured address, and keeps its contact information and parking', function (): void {
    // A mobile unit has no address to send a patient to (#1725).
    $vars = single_location_of_type('mobile-unit');
    $output = (string) $vars['single_location_output'];

    expect($output)->not->toContain('1 Main St')
        ->and($output)->not->toContain('Little Rock, AR')
        ->and($output)->not->toContain('34.75,-92.32')
        ->and($output)->not->toContain('Clinic (<a')
        ->and($vars['location_schema'])->toBe('')
        ->and($output)->toContain('<h2>Contact Information</h2>')
        ->and($output)->toContain('Current+Location/34.76,-92.33')
        ->and(preg_replace('/\s+/', ' ', $output))->toContain('"transparentwhite", \'1\', \'Parking<br/>');
});

test('a location of another type shows its address, pin, directions and structured address', function (): void {
    $vars = single_location_of_type('clinic');
    $output = (string) $vars['single_location_output'];

    expect($output)->toContain('1 Main St<br/>')
        ->and($output)->toContain('Little Rock, AR')
        ->and($output)->toContain('Current+Location/34.75,-92.32')
        ->and($output)->toContain('Clinic (<a')
        ->and($vars['location_schema'])->toContain('"PostalAddress"')
        ->and(preg_replace('/\s+/', ' ', $output))->toContain('"transparentwhite", \'2\', \'Parking<br/>');
});
