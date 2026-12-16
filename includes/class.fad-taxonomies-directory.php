<?php

declare(strict_types=1);

// Taxonomies: Academic Titles, Academic Administrative Titles, Recognitions, Regions, Location Types, the two Business Profile categories, Buildings, Parking and the two Brand Organizations. Loaded by class.fad-custom-post.php.

// Faculty Titles

/**
 * Expected taxonomy items:
 *
 *      * "Professor"
 *            * "Adjunct Professor"
 *      * "Associate Professor"
 *            * "Adjunct Associate Professor"
 *      * "Assistant Professor"
 *            * "Adjunct Assistant Professor"
 *      * "Instructor"
 *            * "Adjunct Instructor"
 */
function create_academic_title_taxonomy(): void
{

    $labels = [
        'name' => 'Faculty Titles',
        'singular_name' => 'Faculty Title',
        'search_items' => 'Search Titles',
        'all_items' => 'All Titles',
        'edit_item' => 'Edit Title',
        'update_item' => 'Update Title',
        'add_new_item' => 'Add New Title',
        'new_item_name' => 'New Title',
        'menu_name' => 'Titles, Faculty',
        'view_item' => 'View Title',
        'popular_items' => 'Popular Title',
        'separate_items_with_commas' => 'Separate Titles with commas',
        'add_or_remove_items' => 'Add or remove Titles',
        'choose_from_most_used' => 'Choose from the most used Titles',
        'not_found' => 'No Titles found',
        'parent_item' => 'Parent Title',
        'parent_item_colon' => 'Parent Title:',
        'no_terms' => 'No Faculty Titles',
        'items_list' => 'Faculty Titles list',
        'items_list_navigation' => 'Faculty Titles list navigation',
    ];
    $rewrite = [
        'slug' => 'academic_title',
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
        'rest_base' => 'academic_title',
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
    register_taxonomy('academic_title', ['provider'], $args);

}

// Academic Administrative Titles

/**
 * Expected taxonomy items:
 *
 *      * "Dean"
 *      * "Associate Dean"
 *      * "Assistant Dean"
 *      * "Department Chair"
 *      * "Department Vice Chair"
 *      * "Department Associate Vice Chair"
 *      * "Department Assistant Vice Chair"
 *      * "Director of Clinical Education"
 *      * "Associate Director of Clinical Education"
 *      * "Assistant Director of Clinical Education"
 *      * "Division Chief"
 *      * "Fellowship Program Director"
 *      * "Fellowship Program Associate Director"
 *      * "Fellowship Program Assistant Director"
 *      * "Residency Program Director"
 *      * "Residency Program Associate Director"
 *      * "Residency Program Assistant Director"
 *      * "Medical Student Clerkship Director"
 *      * "Medical Student Clerkship Co-Director"
 */
function create_academic_admin_title_taxonomy(): void
{

    $labels = [
        'name' => 'Academic Administrative Titles',
        'singular_name' => 'Academic Administrative Title',
        'search_items' => 'Search Titles',
        'all_items' => 'All Titles',
        'edit_item' => 'Edit Title',
        'update_item' => 'Update Title',
        'add_new_item' => 'Add New Title',
        'new_item_name' => 'New Title',
        'menu_name' => 'Titles, Academic Administrative',
        'view_item' => 'View Title',
        'popular_items' => 'Popular Title',
        'separate_items_with_commas' => 'Separate Titles with commas',
        'add_or_remove_items' => 'Add or remove Titles',
        'choose_from_most_used' => 'Choose from the most used Titles',
        'not_found' => 'No Titles found',
        'parent_item' => 'Parent Title',
        'parent_item_colon' => 'Parent Title:',
        'no_terms' => 'No Academic Administrative Titles',
        'items_list' => 'Academic Administrative Titles list',
        'items_list_navigation' => 'Academic Administrative Titles list navigation',
    ];
    $rewrite = [
        'slug' => 'academic_admin_title',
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
        'rest_base' => 'academic_admin_title',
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
    register_taxonomy('academic_admin_title', ['provider'], $args);

}

// Recognition Lists

/**
 * Expected taxonomy items:
 *
 *      * "Best Doctors in America 20XX"
 *      * "AY Magazine Best Healthcare Professionals 20XX"
 *      * "Castle Connolly Top Doctors 20XX"
 *      * "Soirée Top Docs 20XX"
 */
function create_recognition_taxonomy(): void
{

    $labels = [
        'name' => 'Recognition Lists',
        'singular_name' => 'Recognition List',
        'menu_name' => 'Recognition Lists',
        'all_items' => 'All Recognitions',
        'parent_item' => 'Parent Recognition',
        'parent_item_colon' => 'Parent Recognition:',
        'new_item_name' => 'New Recognition',
        'add_new_item' => 'Add New Recognition',
        'edit_item' => 'Edit Recognition',
        'update_item' => 'Update Recognition',
        'view_item' => 'View Recognition',
        'separate_items_with_commas' => 'Separate recognitions with commas',
        'add_or_remove_items' => 'Add or remove recognitions',
        'choose_from_most_used' => 'Choose from the most used',
        'popular_items' => 'Popular Recognitions',
        'search_items' => 'Search Recognitions',
        'not_found' => 'Not Found',
        'no_terms' => 'No Recognitions',
        'items_list' => 'Recognitions list',
        'items_list_navigation' => 'Recognitions list navigation',
    ];
    $rewrite = [
        'slug' => 'recognition',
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
    register_taxonomy('recognition', ['provider'], $args);

}

// Regions

/**
 * Expected taxonomy items:
 *
 *      * "Central Arkansas"
 *      * "Northeast Arkansas"
 *      * "Northwest Arkansas"
 *      * "Southeast Arkansas"
 *      * "Southwest Arkansas"
 */
function create_region_taxonomy(): void
{

    $labels = [
        'name' => 'Regions',
        'singular_name' => 'Region',
        'menu_name' => 'Regions',
        'all_items' => 'All Regions',
        'parent_item' => 'Parent Region',
        'parent_item_colon' => 'Parent Region:',
        'new_item_name' => 'New Region',
        'add_new_item' => 'Add New Region',
        'edit_item' => 'Edit Region',
        'update_item' => 'Update Region',
        'view_item' => 'View Region',
        'separate_items_with_commas' => 'Separate Regions with commas',
        'add_or_remove_items' => 'Add or remove Regions',
        'choose_from_most_used' => 'Choose from the most used',
        'popular_items' => 'Popular Regions',
        'search_items' => 'Search Regions',
        'not_found' => 'Not Found',
        'no_terms' => 'No Regions',
        'items_list' => 'Regions list',
        'items_list_navigation' => 'Regions list navigation',
    ];
    $rewrite = [
        'slug' => 'region',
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
    register_taxonomy('region', ['location'], $args);

}

// Types of Locations

/**
 * Expected taxonomy items:
 *
 *      * "COVID-19 Testing"
 *      * "COVID-19 Vaccines"
 *      * "Emergency Room"
 *      * "Hospital"
 *      * "Imaging"
 *      * "Inpatient Unit"
 *      * "Laboratory"
 *      * "Outpatient Clinic"
 *      * "Pediatric Care"
 *      * "Pharmacy"
 *      * "Primary Care"
 *      * "Specialty Care"
 */
function create_location_type_taxonomy(): void
{

    $labels = [
        'name' => 'Location Types',
        'singular_name' => 'Location Type',
        'menu_name' => 'Types of Locations',
        'all_items' => 'All Location Types',
        'parent_item' => 'Parent Location Type',
        'parent_item_colon' => 'Parent Location Type:',
        'new_item_name' => 'New Location Type',
        'add_new_item' => 'Add New Location Type',
        'edit_item' => 'Edit Location Type',
        'update_item' => 'Update Location Type',
        'view_item' => 'View Location Type',
        'separate_items_with_commas' => 'Separate Location Types with commas',
        'add_or_remove_items' => 'Add or remove Location Types',
        'choose_from_most_used' => 'Choose from the most used',
        'popular_items' => 'Popular Location Types',
        'search_items' => 'Search Location Types',
        'not_found' => 'Not Found',
        'no_terms' => 'No Location Types',
        'items_list' => 'Location Types list',
        'items_list_navigation' => 'Location Types list navigation',
    ];
    $rewrite = [
        'slug' => 'location_type',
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
        'show_in_quick_edit' => true,
        'show_admin_column' => false,
        'meta_box_cb' => false, // Set as false to hide meta box in the back end
        // 'meta_box_sanitize_cb' => '',
        'capabilities' => $capabilities,
        'rewrite' => $rewrite,
    ];
    register_taxonomy('location_type', ['location'], $args);

}

// Google Business Profile Categories for Providers

function create_gmb_cat_provider_taxonomy(): void
{

    $labels = [
        'name' => 'Google Business Profile Categories for Providers',
        'singular_name' => 'Google Business Profile Category for Providers',
        'menu_name' => 'Google Business Profile Categories',
        'all_items' => 'All Categories',
        'parent_item' => 'Parent Category',
        'parent_item_colon' => 'Parent Category:',
        'new_item_name' => 'New Category',
        'add_new_item' => 'Add New Category',
        'edit_item' => 'Edit Category',
        'update_item' => 'Update Category',
        'view_item' => 'View Category',
        'separate_items_with_commas' => 'Separate Categories with commas',
        'add_or_remove_items' => 'Add or remove Categories',
        'choose_from_most_used' => 'Choose from the most used',
        'popular_items' => 'Popular Categories',
        'search_items' => 'Search Categories',
        'not_found' => 'Not Found',
        'no_terms' => 'No Categories',
        'items_list' => 'Categories list',
        'items_list_navigation' => 'Categories list navigation',
    ];
    $rewrite = [
        'slug' => 'gmb_cat_provider',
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
        'hierarchical' => true,
        'show_ui' => true, // Set as true to add and edit terms in the back end
        // 'show_in_menu' => '',
        'show_in_nav_menus' => false,
        // 'show_in_rest' => '',
        // 'rest_base' => '',
        // 'rest_namespace' => '',
        // 'rest_controller_class' => '',
        'show_tagcloud' => false,
        'show_in_quick_edit' => true,
        'show_admin_column' => false,
        'meta_box_cb' => false, // Set as false to hide meta box in the back end
        // 'meta_box_sanitize_cb' => '',
        'capabilities' => $capabilities,
        'rewrite' => $rewrite,
    ];
    register_taxonomy('gmb_cat_provider', ['provider'], $args);

}

// Google Business Profile Categories for Locations

function create_gmb_cat_location_taxonomy(): void
{

    $labels = [
        'name' => 'Google Business Profile Categories for Locations',
        'singular_name' => 'Google Business Profile Category for Locations',
        'menu_name' => 'Google Business Profile Categories',
        'all_items' => 'All Categories',
        'parent_item' => 'Parent Category',
        'parent_item_colon' => 'Parent Category:',
        'new_item_name' => 'New Category',
        'add_new_item' => 'Add New Category',
        'edit_item' => 'Edit Category',
        'update_item' => 'Update Category',
        'view_item' => 'View Category',
        'separate_items_with_commas' => 'Separate Categories with commas',
        'add_or_remove_items' => 'Add or remove Categories',
        'choose_from_most_used' => 'Choose from the most used',
        'popular_items' => 'Popular Categories',
        'search_items' => 'Search Categories',
        'not_found' => 'Not Found',
        'no_terms' => 'No Categories',
        'items_list' => 'Categories list',
        'items_list_navigation' => 'Categories list navigation',
    ];
    $rewrite = [
        'slug' => 'gmb_cat_location',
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
        'hierarchical' => true,
        'show_ui' => true, // Set as true to add and edit terms in the back end
        // 'show_in_menu' => '',
        'show_in_nav_menus' => false,
        // 'show_in_rest' => '',
        // 'rest_base' => '',
        // 'rest_namespace' => '',
        // 'rest_controller_class' => '',
        'show_tagcloud' => false,
        'show_in_quick_edit' => true,
        'show_admin_column' => false,
        'meta_box_cb' => false, // Set as false to hide meta box in the back end
        // 'meta_box_sanitize_cb' => '',
        'capabilities' => $capabilities,
        'rewrite' => $rewrite,
    ];
    register_taxonomy('gmb_cat_location', ['location'], $args);

}

// Facilities

/**
 * Expected taxonomy items:
 *
 *      * "None" (Slug: "_none")
 */
function create_building_taxonomy(): void
{

    /**
     * Plugin assumes there is a 'None' taxonomy item with slug '_none'
     */
    $labels = [
        'name' => 'Facilities',
        'singular_name' => 'Facility',
        'menu_name' => 'Facilities',
        'all_items' => 'All Facilities',
        'parent_item' => 'Parent Facility',
        'parent_item_colon' => 'Parent Facility:',
        'new_item_name' => 'New Facility',
        'add_new_item' => 'Add New Facility',
        'edit_item' => 'Edit Facility',
        'update_item' => 'Update Facility',
        'view_item' => 'View Facility',
        'separate_items_with_commas' => 'Separate Facilities with commas',
        'add_or_remove_items' => 'Add or remove Facilities',
        'choose_from_most_used' => 'Choose from the most used',
        'popular_items' => 'Popular Facilities',
        'search_items' => 'Search Facilities',
        'not_found' => 'Not Found',
        'no_terms' => 'No Facilities',
        'items_list' => 'Facilities list',
        'items_list_navigation' => 'Facilities list navigation',
    ];
    $rewrite = [
        'slug' => 'building',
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
    register_taxonomy('building', ['location'], $args);

}

// Parking Facilities

function create_parking_taxonomy(): void
{

    $labels = [
        'name' => 'Parking Facilities',
        'singular_name' => 'Parking Facility',
        'menu_name' => 'Parking Facilities',
        'all_items' => 'All Parking Facilities',
        'parent_item' => 'Parent Parking Facility',
        'parent_item_colon' => 'Parent Parking Facility:',
        'new_item_name' => 'New Parking Facility',
        'add_new_item' => 'Add New Parking Facility',
        'edit_item' => 'Edit Parking Facility',
        'update_item' => 'Update Parking Facility',
        'view_item' => 'View Parking Facility',
        'separate_items_with_commas' => 'Separate Parking Facilities with commas',
        'add_or_remove_items' => 'Add or remove Parking Facilities',
        'choose_from_most_used' => 'Choose from the most used',
        'popular_items' => 'Popular Parking Facilities',
        'search_items' => 'Search Parking Facilities',
        'not_found' => 'Not Found',
        'no_terms' => 'No Parking Facilities',
        'items_list' => 'Parking Facilities list',
        'items_list_navigation' => 'Parking Facilities list navigation',
    ];
    $rewrite = [
        'slug' => 'parking',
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
    register_taxonomy('parking', ['location'], $args);

}

// Brand Organizations — UAMS

/**
 * The taxonomy is intended to define values for organizations like UAMS and
 * UAMS Health.
 *
 * It should be limited to UAMS, UAMS Health, and any other clinical organizations
 * within UAMS.
 *
 * Expected taxonomy items:
 *
 *      * "University of Arkansas for Medical Sciences" (Slug: "uams")
 *             * "UAMS Health" (Slug: "uamshealth")
 */
function create_brand_organization_uams_taxonomy(): void
{

    $labels = [
        'name' => 'UAMS Brand Organizations',
        'singular_name' => 'UAMS Brand Organization',
        'menu_name' => 'Brand Organizations, UAMS',
        'all_items' => 'All UAMS Brand Organizations',
        'parent_item' => 'Parent UAMS Brand Organization',
        'parent_item_colon' => 'Parent UAMS Brand Organization:',
        'new_item_name' => 'New UAMS Brand Organization',
        'add_new_item' => 'Add New UAMS Brand Organization',
        'edit_item' => 'Edit UAMS Brand Organization',
        'update_item' => 'Update UAMS Brand Organization',
        'view_item' => 'View UAMS Brand Organization',
        'separate_items_with_commas' => 'Separate UAMS Brand Organizations With Commas',
        'add_or_remove_items' => 'Add or Remove UAMS Brand Organizations',
        'choose_from_most_used' => 'Choose from the most used',
        'popular_items' => 'Popular UAMS Brand Organizations',
        'search_items' => 'Search UAMS Brand Organizations',
        'not_found' => 'Not Found',
        'no_terms' => 'No UAMS Brand Organizations',
        'items_list' => 'UAMS Brand Organizations List',
        'items_list_navigation' => 'UAMS Brand Organizations List Navigation',
    ];
    $rewrite = [
        'slug' => 'brand_organization_uams',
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
    register_taxonomy('brand_organization_uams', ['location', 'provider'], $args);

}

// Brand Organizations — Third-Party

/**
 * The taxonomy is intended to define values for primary third-party clinical
 * organizations (e.g., Arkansas Children's, Central Arkansas Veterans Healthcare
 * System).
 *
 * It should be limited to third-party organizations at which we have clinical
 * oversight — or within which there are clinical locations at which we have
 * clinical oversight.
 *
 * Prefix slugs for any nested third-party brand organization terms with the
 * top-level term's slug preceded and followed by an underscore.
 *
 * Expected taxonomy items:
 *
 *      * "Arkansas Children's" (Slug: "arkansas-childrens")
 *      * "Arkansas Department of Human Services" (Slug: "dhs")
 *      * "Baptist Health" (Slug: "baptist-health")
 *      * "United States Department of Veterans Affairs" (Slug: "va")
 *             * "Central Arkansas Veterans Healthcare System" (Slug: "_va_cavhs")
 */
function create_brand_organization_taxonomy(): void
{

    $labels = [
        'name' => 'Third-Party Brand Organizations',
        'singular_name' => 'Third-Party Brand Organization',
        'menu_name' => 'Brand Organizations, Third-Party',
        'all_items' => 'All Third-Party Brand Organizations',
        'parent_item' => 'Parent Third-Party Brand Organization',
        'parent_item_colon' => 'Parent Third-Party Brand Organization:',
        'new_item_name' => 'New Third-Party Brand Organization',
        'add_new_item' => 'Add New Third-Party Brand Organization',
        'edit_item' => 'Edit Third-Party Brand Organization',
        'update_item' => 'Update Third-Party Brand Organization',
        'view_item' => 'View Third-Party Brand Organization',
        'separate_items_with_commas' => 'Separate Third-Party Brand Organizations With Commas',
        'add_or_remove_items' => 'Add or Remove Third-Party Brand Organizations',
        'choose_from_most_used' => 'Choose from the most used',
        'popular_items' => 'Popular Third-Party Brand Organizations',
        'search_items' => 'Search Third-Party Brand Organizations',
        'not_found' => 'Not Found',
        'no_terms' => 'No Third-Party Brand Organizations',
        'items_list' => 'Third-Party Brand Organizations List',
        'items_list_navigation' => 'Third-Party Brand Organizations List Navigation',
    ];
    $rewrite = [
        'slug' => 'brand_organization',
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
    register_taxonomy('brand_organization', ['location', 'provider'], $args);

}
