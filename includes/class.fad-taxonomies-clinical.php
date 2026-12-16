<?php

declare(strict_types=1);

// Taxonomies: the hook list for every taxonomy, then Service Lines, Degrees, Patient Types, Clinical Titles, Clinical Administrative Titles and the two Affiliations. Loaded by class.fad-custom-post.php.

// Register Taxonomies

// Actions for Taxonomy

/**
 * Place in order for sub-menu
 */

// Affiliations, Hospital

add_action('init', 'create_affiliations_taxonomy', 0);

// Affiliations, Institute

add_action('init', 'create_institute_affiliations_taxonomy', 0);

// Associations, Professional

add_action('init', 'create_associations_taxonomy', 0);

// Brand Organizations — Third-Party

add_action('init', 'create_brand_organization_taxonomy', 0);

// Brand Organizations — UAMS

add_action('init', 'create_brand_organization_uams_taxonomy', 0);

// Certifications —  Certifying Bodies

add_action('init', 'create_certifying_body_taxonomy', 0);

// Certification — Specialty and Subspecialty Certificates

add_action('init', 'create_boards_taxonomy', 0);

// Colleges, UAMS

add_action('init', 'create_academic_college_taxonomy', 0);

// Clinical Specializations

add_action('init', 'create_clinical_title_taxonomy', 0);

// Degrees and Credentials

add_action('init', 'create_degrees_taxonomy', 0);

// Departments, Academic

add_action('init', 'create_academic_departments_taxonomy', 0);

// Education and Training Organizations

add_action('init', 'create_schools_taxonomy', 0);

// Education and Training Types

add_action('init', 'create_education_taxonomy', 0);

// Facilities

add_action('init', 'create_building_taxonomy', 0);

// Google Business Profile Categories for Providers

add_action('init', 'create_gmb_cat_provider_taxonomy', 0);

// Google Business Profile Categories for Locations

add_action('init', 'create_gmb_cat_location_taxonomy', 0);

// Languages

add_action('init', 'create_languages_taxonomy', 0);

// Parking Facilities

add_action('init', 'create_parking_taxonomy', 0);

// Patient Types

add_action('init', 'create_patient_type_taxonomy', 0);

// Portals

add_action('init', 'create_portal_taxonomy', 0);

// Position Types, Academic

add_action('init', 'create_academic_position_taxonomy', 0);

// Recognition Lists

add_action('init', 'create_recognition_taxonomy', 0);

// Regions

add_action('init', 'create_region_taxonomy', 0);

// Residency Years

add_action('init', 'create_residency_years_taxonomy', 0);

// Service Lines

add_action('init', 'create_service_line_taxonomy', 0);

// Titles, Academic Administrative

add_action('init', 'create_academic_admin_title_taxonomy', 0);

// Titles, Clinical Administrative

add_action('init', 'create_clinical_admin_title_taxonomy', 0);

// Titles, Faculty

add_action('init', 'create_academic_title_taxonomy', 0);

// Types of Locations

add_action('init', 'create_location_type_taxonomy', 0);

// Departments, Clinical

// add_action( 'init', 'create_departments_taxonomy', 0 );

// Medical Specialties

// add_action( 'init', 'create_medical_specialties_taxonomy', 0 ); // Disabled

// Medical Terms

// add_action( 'init', 'create_medical_terms_taxonomy', 0 ); // Disabled

// Taxonomy Functions

// Medical Specialties

