<?php

declare(strict_types=1);

// Taxonomies: Languages, Academic Position, College, Schools, Residency Years, Academic Departments, Boards, Certifying Bodies, Associations, Education and Portals. Loaded by class.fad-custom-post.php.

// Languages

/**
 * Expected taxonomy items:
 *
 *      * "English"
 */
function create_languages_taxonomy(): void
{

    $labels = [
        'name' => 'Languages',
        'singular_name' => 'Languages',
        'search_items' => 'Search Languages',
        'all_items' => 'All Languages',
        'edit_item' => 'Edit Language',
        'update_item' => 'Update Language',
        'add_new_item' => 'Add New Language',
        'new_item_name' => 'New Language',
        'menu_name' => 'Languages',
        'view_item' => 'View Language',
        'popular_items' => 'Popular Language',
        'separate_items_with_commas' => 'Separate languages with commas',
        'add_or_remove_items' => 'Add or remove languages',
        'choose_from_most_used' => 'Choose from the most used languages',
        'not_found' => 'No languages found',
    ];
    $rewrite = [
        'slug' => 'language',
        'with_front' => true,
        'hierarchical' => false,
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
        'rest_base' => 'language',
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
    register_taxonomy('language', ['location', 'provider'], $args);

}

// Medical Terms

// function create_medical_terms_taxonomy() {
//
// 	$labels = array(
// 		'name' => 'Medical Terms',
// 		'singular_name' => 'Medical Term',
// 		'menu_name' => 'Medical Terms',
// 		'all_items' => 'All Terms',
// 		'parent_item' => 'Parent Term',
// 		'parent_item_colon' => 'Parent Term:',
// 		'new_item_name' => 'New Term',
// 		'add_new_item' => 'Add New Term',
// 		'edit_item' => 'Edit Term',
// 		'update_item' => 'Update Term',
// 		'view_item' => 'View Term',
// 		'separate_items_with_commas' => 'Separate terms with commas',
// 		'add_or_remove_items' => 'Add or remove terms',
// 		'choose_from_most_used' => 'Choose from the most used',
// 		'popular_items' => 'Popular Terms',
// 		'search_items' => 'Search Terms',
// 		'not_found' => 'Not Found',
// 		'no_terms' => 'No Terms',
// 		'items_list' => 'Terms list',
// 		'items_list_navigation' => 'Terms list navigation',
// 	);
// 	$rewrite = array(
// 		'slug' => 'medical-term',
// 		'with_front' => true,
// 		'hierarchical' => false,
// 	);
// 	$capabilities = array(
// 		'manage_terms' => 'manage_options',
// 		'edit_terms' => 'manage_options',
// 		'delete_terms' => 'manage_options',
// 		'assign_terms' => 'edit_physicians',
// 	);
// 	$args = array(
// 		'labels' => $labels,
// 		// 'description' => '',
// 		'public' => true,
// 		// 'publicly_queryable' => '',
// 		'hierarchical' => true,
// 		'show_ui' => true, // Set as true to add and edit terms in the back end
// 		// 'show_in_menu' => '',
// 		'show_in_nav_menus' => false,
// 		// 'show_in_rest' => '',
// 		// 'rest_base' => '',
// 		// 'rest_namespace' => '',
// 		// 'rest_controller_class' => '',
// 		'show_tagcloud' => false,
// 		// 'show_in_quick_edit' => '',
// 		'show_admin_column' => false,
// 		'meta_box_cb' => false, // Set as false to hide meta box in the back end
// 		// 'meta_box_sanitize_cb' => '',
// 		'capabilities' => $capabilities,
// 		'rewrite' => $rewrite,
// 	);
// 	register_taxonomy( 'medical_term', array( 'provider' ), $args );
//
// }

// Academic Position Types

/**
 * Expected taxonomy items:
 *
 *      * "Administration"
 *      * "Faculty"
 *      * "Leadership"
 *      * "Staff"
 */
function create_academic_position_taxonomy(): void
{

    $labels = [
        'name' => 'Position Types',
        'singular_name' => 'Position Type',
        'menu_name' => 'Position Types, Academic',
        'all_items' => 'All Position Types',
        'parent_item' => 'Parent Position Type',
        'parent_item_colon' => 'Parent Position Type:',
        'new_item_name' => 'New Position Type',
        'add_new_item' => 'Add New Position Type',
        'edit_item' => 'Edit Position Type',
        'update_item' => 'Update Position Type',
        'view_item' => 'View Position Type',
        'separate_items_with_commas' => 'Separate position types with commas',
        'add_or_remove_items' => 'Add or remove position types',
        'choose_from_most_used' => 'Choose from the most used',
        'popular_items' => 'Popular Position Types',
        'search_items' => 'Search Position Types',
        'not_found' => 'Not Found',
        'no_terms' => 'No Position Types',
        'items_list' => 'Position Types list',
        'items_list_navigation' => 'Position Types list navigation',
    ];
    $rewrite = [
        'slug' => 'academic-position',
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
        // 'show_in_rest' => '',
        // 'rest_base' => '',
        // 'rest_namespace' => '',
        // 'rest_controller_class' => '',
        'show_tagcloud' => false,
        'show_in_quick_edit' => false,
        'show_admin_column' => false,
        'meta_box_cb' => false, // Set as false to hide meta box in the back end
        // 'meta_box_sanitize_cb' => '',
        'capabilities' => $capabilities,
        'rewrite' => $rewrite,
    ];
    register_taxonomy('academic_position', ['provider'], $args);

}

// UAMS Colleges

/**
 * Expected taxonomy items:
 *
 *      * "College of Health Professions" (slug: "health-professions")
 *      * "College of Medicine" (slug: "medicine")
 *      * "College of Nursing" (slug: "nursing")
 *      * "College of Pharmacy" (slug: "pharmacy")
 *      * "College of Public Health" (slug: "public-health")
 *      * "Graduate School" (slug: "graduate")
 */
function create_academic_college_taxonomy(): void
{

    $labels = [
        'name' => 'UAMS Colleges',
        'singular_name' => 'UAMS College',
        'menu_name' => 'Colleges, UAMS',
        'all_items' => 'All UAMS colleges',
        'parent_item' => 'Parent UAMS college',
        'parent_item_colon' => 'Parent college:',
        'new_item_name' => 'New UAMS college',
        'add_new_item' => 'Add New UAMS College',
        'edit_item' => 'Edit UAMS college',
        'update_item' => 'Update UAMS college',
        'view_item' => 'View UAMS college',
        'separate_items_with_commas' => 'Separate UAMS colleges with commas',
        'add_or_remove_items' => 'Add or remove UAMS colleges',
        'choose_from_most_used' => 'Choose from the most used',
        'popular_items' => 'Popular UAMS colleges',
        'search_items' => 'Search UAMS colleges',
        'not_found' => 'Not Found',
        'no_terms' => 'No UAMS colleges',
        'items_list' => 'UAMS colleges list',
        'items_list_navigation' => 'UAMS colleges list navigation',
    ];
    $rewrite = [
        'slug' => 'college',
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
        // 'show_in_rest' => '',
        // 'rest_base' => '',
        // 'rest_namespace' => '',
        // 'rest_controller_class' => '',
        'show_tagcloud' => false,
        'show_in_quick_edit' => false,
        'show_admin_column' => false,
        'meta_box_cb' => false, // Set as false to hide meta box in the back end
        // 'meta_box_sanitize_cb' => '',
        'capabilities' => $capabilities,
        'rewrite' => $rewrite,
    ];
    register_taxonomy('academic_college', ['provider'], $args);

}

// Education and Training Organizations

function create_schools_taxonomy(): void
{

    $labels = [
        'name' => 'Education and Training Organizations',
        'singular_name' => 'Education and Training Organization',
        'menu_name' => 'Education and Training Organizations',
        'all_items' => 'All Education and Training Organizations',
        'parent_item' => 'Parent Education and Training Organization',
        'parent_item_colon' => 'Parent Education and Training Organization:',
        'new_item_name' => 'New Education and Training Organization',
        'add_new_item' => 'Add New Education and Training Organization',
        'edit_item' => 'Edit Education and Training Organization',
        'update_item' => 'Update Education and Training Organization',
        'view_item' => 'View Education and Training Organization',
        'separate_items_with_commas' => 'Separate Education and Training Organization with commas',
        'add_or_remove_items' => 'Add or remove Education and Training Organizations',
        'choose_from_most_used' => 'Choose from the most used',
        'popular_items' => 'Popular Education and Training Organizations',
        'search_items' => 'Search Education and Training Organizations',
        'not_found' => 'Not Found',
        'no_terms' => 'No Education and Training Organizations',
        'items_list' => 'Education and Training Organizations list',
        'items_list_navigation' => 'Education and Training Organizations list navigation',
    ];
    $rewrite = [
        'slug' => 'school',
        'with_front' => false,
        'hierarchical' => false,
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
        // 'show_in_rest' => '',
        // 'rest_base' => '',
        // 'rest_namespace' => '',
        // 'rest_controller_class' => '',
        'show_tagcloud' => false,
        'show_in_quick_edit' => false,
        'show_admin_column' => false,
        'meta_box_cb' => false, // Set as false to hide meta box in the back end
        // 'meta_box_sanitize_cb' => '',
        'capabilities' => $capabilities,
        'rewrite' => $rewrite,
    ];
    register_taxonomy('school', ['provider'], $args);

}

// Residency Years

function create_residency_years_taxonomy(): void
{

    $labels = [
        'name' => 'Residency Years',
        'singular_name' => 'Residency Year',
        'menu_name' => 'Residency Years',
        'all_items' => 'All Residency Years',
        'parent_item' => 'Parent Residency Year',
        'parent_item_colon' => 'Parent Residency Year:',
        'new_item_name' => 'New Residency Year',
        'add_new_item' => 'Add New Residency Year',
        'edit_item' => 'Edit Residency Year',
        'update_item' => 'Update Residency Year',
        'view_item' => 'View Residency Year',
        'separate_items_with_commas' => 'Separate residency year with commas',
        'add_or_remove_items' => 'Add or remove residency years',
        'choose_from_most_used' => 'Choose from the most used',
        'popular_items' => 'Popular Residency Year',
        'search_items' => 'Search Residency Year',
        'not_found' => 'Not Found',
        'no_terms' => 'No Residency Year',
        'items_list' => 'Residency Year list',
        'items_list_navigation' => 'Residency Year list navigation',
    ];
    $rewrite = [
        'slug' => 'residency_year',
        'with_front' => false,
        'hierarchical' => false,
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
        // 'show_in_rest' => '',
        // 'rest_base' => '',
        // 'rest_namespace' => '',
        // 'rest_controller_class' => '',
        'show_tagcloud' => false,
        'show_in_quick_edit' => false,
        'show_admin_column' => false,
        'meta_box_cb' => false, // Set as false to hide meta box in the back end
        // 'meta_box_sanitize_cb' => '',
        'capabilities' => $capabilities,
        'rewrite' => $rewrite,
    ];
    register_taxonomy('residency_year', ['provider'], $args);

}

// Academic Departments

function create_academic_departments_taxonomy(): void
{

    $labels = [
        'name' => 'Academic Departments',
        'singular_name' => 'Academic Departments',
        'search_items' => 'Search Departments',
        'all_items' => 'All Departments',
        'edit_item' => 'Edit Department',
        'update_item' => 'Update Department',
        'add_new_item' => 'Add New Department',
        'new_item_name' => 'New Department',
        'menu_name' => 'Departments, Academic',
        'view_item' => 'View Department',
        'popular_items' => 'Popular Department',
        'separate_items_with_commas' => 'Separate departments with commas',
        'add_or_remove_items' => 'Add or remove departments',
        'choose_from_most_used' => 'Choose from the most used departments',
        'not_found' => 'No departments found',
        'parent_item' => 'Parent Department',
        'parent_item_colon' => 'Parent Department:',
    ];
    $rewrite = [
        'slug' => 'academic_department',
        'with_front' => false,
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
        // 'show_in_rest' => '',
        // 'rest_base' => '',
        // 'rest_namespace' => '',
        // 'rest_controller_class' => '',
        'show_tagcloud' => false,
        'show_in_quick_edit' => false,
        'show_admin_column' => false,
        'meta_box_cb' => false, // Set as false to hide meta box in the back end
        // 'meta_box_sanitize_cb' => '',
        'capabilities' => $capabilities,
        'rewrite' => $rewrite,
    ];
    register_taxonomy('academic_department', ['provider'], $args);

}

// Specialty and Subspecialty Certificates

function create_boards_taxonomy(): void
{

    $labels = [
        'name' => 'Specialty and Subspecialty Certificates',
        'singular_name' => 'Specialty or Subspecialty Certificate',
        'search_items' => 'Search Specialty and Subspecialty Certificates',
        'all_items' => 'All Specialty and Subspecialty Certificates',
        'edit_item' => 'Edit Specialty or Subspecialty Certificate',
        'update_item' => 'Update Specialty or Subspecialty Certificate',
        'add_new_item' => 'Add New Specialty or Subspecialty Certificate',
        'new_item_name' => 'New Specialty or Subspecialty Certificate',
        'menu_name' => 'Certification — Specialty and Subspecialty Certificates',
        'view_item' => 'View Specialty or Subspecialty Certificate',
        'popular_items' => 'Popular Specialty and Subspecialty Certificates',
        'separate_items_with_commas' => 'Separate Specialty and Subspecialty Certificates with commas',
        'add_or_remove_items' => 'Add or remove Specialty and Subspecialty Certificates',
        'choose_from_most_used' => 'Choose from the most used Specialty and Subspecialty Certificates',
        'not_found' => 'No Specialty and Subspecialty Certificates found',
    ];
    $rewrite = [
        'slug' => 'board',
        'with_front' => false,
        'hierarchical' => false,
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
        // 'show_in_rest' => '',
        // 'rest_base' => '',
        // 'rest_namespace' => '',
        // 'rest_controller_class' => '',
        'show_tagcloud' => false,
        'show_in_quick_edit' => false,
        'show_admin_column' => false,
        'meta_box_cb' => false, // Set as false to hide meta box in the back end
        // 'meta_box_sanitize_cb' => '',
        'capabilities' => $capabilities,
        'rewrite' => $rewrite,
    ];
    register_taxonomy('board', ['provider'], $args);

}

// Certifying Bodies

function create_certifying_body_taxonomy(): void
{

    $labels = [
        'name' => 'Certifying Bodies',
        'singular_name' => 'Certifying Body',
        'search_items' => 'Search Certifying Bodies',
        'all_items' => 'All Certifying Bodies',
        'edit_item' => 'Edit Certifying Body',
        'update_item' => 'Update Certifying Body',
        'add_new_item' => 'Add New Certifying Body',
        'new_item_name' => 'New Certifying Body',
        'menu_name' => 'Certification — Certifying Bodies',
        'view_item' => 'View Certifying Body',
        'popular_items' => 'Popular Certifying Bodies',
        'separate_items_with_commas' => 'Separate Certifying Bodies With Commas',
        'add_or_remove_items' => 'Add or Remove Certifying Bodies',
        'choose_from_most_used' => 'Choose From the Most Used Certifying Bodies',
        'not_found' => 'No Certifying Bodies Found',
    ];
    $rewrite = [
        'slug' => 'certifying_body',
        'with_front' => false,
        'hierarchical' => false,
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
        // 'show_in_rest' => '',
        // 'rest_base' => '',
        // 'rest_namespace' => '',
        // 'rest_controller_class' => '',
        'show_tagcloud' => false,
        'show_in_quick_edit' => false,
        'show_admin_column' => false,
        'meta_box_cb' => false, // Set as false to hide meta box in the back end
        // 'meta_box_sanitize_cb' => '',
        'capabilities' => $capabilities,
        'rewrite' => $rewrite,
    ];
    register_taxonomy('certifying_body', ['provider'], $args);

}

// Health Care Professional Associations

function create_associations_taxonomy(): void
{

    $labels = [
        'name' => 'Health Care Professional Associations',
        'singular_name' => 'Health Care Professional Association',
        'search_items' => 'Search Associations',
        'all_items' => 'All Associations',
        'edit_item' => 'Edit Association',
        'update_item' => 'Update Association',
        'add_new_item' => 'Add New Association',
        'new_item_name' => 'New Association',
        'menu_name' => 'Associations, Professional',
        'view_item' => 'View Association',
        'popular_items' => 'Popular Associations',
        'separate_items_with_commas' => 'Separate associations with commas',
        'add_or_remove_items' => 'Add or remove associations',
        'choose_from_most_used' => 'Choose from the most used associations',
        'not_found' => 'No associations found',
    ];
    $rewrite = [
        'slug' => 'association',
        'with_front' => false,
        'hierarchical' => false,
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
        // 'show_in_rest' => '',
        // 'rest_base' => '',
        // 'rest_namespace' => '',
        // 'rest_controller_class' => '',
        'show_tagcloud' => false,
        'show_in_quick_edit' => false,
        'show_admin_column' => false,
        'meta_box_cb' => false, // Set as false to hide meta box in the back end
        // 'meta_box_sanitize_cb' => '',
        'capabilities' => $capabilities,
        'rewrite' => $rewrite,
    ];
    register_taxonomy('association', ['provider'], $args);

}

// Education and Training Types

/**
 * Expected taxonomy items:
 *
 *      * "Chief Residency"
 *      * "Externship"
 *      * "Fellowship"
 *      * "Internship"
 *      * "Medical School"
 *      * "Postdoctoral Fellowship"
 *      * "Postgraduate Education"
 *      * "Residency"
 *      * "Undergraduate Education"
 */
function create_education_taxonomy(): void
{

    $labels = [
        'name' => 'Education and Training Types',
        'singular_name' => 'Education and Training Type',
        'menu_name' => 'Education and Training Types',
        'all_items' => 'All Education and Training Types',
        'parent_item' => 'Parent Education and Training Type',
        'parent_item_colon' => 'Parent Education and Training Type:',
        'new_item_name' => 'New Education and Training Type',
        'add_new_item' => 'Add New Education and Training Type',
        'edit_item' => 'Edit Education and Training Type',
        'update_item' => 'Update Education and Training Type',
        'view_item' => 'View Education and Training Type',
        'separate_items_with_commas' => 'Separate Education and Training Type with commas',
        'add_or_remove_items' => 'Add or remove Education and Training Types',
        'choose_from_most_used' => 'Choose from the most used',
        'popular_items' => 'Popular Education and Training Types',
        'search_items' => 'Search Education and Training Types',
        'not_found' => 'Not Found',
        'no_terms' => 'No Education and Training Types',
        'items_list' => 'Education and Training Types list',
        'items_list_navigation' => 'Education and Training Types list navigation',
    ];
    $rewrite = [
        'slug' => 'educationtype',
        'with_front' => false,
        'hierarchical' => false,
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
        // 'show_in_rest' => '',
        // 'rest_base' => '',
        // 'rest_namespace' => '',
        // 'rest_controller_class' => '',
        'show_tagcloud' => false,
        'show_in_quick_edit' => false,
        'show_admin_column' => false,
        'meta_box_cb' => false, // Set as false to hide meta box in the back end
        // 'meta_box_sanitize_cb' => '',
        'capabilities' => $capabilities,
        'rewrite' => $rewrite,
    ];
    register_taxonomy('educationtype', ['provider'], $args);

}

// Patient Portals

/**
 * Expected taxonomy items:
 *
 *      * "Arkansas Children's MyChart" (Slug: "ach-mychart")
 *      * "Baptist Health MyChart" (Slug: "baptist-health-mychart")
 *      * "My HealtheVet" (Slug: "my-healthevet")
 *      * "MyPortal" (Slug: "fmc-patient-portal")
 *      * "None" (Slug: "_none")
 *      * "UAMS Health MyChart" (Slug: "uams-mychart")
 */
function create_portal_taxonomy(): void
{

    $labels = [
        'name' => 'Portals',
        'singular_name' => 'Portal',
        'search_items' => 'Search Portals',
        'all_items' => 'All Portals',
        'edit_item' => 'Edit Portal',
        'update_item' => 'Update Portal',
        'add_new_item' => 'Add New Portal',
        'new_item_name' => 'New Portal',
        'menu_name' => 'Portals',
        'view_item' => 'View Portal',
        'popular_items' => 'Popular Portal',
        'separate_items_with_commas' => 'Separate portals with commas',
        'add_or_remove_items' => 'Add or remove portals',
        'choose_from_most_used' => 'Choose from the most used portals',
        'not_found' => 'No portals found',
        'parent_item' => 'Parent Portal',
        'parent_item_colon' => 'Parent Portal:',
        'no_terms' => 'No Portals',
        'items_list' => 'Portals list',
        'items_list_navigation' => 'Portals list navigation',
    ];
    $rewrite = [
        'slug' => 'portal',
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
        'rest_base' => 'portal',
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
    register_taxonomy('portal', ['location', 'provider'], $args);

}
