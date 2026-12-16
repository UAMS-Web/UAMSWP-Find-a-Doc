<?php

declare(strict_types=1);

// Roles and capabilities, the provider admin screen tweaks and the featured image labels. Loaded by class.fad-custom-post.php.

// Custom Roles

// Add roles

function add_roles_on_plugin_activation(): void
{

    add_role(
        'doc_editor',
        'Doc Profile Editor',
        ['read' => true,
            'level_1' => true, // Dropdown as author support
            'read_physician' => true,
            'edit_physician' => true,
            'delete_physician' => true,
            'delete_published_physicians' => false,
            'edit_physicians' => true,
            'edit_published_physicians' => true,
            'edit_others_physicians' => false,
            'publish_physicians' => false,
            'read_private_physicians' => true,
            'read_location' => true,
            'edit_location' => true,
            'delete_location' => true,
            'delete_published_locations' => false,
            'edit_locations' => true,
            'edit_published_locations' => true,
            'edit_others_locations' => false,
            'publish_locations' => false,
            'read_private_locations' => true,
            'upload_files' => true,
            'edit_files' => true,

        ]
    );
    add_role(
        'doc_admin',
        'Doc Profile Admin',
        ['read' => true,
            'level_1' => true, // Dropdown as author support
            'read_physician' => true,
            'edit_physician' => true,
            'delete_physicians' => false,
            'delete_others_physicians' => false,
            'delete_published_physicians' => false,
            'delete_private_physicians' => false,
            'edit_physicians' => true,
            'edit_published_physicians' => true,
            'edit_private_physicians' => true,
            'edit_others_physicians' => true,
            'publish_physicians' => false,
            'read_private_physicians' => true,
            'read_location' => true,
            'edit_location' => true,
            'delete_locations' => false,
            'delete_others_locations' => false,
            'delete_published_locations' => false,
            'delete_private_locations' => false,
            'edit_locations' => true,
            'edit_published_locations' => true,
            'edit_private_locations' => true,
            'edit_others_locations' => true,
            'publish_locations' => false,
            'read_private_locations' => true,
            'upload_files' => true,
            'edit_files' => true,
        ]
    );

}

// register_activation_hook( __FILE__, 'add_roles_on_plugin_activation' );
add_action('init', 'add_roles_on_plugin_activation', 0);

// Bring existing doc roles up to date. add_role() leaves a role alone once it exists, so
// capability changes above never reached sites where the roles were already created.

function uamswp_fad_sync_doc_role_caps(): void
{

    $desired = [
        // doc_admin edits any provider or location but does not delete them. delete_physician
        // and delete_location are meta capability names that grant nothing under map_meta_cap.
        'doc_admin' => [
            'delete_physician' => false,
            'delete_location' => false,
            'delete_physicians' => false,
            'delete_others_physicians' => false,
            'delete_published_physicians' => false,
            'delete_private_physicians' => false,
            'edit_private_physicians' => true,
            'delete_locations' => false,
            'delete_others_locations' => false,
            'delete_published_locations' => false,
            'delete_private_locations' => false,
            'edit_private_locations' => true,
        ],
    ];

    foreach ($desired as $role_name => $caps) {
        $role = get_role($role_name);
        // The map holds one role, so skipping it and leaving the loop end the same way.
        // @pest-mutate-ignore: ContinueToBreak
        if (! $role) {
            continue;
        }

        foreach ($caps as $cap => $grant) {
            if ($grant && empty($role->capabilities[$cap])) {
                $role->add_cap($cap);
            } elseif (! $grant && ! empty($role->capabilities[$cap])) {
                $role->remove_cap($cap);
            }
        }
    }

}

add_action('init', 'uamswp_fad_sync_doc_role_caps', 1);

// Remove roles, if they need to be reset

// function remove_roles_temp(){
//
// 	remove_role( 'doc_editor' );
// 	remove_role( 'doc_admin' );
//
// }
//
// add_action( 'init', 'remove_roles_temp' );

// Assign roles a capability