// function create_medical_specialties_taxonomy() {
//
// 	$labels = array(
// 		'name' => 'Medical Specialties',
// 		'singular_name' => 'Medical Specialty',
// 		'menu_name' => 'Medical Specialties',
// 		'all_items' => 'All Specialties',
// 		'parent_item' => 'Parent Specialty',
// 		'parent_item_colon' => 'Parent Specialty:',
// 		'new_item_name' => 'New Specialty',
// 		'add_new_item' => 'Add New Specialty',
// 		'edit_item' => 'Edit Specialty',
// 		'update_item' => 'Update Specialty',
// 		'view_item' => 'View Specialty',
// 		'separate_items_with_commas' => 'Separate specialties with commas',
// 		'add_or_remove_items' => 'Add or remove specialties',
// 		'choose_from_most_used' => 'Choose from the most used',
// 		'popular_items' => 'Popular Specialties',
// 		'search_items' => 'Search Specialties',
// 		'not_found' => 'Not Found',
// 		'no_terms' => 'No Specialties',
// 		'items_list' => 'Specialties list',
// 		'items_list_navigation' => 'Specialties list navigation',
// 	);
// 	$rewrite = array(
// 		'slug' => 'specialties',
// 		'with_front' => true,
// 		'hierarchical' => true,
// 	);
// 	$capabilities = array(
// 		'manage_terms' => 'manage_options',
// 		'edit_terms' => 'manage_options',
// 		'delete_terms' => 'manage_options',
// 		'assign_terms' => 'edit_physicians',
// 	);
// 	$args = array(
// 		'label' => __( 'Medical Specialties' ),
// 		'labels' => $labels,
// 		// 'description' => '',
// 		'public' => true,
// 		// 'publicly_queryable' => '',
// 		'hierarchical' => true,
// 		'show_ui' => true, // Set as true to add and edit terms in the back end
// 		// 'show_in_menu' => '',
// 		'show_in_nav_menus' => false,
// 		'show_in_rest' => true,
// 		'rest_base' => 'specialties',
// 		// 'rest_namespace' => '',
// 		'rest_controller_class' => 'WP_REST_Terms_Controller',
// 		'show_tagcloud' => false,
// 		// 'show_in_quick_edit' => '',
// 		'show_admin_column' => false,
// 		'meta_box_cb' => false, // Set as false to hide meta box in the back end
// 		// 'meta_box_sanitize_cb' => '',
// 		'capabilities' => $capabilities,
// 		'rewrite' => $rewrite,
// 	);
// 	register_taxonomy( 'specialty', array( 'provider' ), $args );
//
// }

// Clinical Departments

// function create_departments_taxonomy() {
//
// 	$labels = array(
// 		'name' => 'Clinical Departments',
// 		'singular_name' => 'Clinical Departments',
// 		'search_items' => 'Search Clinical Departments',
// 		'all_items' => 'All Clinical Departments',
// 		'edit_item' => 'Edit Clinical Department',
// 		'update_item' => 'Update Clinical Department',
// 		'add_new_item' => 'Add New Clinical Department',
// 		'new_item_name' => 'New Clinical Department',
// 		'menu_name' => 'Departments, Clinical',
// 		'view_item' => 'View Clinical Department',
// 		'popular_items' => 'Popular Clinical Department',
// 		'separate_items_with_commas' => 'Separate Clinical Departments With Commas',
// 		'add_or_remove_items' => 'Add or Remove Clinical Departments',
// 		'choose_from_most_used' => 'Choose From the Most Used Clinical Departments',
// 		'not_found' => 'No Clinical Departments Found',
// 		'parent_item' => 'Parent Clinical Department',
// 		'parent_item_colon' => 'Parent Clinical Department:',
// 		'no_terms' => 'No Clinical Departments',
// 		'items_list' => 'Clinical Clinical Departments List',
// 		'items_list_navigation' => 'Clinical Departments List Navigation',
// 	);
// 	$rewrite = array(
// 		'slug' => 'department',
// 		'with_front' => true,
// 		'hierarchical' => true,
// 	);
// 	$capabilities = array(
// 		'manage_terms' => 'manage_options',
// 		'edit_terms' => 'manage_options',
// 		'delete_terms' => 'manage_options',
// 		'assign_terms' => 'edit_physicians',
// 	);
// 	$args = array(
// 		'label' => __( 'Medical Departments' ),
// 		'labels' => $labels,
// 		// 'description' => '',
// 		'public' => true,
// 		// 'publicly_queryable' => '',
// 		'hierarchical' => true,
// 		'show_ui' => true, // Set as true to add and edit terms in the back end
// 		// 'show_in_menu' => '',
// 		'show_in_nav_menus' => false,
// 		'show_in_rest' => true,
// 		'rest_base' => 'medical_department',
// 		// 'rest_namespace' => '',
// 		'rest_controller_class' => 'WP_REST_Terms_Controller',
// 		'show_tagcloud' => false,
// 		'show_in_quick_edit' => false,
// 		'show_admin_column' => false,
// 		'meta_box_cb' => false, // Set as false to hide meta box in the back end
// 		// 'meta_box_sanitize_cb' => '',
// 		'capabilities' => $capabilities,
// 		'rewrite' => $rewrite,
// 	);
// 	register_taxonomy( 'department', array( 'provider' ), $args );
//
// }

// Service Lines

