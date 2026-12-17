<?php

declare(strict_types=1);

/**
 * The values the parts of the provider profile template share (#1693).
 *
 * templates/single-physicians.php creates one and passes it to each part under
 * templates/single-physicians/ as `$profile`, so each shared value is declared once, here,
 * rather than in a docblock of every part that sets or reads it. A part sets a property where
 * the template set the variable before, so a property holds null until its part has run.
 */
final class UAMSWP_FAD_Provider_Profile
{
    /** @var array<int, mixed>|false|null */
    public $academic_admin_title;

    /** @var array<int, mixed>|false|null */
    public $academic_appointment;

    /** @var string|false|null */
    public $academic_bio;

    /** @var string|false|null */
    public $accept_new;

    /** @var string|false|null */
    public $additional_info;

    /** @var array<int, int|string>|false|null */
    public $affiliation;

    /** @var array<int, int|string>|false|null */
    public $associations;

    /** @var float|int|null */
    public $avg_rating;

    /** @var string|false|null */
    public $bio;

    /** @var string|false|null */
    public $bio_academic;

    /** @var string|false|null */
    public $bio_academic_short;

    /** @var string|false|null */
    public $bio_research;

    /** @var string|false|null */
    public $bio_short;

    /** @var array<int, int|string>|false|null */
    public $boards;

    /** @var array<int, int|string>|false|null */
    public $college_affiliation;

    /** @var int|null */
    public $comment_count;

    /** @var string */
    public $condition_schema;

    /** @var array<int, int|string>|false|null */
    public $conditions_cpt;

    /** @var WP_Query */
    public $conditions_cpt_query;

    /** @var list<int<min, -1>|int<1, max>|non-falsy-string>|false|null */
    public $degrees;

    /** @var string */
    public $docphoto;

    /** @var array<int, mixed>|false|null */
    public $education;

    /** @var 0|string|false|null */
    public $eligible_appt;

    /** @var string|false|null */
    public $excerpt;

    /** @var string */
    public $expertise_primary_name;

    /** @var bool */
    public $expertise_valid;

    /** @var array<int, int|string>|false|null */
    public $expertises;

    /** @var non-falsy-string */
    public $full_name;

    /** @var string */
    public $full_name_attr;

    /** @var bool|null */
    public $hidden;

    /** @var bool */
    public $hide_medical_ontology;

    /** @var int|string */
    public $image_age;

    /** @var int<0, max> */
    public $language_count;

    /** @var string */
    public $language_list;

    /** @var array<int, int|string>|false|null */
    public $languages;

    /** @var int<0, max> */
    public $location_count;

    /** @var string */
    public $location_schema;

    /** @var bool */
    public $location_valid;

    /** @var array<int, int|string>|false|null */
    public $locations;

    /** @var string */
    public $medium_name_attr;

    /** @var float|int|string|false|null */
    public $npi;

    /** @var string|false|null */
    public $office_building;

    /** @var string|false|null */
    public $office_location;

    /** @var array<int, int|string>|false|null */
    public $patients;

    /** @var PressGaneyRatingData|null */
    public $pg_rating_data;

    /** @var ''|bool */
    public $pg_rating_valid;

    /** @var ''|int */
    public $pg_total_comment_count;

    /** @var string|false|null */
    public $physician_clinical_bio;

    /** @var string|false|null */
    public $physician_clinical_focus;

    /** @var string|false|null */
    public $podcast_name;

    /** @var array<int, int|string>|false|null */
    public $position;

    /** @var ''|'Dr.' */
    public $prefix;

    /** @var string */
    public $primary_appointment_city_attr;

    /** @var string */
    public $primary_appointment_title;

    /** @var string */
    public $primary_appointment_title_attr;

    /** @var ''|(literal-string&lowercase-string&non-falsy-string) */
    public $provider_field_classes;

    /** @var string */
    public $provider_occupation_title;

    /** @var string */
    public $provider_occupation_title_attr;

    /** @var 'a'|'an' */
    public $provider_occupation_title_indef_article;

    /** @var array<int, mixed>|false|null */
    public $publications;

    /** @var string|false|null */
    public $pubmed_author_id;

    /** @var string|false|null */
    public $pubmed_author_number;

    /** @var string|false|null */
    public $refer_req;

    /** @var string|false|null */
    public $research_bio;

    /** @var string|false|null */
    public $research_interests;

    /** @var string|false|null */
    public $research_profile;

    /** @var string|false|null */
    public $research_profiles_link;

    /** @var bool */
    public $resident;

    /** @var string */
    public $resident_academic_department_name;

    /** @var string */
    public $resident_academic_name;

    /** @var WP_Query */
    public $resource_query;

    /** @var array<int, int|string>|false|null */
    public $resources;

    /** @var int|null */
    public $review_count;

    /** @var string */
    public $schema_description;

    /** @var string|false|null */
    public $second_opinion;

    /** @var int|string|false|null */
    public $service_line;

    /** @var non-falsy-string */
    public $short_name;

    /** @var non-falsy-string */
    public $short_name_possessive;

    /** @var bool */
    public $show_academic_section;

    /** @var bool */
    public $show_aoe_section;

    /** @var bool */
    public $show_appointment_section;

    /** @var bool */
    public $show_clinical_bio_section;

    /** @var bool */
    public $show_conditions_section;

    /** @var bool */
    public $show_jump_links_section;

    /** @var bool */
    public $show_locations_section;

    /** @var bool */
    public $show_podcast_section;

    /** @var bool */
    public $show_ratings_section;

    /** @var bool */
    public $show_related_resource_section;

    /** @var bool */
    public $show_research_section;

    /** @var bool */
    public $show_treatments_section;

    /** @var string */
    public $sort_name_param_value;

    /** @var string */
    public $treatment_schema;

    /** @var array<int, int|string>|false|null */
    public $treatments_cpt;

    /** @var WP_Query */
    public $treatments_cpt_query;

    /** @var string|false|null */
    public $video;
}