function add_theme_caps(): void
{

    // gets the author role
    $role = get_role('administrator');

    if (! $role) {
        return;
    }

    // This only works, because it accesses the class instance.
    // would allow the author to edit others' posts for current theme only
    $role->add_cap('edit_others_posts');
    $role->add_cap('edit_physician');
    $role->add_cap('read_physician');
    $role->add_cap('delete_physician');
    $role->add_cap('delete_published_physicians');
    $role->add_cap('edit_physicians');
    $role->add_cap('edit_others_physicians');
    $role->add_cap('edit_published_physicians');
    $role->add_cap('publish_physicians');
    $role->add_cap('read_private_physicians');
    $role->add_cap('edit_location');
    $role->add_cap('read_location');
    $role->add_cap('delete_location');
    $role->add_cap('edit_locations');
    $role->add_cap('edit_others_locations');
    $role->add_cap('publish_locations');
    $role->add_cap('read_private_locations');
    $role->add_cap('edit_expertise');
    $role->add_cap('read_expertise');
    $role->add_cap('delete_expertise');
    $role->add_cap('edit_expertises');
    $role->add_cap('edit_others_expertises');
    $role->add_cap('publish_expertises');
    $role->add_cap('read_private_expertises');
    $role->add_cap('edit_condition');
    $role->add_cap('read_condition');
    $role->add_cap('delete_condition');
    $role->add_cap('edit_conditions');
    $role->add_cap('edit_others_conditions');
    $role->add_cap('publish_conditions');
    $role->add_cap('read_private_conditions');
    $role->add_cap('edit_treatment');
    $role->add_cap('read_treatment');
    $role->add_cap('delete_treatment');
    $role->add_cap('edit_treatments');
    $role->add_cap('edit_others_treatments');
    $role->add_cap('publish_treatments');
    $role->add_cap('read_private_treatments');
    $role->add_cap('edit_clinical-resource');
    $role->add_cap('read_clinical-resource');
    $role->add_cap('delete_clinical-resource');
    $role->add_cap('edit_clinical-resources');
    $role->add_cap('edit_others_clinical-resources');
    $role->add_cap('publish_clinical-resources');
    $role->add_cap('read_private_clinical-resources');
    $role->add_cap('edit_clinical_resource');
    $role->add_cap('read_clinical_resource');
    $role->add_cap('delete_clinical_resource');
    $role->add_cap('edit_clinical_resources');
    $role->add_cap('edit_others_clinical_resources');
    $role->add_cap('publish_clinical_resources');
    $role->add_cap('read_private_clinical_resources');

    // With map_meta_cap on, deleting or editing others' and published records also needs the
    // delete_others_*, delete_published_*, delete_private_* and edit_private_* primitives.
    // Grant every capability each post type declares, writing only when one is missing.
    foreach (['provider', 'location', 'expertise', 'condition', 'treatment', 'clinical-resource'] as $post_type) {
        $type_object = get_post_type_object($post_type);
        if (! $type_object) {
            continue;
        }

        // Iterating the capability object reads the same public properties as its array cast.
        // @pest-mutate-ignore: RemoveArrayCast
        foreach ((array) $type_object->cap as $cap) {
            if (empty($role->capabilities[$cap])) {
                $role->add_cap(uamswp_fad_str($cap));
            }
        }
    }

}

add_action('admin_init', 'add_theme_caps');

// Remove the taxonomy meta boxes [slugnamediv]