function create_service_line_taxonomy(): void
{

    $labels = [
        'name' => 'Service Lines',
        'singular_name' => 'Service Lines',
        'search_items' => 'Search Service Lines',
        'all_items' => 'All Service Lines',
        'edit_item' => 'Edit Service Line',
        'update_item' => 'Update Service Line',
        'add_new_item' => 'Add New Service Line',
        'new_item_name' => 'New Service Line',
        'menu_name' => 'Service Lines',
        'view_item' => 'View Service Line',
        'popular_items' => 'Popular Service Line',
        'separate_items_with_commas' => 'Separate service lines with commas',
        'add_or_remove_items' => 'Add or remove service lines',
        'choose_from_most_used' => 'Choose from the most used service lines',
        'not_found' => 'No service lines found',
        'parent_item' => 'Parent Service Line',
        'parent_item_colon' => 'Parent Service Line:',
        'no_terms' => 'No Service Lines',
        'items_list' => 'Service Lines list',
        'items_list_navigation' => 'Service Lines list navigation',
    ];
    $rewrite = [
        'slug' => 'service-line',
        'with_front' => true,
        'hierarchical' => true,
    ];
    $capabilities = [
        'manage_terms' => 'manage_options',
        'edit_terms' => 'manage_options',
        'delete_terms' => 'manage_options',
        'assign_terms' => 'edit_physicians',
    ];
    $args = [
        'labels' => $labels,
        // 'description' => '',
        'public' => true,
        // 'publicly_queryable' => '',
        'hierarchical' => true,
        'show_ui' => true, // Set as true to add and edit terms in the back end
        // 'show_in_menu' => '',
        'show_in_nav_menus' => false,
        'show_in_rest' => true,
        'rest_base' => 'service_line',
        // 'rest_namespace' => '',
        'rest_controller_class' => 'WP_REST_Terms_Controller',
        'show_tagcloud' => false,
        'show_in_quick_edit' => false,
        'show_admin_column' => false,
        'meta_box_cb' => false, // Set as false to hide meta box in the back end
        // 'meta_box_sanitize_cb' => '',
        'capabilities' => $capabilities,
        'rewrite' => $rewrite,
    ];
    register_taxonomy('service_line', ['location', 'provider'], $args);

}

// Degrees and Credentials

/**
 * Expected taxonomy items:
 *
 *      * "D.O."
 *      * "M.D."
 */
function create_degrees_taxonomy(): void
{

    $labels = [
        'name' => 'Clinical Degrees and Credentials',
        'singular_name' => 'Clinical Degree/Credential',
        'search_items' => 'Search Degrees and Credentials',
        'all_items' => 'All Degrees and Credentials',
        'edit_item' => 'Edit Degree/Credential',
        'update_item' => 'Update Degree/Credential',
        'add_new_item' => 'Add New Degree/Credential',
        'new_item_name' => 'New Degree/Credential',
        'menu_name' => 'Degrees and Credentials',
        'view_item' => 'View Degree/Credential',
        'popular_items' => 'Popular Degree/Credential',
        'separate_items_with_commas' => 'Separate degrees and credentials with commas',
        'add_or_remove_items' => 'Add or remove degrees and credentials',
        'choose_from_most_used' => 'Choose from the most used degrees and credentials',
        'not_found' => 'No degrees or credentials found',
        'parent_item' => 'Parent Degree/Credential',
        'parent_item_colon' => 'Parent Degree/Credential:',
        'no_terms' => 'No Clinical Degrees or Credentials',
        'items_list' => 'Clinical degrees and credentials list',
        'items_list_navigation' => 'Clinical degrees and credentials list navigation',
    ];
    $rewrite = [
        'slug' => 'degree',
        'with_front' => true,
        'hierarchical' => true,
    ];
    $capabilities = [
        'manage_terms' => 'manage_options',
        'edit_terms' => 'manage_options',
        'delete_terms' => 'manage_options',
        'assign_terms' => 'edit_physicians',
    ];
    $args = [
        'labels' => $labels,
        // 'description' => '',
        'public' => true,
        // 'publicly_queryable' => '',
        'hierarchical' => false,
        'show_ui' => true, // Set as true to add and edit terms in the back end
        // 'show_in_menu' => '',
        'show_in_nav_menus' => false,
        'show_in_rest' => true,
        'rest_base' => 'medical_degree',
        // 'rest_namespace' => '',
        'rest_controller_class' => 'WP_REST_Terms_Controller',
        'show_tagcloud' => false,
        'show_in_quick_edit' => false,
        'show_admin_column' => false,
        'meta_box_cb' => false, // Set as false to hide meta box in the back end
        // 'meta_box_sanitize_cb' => '',
        'capabilities' => $capabilities,
        'rewrite' => $rewrite,
    ];
    register_taxonomy('degree', ['provider'], $args);

}

// Patient Types

/**
 * Expected taxonomy items:
 *
 *      * "Adults"
 *      * "Children and Adolescents"
 */
function create_patient_type_taxonomy(): void
{

    $labels = [
        'name' => 'Patient Types',
        'singular_name' => 'Patient Type',
        'search_items' => 'Search Types',
        'all_items' => 'All Types',
        'edit_item' => 'Edit Type',
        'update_item' => 'Update Type',
        'add_new_item' => 'Add New Type',
        'new_item_name' => 'New Type',
        'menu_name' => 'Patient Types',
        'view_item' => 'View Type',
        'popular_items' => 'Popular Type',
        'separate_items_with_commas' => 'Separate types with commas',
        'add_or_remove_items' => 'Add or remove types',
        'choose_from_most_used' => 'Choose from the most used types',
        'not_found' => 'No types found',
        'parent_item' => 'Parent Type',
        'parent_item_colon' => 'Parent Type:',
        'no_terms' => 'No Patient Types',
        'items_list' => 'Patient types list',
        'items_list_navigation' => 'Patient types list navigation',
    ];
    $rewrite = [
        'slug' => 'patient_type',
        'with_front' => true,
        'hierarchical' => true,
    ];
    $capabilities = [
        'manage_terms' => 'manage_options',
        'edit_terms' => 'manage_options',
        'delete_terms' => 'manage_options',
        'assign_terms' => 'edit_physicians',
    ];
    $args = [
        'labels' => $labels,
        // 'description' => '',
        'public' => true,
        // 'publicly_queryable' => '',
        'hierarchical' => true,
        'show_ui' => true, // Set as true to add and edit terms in the back end
        // 'show_in_menu' => '',
        'show_in_nav_menus' => false,
        'show_in_rest' => true,
        'rest_base' => 'patient_type',
        // 'rest_namespace' => '',
        'rest_controller_class' => 'WP_REST_Terms_Controller',
        'show_tagcloud' => false,
        'show_in_quick_edit' => false,
        'show_admin_column' => false,
        'meta_box_cb' => false, // Set as false to hide meta box in the back end
        // 'meta_box_sanitize_cb' => '',
        'capabilities' => $capabilities,
        'rewrite' => $rewrite,
    ];
    register_taxonomy('patient_type', ['location', 'provider'], $args);

}

// Clinical Specializations

/**
 * Expected taxonomy items include the items from the Health Care Provider Taxonomy
 * code set.
 */
function create_clinical_title_taxonomy(): void
{

    $labels = [
        'name' => 'Clinical Specializations',
        'singular_name' => 'Clinical Specialization',
        'search_items' => 'Search Specializations',
        'all_items' => 'All Specializations',
        'edit_item' => 'Edit Specialization',
        'update_item' => 'Update Specialization',
        'add_new_item' => 'Add New Specialization',
        'new_item_name' => 'New Specialization',
        'menu_name' => 'Clinical Specializations',
        'view_item' => 'View Specialization',
        'popular_items' => 'Popular Specialization',
        'separate_items_with_commas' => 'Separate Specializations with commas',
        'add_or_remove_items' => 'Add or remove Specializations',
        'choose_from_most_used' => 'Choose from the most used Specializations',
        'not_found' => 'No Specializations found',
        'parent_item' => 'Parent Specialization',
        'parent_item_colon' => 'Parent Specialization:',
        'no_terms' => 'No Clinical Specializations',
        'items_list' => 'Clinical Specializations list',
        'items_list_navigation' => 'Clinical Specializations list navigation',
    ];
    $rewrite = [
        'slug' => 'clinical_title',
        'with_front' => true,
        'hierarchical' => true,
    ];
    $capabilities = [
        'manage_terms' => 'manage_options',
        'edit_terms' => 'manage_options',
        'delete_terms' => 'manage_options',
        'assign_terms' => 'edit_physicians',
    ];
    $args = [
        'labels' => $labels,
        // 'description' => '',
        'public' => true,
        // 'publicly_queryable' => '',
        'hierarchical' => true,
        'show_ui' => true, // Set as true to add and edit terms in the back end
        // 'show_in_menu' => '',
        'show_in_nav_menus' => false,
        'show_in_rest' => true,
        'rest_base' => 'clinical_title',
        // 'rest_namespace' => '',
        'rest_controller_class' => 'WP_REST_Terms_Controller',
        'show_tagcloud' => false,
        'show_in_quick_edit' => false,
        'show_admin_column' => false,
        'meta_box_cb' => false, // Set as false to hide meta box in the back end
        // 'meta_box_sanitize_cb' => '',
        'capabilities' => $capabilities,
        'rewrite' => $rewrite,
    ];
    register_taxonomy('clinical_title', ['provider'], $args);

}