function remove_provider_meta(): void
{

    $screens = [
        'provider',
        'location',
        'expertise',
        'clinical-resource',
        'condition',
        'treatment',
    ];

    $contexts = [
        'side',
    ];

    // [slug]div

    $slugs = [
        'condition',
        'treatment',
        'specialty',
        'department',
        'service_line',
        'degree',
        'patient_type',
        'clinical_title',
        'clinical_admin_title',
        'affiliation',
        'institute_affiliation',
        'language',
        'medical_terms',
        'medical_term',
        'academic_position',
        'academic_college',
        'school',
        'residency_year',
        'academic_department',
        'board',
        'certifying_body',
        'association',
        'educationtype',
        'portal',
        'academic_title',
        'academic_admin_title',
        'recognition',
        'region',
        'location_type',
        'gmb_cat_provider',
        'gmb_cat_location',
        'building',
        'parking',
        'brand_organization',
        'brand_organization_uams',
    ];

    foreach ($slugs as $slug) {

        foreach ($screens as $screen) {

            foreach ($contexts as $context) {

                remove_meta_box(
                    $slug.'div', // string // Required // Meta box ID (used in the 'id' attribute for the meta box).
                    $screen, // string|array|WP_Screen // Required // The screen or screens on which the meta box is shown (such as a post type, 'link', or 'comment'). Accepts a single screen ID, WP_Screen object, or array of screen IDs.
                    $context // string // Required // The context within the screen where the box is set to display. Contexts vary from screen to screen. Post edit screen contexts include 'normal', 'side', and 'advanced'. Comments screen contexts include 'normal' and 'side'. Menus meta boxes (accordion sections) all use the 'side' context.
                );

            }

        }

    }

    // tagsdiv-[slug]

    $tags_slugs = [
        'recognition',
        'medical_procedures',
    ];

    foreach ($tags_slugs as $slug) {

        foreach ($screens as $screen) {

            foreach ($contexts as $context) {

                remove_meta_box(
                    'tagsdiv-'.$slug, // string // Required // Meta box ID (used in the 'id' attribute for the meta box).
                    $screen, // string|array|WP_Screen // Required // The screen or screens on which the meta box is shown (such as a post type, 'link', or 'comment'). Accepts a single screen ID, WP_Screen object, or array of screen IDs.
                    $context // string // Required // The context within the screen where the box is set to display. Contexts vary from screen to screen. Post edit screen contexts include 'normal', 'side', and 'advanced'. Comments screen contexts include 'normal' and 'side'. Menus meta boxes (accordion sections) all use the 'side' context.
                );

            }

        }

    }

    // Other

    remove_meta_box('custom-post-type-onomies-locations', $screens, 'side');

}

add_action('admin_menu', 'remove_provider_meta');

// Styles for ACF Fields

add_action('admin_head', 'acf_hide_title');

function acf_hide_title(): void
{

    echo '<style>
			.acf-field.hide-acf-field {
				display: none;
			}

			.acf-field.hide-acf-title {
				border: none;
				padding: 6px 12px;
			}

			.acf-field.hide-acf-border,
			.acf-field[data-width]+.acf-field[data-width].hide-acf-border {
				border-color: transparent;
			}

			.acf-field.hide-acf-border .acf-taxonomy-field .categorychecklist-holder {
				border: none;
			}

			.acf-field.hide-acf-border .acf-taxonomy-field .acf-checkbox-list {
				padding: 0;
			}

			.hide-acf-title .acf-label {
				display: none;
			}

			.acf-field.pbn {
				padding-bottom:0;
			}';

    // Hide second label in clone field where display style is set to 'Group' and one field is cloned (".uamswp-hide-clone-label")
    echo '
			.acf-fields > .uamswp-hide-clone-label.acf-field-clone.acfe-field-clone-layout-block.acfe-seamless-style > .acf-input > .acf-clone-fields > .acf-field:first-child:last-child {
				padding-top: 0;
			}

			.acf-fields > .uamswp-hide-clone-label.acf-field-clone.acfe-field-clone-layout-block.acfe-seamless-style > .acf-input > .acf-clone-fields > .acf-field:first-child:last-child > .acf-label > label {
				display: none;
			}';

    echo '
		</style>';

}

// Changes strings referencing Featured Images for a post type

/**
 * Changes strings referencing Featured Images for a post type
 *
 * In this example, the post type in the filter name is "employee"
 * and the new reference in the labels is "headshot".
 *
 * @see	https://developer.wordpress.org/reference/hooks/post_type_labels_post_type/
 *
 * @param  stdClass  $labels  Current post type labels
 * @return stdClass Modified post type labels
 */
function change_featured_image_labels_provider($labels)
{

    $labels->featured_image = 'Headshot';
    $labels->set_featured_image = 'Set headshot';
    $labels->remove_featured_image = 'Remove headshot';
    $labels->use_featured_image = 'Use as headshot';

    return $labels;

} // change_featured_image_labels()

add_filter('post_type_labels_provider', 'change_featured_image_labels_provider', 10, 1);