// Clinical Administrative Title

/**
 * Expected taxonomy items:
 *
 *      * "Administrator"
 *      * "Director"
 *      * "Medical Director"
 *      * "Nursing Director"
 */
function create_clinical_admin_title_taxonomy(): void
{

    $labels = [
        'name' => 'Clinical Administrative Titles',
        'singular_name' => 'Clinical Administrative Title',
        'search_items' => 'Search Titles',
        'all_items' => 'All Titles',
        'edit_item' => 'Edit Title',
        'update_item' => 'Update Title',
        'add_new_item' => 'Add New Title',
        'new_item_name' => 'New Title',
        'menu_name' => 'Titles, Clinical Administrative',
        'view_item' => 'View Title',
        'popular_items' => 'Popular Title',
        'separate_items_with_commas' => 'Separate Titles with commas',
        'add_or_remove_items' => 'Add or remove Titles',
        'choose_from_most_used' => 'Choose from the most used Titles',
        'not_found' => 'No Titles found',
        'parent_item' => 'Parent Title',
        'parent_item_colon' => 'Parent Title:',
        'no_terms' => 'No Clinical Administrative Titles',
        'items_list' => 'Clinical Administrative Titles list',
        'items_list_navigation' => 'Clinical Administrative Titles list navigation',
    ];
    $rewrite = [
        'slug' => 'clinical_admin_title',
        'with_front' => true,
        'hierarchical' => true,
    ];
    $capabilities = [
        'manage_terms' => 'manage_options',
        'edit_terms' => 'manage_options',
        'delete_terms' => 'manage_options',
        'assign_terms' => 'edit_physicians',
    ];
    $args = [
        'labels' => $labels,
        // 'description' => '',
        'public' => true,
        // 'publicly_queryable' => '',
        'hierarchical' => true,
        'show_ui' => true, // Set as true to add and edit terms in the back end
        // 'show_in_menu' => '',
        'show_in_nav_menus' => false,
        'show_in_rest' => true,
        'rest_base' => 'clinical_admin_title',
        // 'rest_namespace' => '',
        'rest_controller_class' => 'WP_REST_Terms_Controller',
        'show_tagcloud' => false,
        'show_in_quick_edit' => false,
        'show_admin_column' => false,
        'meta_box_cb' => false, // Set as false to hide meta box in the back end
        // 'meta_box_sanitize_cb' => '',
        'capabilities' => $capabilities,
        'rewrite' => $rewrite,
    ];
    register_taxonomy('clinical_admin_title', ['provider'], $args);

}

// Hospital Affiliations

/**
 * Expected taxonomy items:
 *
 *      * "Arkansas Children's Hospital" (Slug: "ach")
 *      * "Arkansas Children's Northwest" (Slug: "arkansas-childrens-northwest")
 *      * "Arkansas State Hospital" (Slug: "arkansas-state-hospital")
 *      * "Baptist Health Medical Center-Arkadelphia" (Slug: "baptist-health-medical-center_arkadelphia")
 *      * "Baptist Health Medical Center-Conway" (Slug: "baptist-health-medical-center_conway")
 *      * "Baptist Health Medical Center-Heber Springs" (Slug: "baptist-health-medical-center_heber-springs")
 *      * "Baptist Health Medical Center-Hot Spring County" (Slug: "baptist-health-medical-center_hot-spring-county")
 *      * "Baptist Health Medical Center-Little Rock" (Slug: "baptist-health-medical-center_little-rock")
 *      * "Baptist Health Medical Center-North Little Rock" (Slug: "baptist-health-medical-center_north-little-rock")
 *      * "Baptist Health Medical Center-Stuttgart" (Slug: "baptist-health-medical-center_stuttgart")
 *      * "John L. McClellan Memorial Veterans' Hospital" (Slug: "cavhs")
 *      * "UAMS Medical Center" (Slug: "uams")
 */
function create_affiliations_taxonomy(): void
{

    $labels = [
        'name' => 'Hospital Affiliations',
        'singular_name' => 'Hospital Affiliations',
        'search_items' => 'Search Hospital Affiliations',
        'all_items' => 'All Hospital Affiliations',
        'edit_item' => 'Edit Hospital Affiliation',
        'update_item' => 'Update Hospital Affiliation',
        'add_new_item' => 'Add New Hospital Affiliation',
        'new_item_name' => 'New Hospital Affiliation',
        'menu_name' => 'Affiliations, Hospital',
        'view_item' => 'View Hospital Affiliation',
        'popular_items' => 'Popular Hospital Affiliation',
        'separate_items_with_commas' => 'Separate hospital affiliations with commas',
        'add_or_remove_items' => 'Add or remove hospital affiliations',
        'choose_from_most_used' => 'Choose from the most used hospital affiliations',
        'not_found' => 'No hospital affiliations found',
    ];
    $rewrite = [
        'slug' => 'affiliation',
        'with_front' => true,
        'hierarchical' => true,
    ];
    $capabilities = [
        'manage_terms' => 'manage_options',
        'edit_terms' => 'manage_options',
        'delete_terms' => 'manage_options',
        'assign_terms' => 'edit_physicians',
    ];
    $args = [
        'labels' => $labels,
        // 'description' => '',
        'public' => true,
        // 'publicly_queryable' => '',
        'hierarchical' => false,
        'show_ui' => true, // Set as true to add and edit terms in the back end
        // 'show_in_menu' => '',
        'show_in_nav_menus' => false,
        'show_in_rest' => true,
        'rest_base' => 'affiliation',
        // 'rest_namespace' => '',
        'rest_controller_class' => 'WP_REST_Terms_Controller',
        'show_tagcloud' => false,
        'show_in_quick_edit' => false,
        'show_admin_column' => false,
        'meta_box_cb' => false, // Set as false to hide meta box in the back end
        // 'meta_box_sanitize_cb' => '',
        'capabilities' => $capabilities,
        'rewrite' => $rewrite,
    ];
    register_taxonomy('affiliation', ['provider'], $args);

}

// Institute Affiliations

function create_institute_affiliations_taxonomy(): void
{

    $labels = [
        'name' => 'Institute Affiliations',
        'singular_name' => 'Institute Affiliations',
        'search_items' => 'Search Institute Affiliations',
        'all_items' => 'All Institute Affiliations',
        'edit_item' => 'Edit Institute Affiliation',
        'update_item' => 'Update Institute Affiliation',
        'add_new_item' => 'Add New Institute Affiliation',
        'new_item_name' => 'New Institute Affiliation',
        'menu_name' => 'Affiliations, Institute',
        'view_item' => 'View Institute Affiliation',
        'popular_items' => 'Popular Institute Affiliation',
        'separate_items_with_commas' => 'Separate institute affiliations with commas',
        'add_or_remove_items' => 'Add or remove institute affiliations',
        'choose_from_most_used' => 'Choose from the most used institute affiliations',
        'not_found' => 'No institute affiliations found',
    ];
    $rewrite = [
        'slug' => 'institute_affiliation',
        'with_front' => true,
        'hierarchical' => true,
    ];
    $capabilities = [
        'manage_terms' => 'manage_options',
        'edit_terms' => 'manage_options',
        'delete_terms' => 'manage_options',
        'assign_terms' => 'edit_physicians',
    ];
    $args = [
        'labels' => $labels,
        // 'description' => '',
        'public' => true,
        // 'publicly_queryable' => '',
        'hierarchical' => false,
        'show_ui' => true, // Set as true to add and edit terms in the back end
        // 'show_in_menu' => '',
        'show_in_nav_menus' => false,
        'show_in_rest' => true,
        'rest_base' => 'institute_affiliation',
        // 'rest_namespace' => '',
        'rest_controller_class' => 'WP_REST_Terms_Controller',
        'show_tagcloud' => false,
        'show_in_quick_edit' => false,
        'show_admin_column' => false,
        'meta_box_cb' => false, // Set as false to hide meta box in the back end
        // 'meta_box_sanitize_cb' => '',
        'capabilities' => $capabilities,
        'rewrite' => $rewrite,
    ];
    register_taxonomy('institute_affiliation', ['provider'], $args);

}
