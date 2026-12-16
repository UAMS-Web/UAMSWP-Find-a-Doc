<?php

declare(strict_types=1);

// REST API: the Area of Expertise, Condition and Treatment payloads. Loaded by class.fad-custom-post.php.

// add_action('rest_api_init', 'rest_api_location_meta');

// Areas of Expertise API

/**
 * @param  array{id: int}&array<string, mixed>  $object
 * @return mixed
 */
function get_expertise_meta($object)
{

    $postId = $object['id'];
    $data['expertise_title'] = get_the_title(uamswp_fad_int($postId));
    $data['expertise_link'] = get_permalink(uamswp_fad_int($postId));
    $podcast_name = uamswp_fad_str(get_field('expertise_podcast_name', $postId));

    $data['expertise_podcast'] = '<script type="text/javascript" src="https://radiomd.com/widget/easyXDM.js">
			</script>
			<script type="text/javascript">
				radiomd_embedded_filtered_tag("uams","radiomd-embedded-filtered-tag",303,"'.$podcast_name.'");
			</script>
			<style type="text/css">
				#radiomd-embedded-filtered-tag iframe {
				width: 100%;
				border: none;
			}
			</style>
			<div class="content-width mt-8" id="radiomd-embedded-filtered-tag"></div>';
    // Conditions
    $conditions_cpt = get_field('expertise_conditions_cpt', $postId);
    $condition_list = '';
    $i = 1;

    if ($conditions_cpt) {

        $args = ([
            'post_type' => 'condition',
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
            'posts_per_page' => -1,
            'post__in' => $conditions_cpt,
        ]);
        $condition_cpt_query = new WP_Query($args);

        if (
            $condition_cpt_query->posts
        ) {

            foreach (uamswp_fad_query_posts($condition_cpt_query) as $condition) {

                $data['expertise_conditions'][$condition->ID]['link'] = get_permalink($condition->ID);
                $data['expertise_conditions'][$condition->ID]['title'] = $condition->post_title;
                $data['expertise_conditions'][$condition->ID]['slug'] = $condition->post_name;
                $condition_list .= $condition->post_title;

                if (count($condition_cpt_query->posts) > $i) {

                    $condition_list .= ', ';

                }

                $i++;

            } // endforeach

        } // endif

    }

    $data['expertise_conditions_list'] = $condition_list;
    // Treatments
    $treatments_cpt = get_field('expertise_treatments_cpt', $postId);
    $treatment_list = '';
    $i = 1;

    if ($treatments_cpt) {

        $args = ([
            'post_type' => 'treatment',
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
            'posts_per_page' => -1,
            'post__in' => $treatments_cpt,
        ]);
        $treatment_cpt_query = new WP_Query($args);

        if (
            $treatment_cpt_query->posts
        ) {

            foreach (uamswp_fad_query_posts($treatment_cpt_query) as $treatment) {

                $data['expertise_treatments'][$treatment->ID]['link'] = get_permalink($treatment->ID);
                $data['expertise_treatments'][$treatment->ID]['title'] = $treatment->post_title;
                $data['expertise_treatments'][$treatment->ID]['slug'] = $treatment->post_name;
                $treatment_list .= $treatment->post_title;

                if (count($treatment_cpt_query->posts) > $i) {

                    $treatment_list .= ', ';

                }

                $i++;

            } // endforeach

        } // endif

    }

    $data['expertise_treatments_list'] = $treatment_list;
    // Providers
    $providers = get_field('physician_expertise', $postId);
    $provider_list = '';
    $i = 1;

    if ($providers) {

        $args = ([
            'post_type' => 'provider',
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
            'posts_per_page' => -1,
            'post__in' => $providers,
        ]);
        $provider_query = new WP_Query($args);

        if (
            $provider_query->posts
        ) {

            foreach (uamswp_fad_query_posts($provider_query) as $provider) {

                $data['expertise_provider'][$provider->ID]['link'] = get_permalink($provider->ID);
                $data['expertise_provider'][$provider->ID]['title'] = get_field('physician_full_name', $provider->ID);
                $data['expertise_provider'][$provider->ID]['slug'] = $provider->post_name;
                $provider_list .= uamswp_fad_str(get_field('physician_full_name', $provider->ID));

                if (count($provider_query->posts) > $i) {

                    $provider_list .= ' | ';

                }

                $i++;

            } // endforeach

        } // endif

    }

    $data['expertise_provider_list'] = $provider_list;
    // Locations
    $locations = get_field('location_expertise', $postId);
    $location_list = '';
    $i = 1;

    if ($locations) {

        $args = ([
            'post_type' => 'location',
            'order' => 'ASC',
            'orderby' => 'title',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'post__in' => $locations,
        ]);
        $location_query = new WP_Query($args);

        if (
            $location_query->posts
        ) {

            foreach (uamswp_fad_query_posts($location_query) as $location) {

                $data['expertise_location'][$location->ID]['link'] = get_permalink($location->ID);
                $data['expertise_location'][$location->ID]['title'] = $location->post_title;
                $data['expertise_location'][$location->ID]['slug'] = $location->post_name;
                $location_list .= $location->post_title;

                if (count($location_query->posts) > $i) {

                    $location_list .= ', ';

                }

                $i++;

            } // endforeach

        } // endif

    }

    $data['expertise_location_list'] = $location_list;

    return $data;

}

// add_action('rest_api_init', 'rest_api_expertise_meta');

// Conditions API

/**
 * @param  array{id: int}&array<string, mixed>  $object
 * @return array<mixed>
 */
function get_condition_meta($object): array
{

    $postId = $object['id'];
    // Expertise
    $expertises = get_field('condition_expertise', $postId);
    $expertise_list = '';
    $i = 1;

    if ($expertises) {

        $args = ([
            'post_type' => 'expertise',
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
            'posts_per_page' => -1,
            'post__in' => $expertises,
        ]);
        $expertise_query = new WP_Query($args);

        if (
            $expertise_query->posts
        ) {

            foreach (uamswp_fad_query_posts($expertise_query) as $expertise) {

                $data['condition_expertise'][$expertise->ID]['link'] = get_permalink($expertise->ID);
                $data['condition_expertise'][$expertise->ID]['title'] = $expertise->post_title;
                $data['condition_expertise'][$expertise->ID]['slug'] = $expertise->post_name;
                $expertise_list .= $expertise->post_title;

                if (count($expertise_query->posts) > $i) {

                    $expertise_list .= ', ';

                }

                $i++;

            } // endforeach

        } // endif

    }

    $data['condition_expertise_list'] = $expertise_list;
    // Treatments
    $treatments_cpt = get_field('condition_treatments', $postId);
    $treatment_list = '';
    $i = 1;

    if ($treatments_cpt) {

        $args = ([
            'post_type' => 'treatment',
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
            'posts_per_page' => -1,
            'post__in' => $treatments_cpt,
        ]);
        $treatment_cpt_query = new WP_Query($args);

        if (
            $treatment_cpt_query->posts
        ) {

            foreach (uamswp_fad_query_posts($treatment_cpt_query) as $treatment) {

                $data['condition_treatments'][$treatment->ID]['link'] = get_permalink($treatment->ID);
                $data['condition_treatments'][$treatment->ID]['title'] = $treatment->post_title;
                $data['condition_treatments'][$treatment->ID]['slug'] = $treatment->post_name;
                $treatment_list .= $treatment->post_title;

                if (count($treatment_cpt_query->posts) > $i) {

                    $treatment_list .= ', ';

                }

                $i++;

            } // endforeach

        } // endif

    }

    $data['condition_treatments_list'] = $treatment_list;
    // Providers
    $providers = get_field('condition_physicians', $postId);
    $provider_list = '';
    $i = 1;

    if ($providers) {

        $args = ([
            'post_type' => 'provider',
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
            'posts_per_page' => -1,
            'post__in' => $providers,
        ]);
        $provider_query = new WP_Query($args);

        if (
            $provider_query->posts
        ) {

            foreach (uamswp_fad_query_posts($provider_query) as $provider) {

                $data['condition_provider'][$provider->ID]['link'] = get_permalink($provider->ID);
                $data['condition_provider'][$provider->ID]['title'] = get_field('physician_full_name', $provider->ID);
                $data['condition_provider'][$provider->ID]['slug'] = $provider->post_name;
                $provider_list .= uamswp_fad_str(get_field('physician_full_name', $provider->ID));

                if (count($provider_query->posts) > $i) {

                    $provider_list .= ' | ';

                }

                $i++;

            } // endforeach

        } // endif

    }

    $data['condition_provider_list'] = $provider_list;
    // Locations
    $locations = get_field('condition_locations', $postId);
    $location_list = '';
    $i = 1;

    if ($locations) {

        $args = ([
            'post_type' => 'location',
            'order' => 'ASC',
            'orderby' => 'title',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'post__in' => $locations,
        ]);
        $location_query = new WP_Query($args);

        if (
            $location_query->posts
        ) {

            foreach (uamswp_fad_query_posts($location_query) as $location) {

                $data['condition_location'][$location->ID]['link'] = get_permalink($location->ID);
                $data['condition_location'][$location->ID]['title'] = $location->post_title;
                $data['condition_location'][$location->ID]['slug'] = $location->post_name;
                $location_list .= $location->post_title;

                if (count($location_query->posts) > $i) {

                    $location_list .= ', ';

                }

                $i++;

            } // endforeach

        } // endif

    }

    $data['condition_location_list'] = $location_list;

    return $data;

}

// add_action('rest_api_init', 'rest_api_condition_meta');

// Treatments API

/**
 * @param  array{id: int}&array<string, mixed>  $object
 * @return array<mixed>
 */
function get_treatment_meta($object): array
{

    $postId = $object['id'];
    // Expertise
    $expertises = get_field('treatment_procedure_expertise', $postId);
    $expertise_list = '';
    $i = 1;

    if ($expertises) {

        $args = ([
            'post_type' => 'expertise',
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
            'posts_per_page' => -1,
            'post__in' => $expertises,
        ]);
        $expertise_query = new WP_Query($args);

        if (
            $expertise_query->posts
        ) {

            foreach (uamswp_fad_query_posts($expertise_query) as $expertise) {

                $data['treatment_expertise'][$expertise->ID]['link'] = get_permalink($expertise->ID);
                $data['treatment_expertise'][$expertise->ID]['title'] = $expertise->post_title;
                $data['treatment_expertise'][$expertise->ID]['slug'] = $expertise->post_name;
                $expertise_list .= $expertise->post_title;

                if (count($expertise_query->posts) > $i) {

                    $expertise_list .= ', ';

                }

                $i++;

            } // endforeach

        } // endif

    }

    $data['treatment_expertise_list'] = $expertise_list;
    // Conditions
    $conditions_cpt = get_field('treatment_conditions', $postId);
    $condition_list = '';
    $i = 1;

    if ($conditions_cpt) {

        $args = ([
            'post_type' => 'condition',
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
            'posts_per_page' => -1,
            'post__in' => $conditions_cpt,
        ]);
        $condition_cpt_query = new WP_Query($args);

        if (
            $condition_cpt_query->posts
        ) {

            foreach (uamswp_fad_query_posts($condition_cpt_query) as $condition) {

                $data['treatment_conditions'][$condition->ID]['link'] = get_permalink($condition->ID);
                $data['treatment_conditions'][$condition->ID]['title'] = $condition->post_title;
                $data['treatment_conditions'][$condition->ID]['slug'] = $condition->post_name;
                $condition_list .= $condition->post_title;

                if (count($condition_cpt_query->posts) > $i) {

                    $condition_list .= ', ';

                }

                $i++;

            } // endforeach

        } // endif

    }

    $data['treatment_conditions_list'] = $condition_list;
    // Providers
    $providers = get_field('treatment_procedure_physicians', $postId);
    $provider_list = '';
    $i = 1;

    if ($providers) {

        $args = ([
            'post_type' => 'provider',
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC',
            'posts_per_page' => -1,
            'post__in' => $providers,
        ]);
        $provider_query = new WP_Query($args);

        if (
            $provider_query->posts
        ) {

            foreach (uamswp_fad_query_posts($provider_query) as $provider) {

                $data['treatment_provider'][$provider->ID]['link'] = get_permalink($provider->ID);
                $data['treatment_provider'][$provider->ID]['title'] = get_field('physician_full_name', $provider->ID);
                $data['treatment_provider'][$provider->ID]['slug'] = $provider->post_name;
                $provider_list .= uamswp_fad_str(get_field('physician_full_name', $provider->ID));

                if (count($provider_query->posts) > $i) {

                    $provider_list .= ' | ';

                }

                $i++;

            } // endforeach

        } // endif

    }

    $data['treatment_provider_list'] = $provider_list;
    // Locations
    $locations = get_field('treatment_procedure_locations', $postId);
    $location_list = '';
    $i = 1;

    if ($locations) {

        $args = ([
            'post_type' => 'location',
            'order' => 'ASC',
            'orderby' => 'title',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'post__in' => $locations,
        ]);
        $location_query = new WP_Query($args);

        if (
            $location_query->posts
        ) {

            foreach (uamswp_fad_query_posts($location_query) as $location) {

                $data['treatment_location'][$location->ID]['link'] = get_permalink($location->ID);
                $data['treatment_location'][$location->ID]['title'] = $location->post_title;
                $data['treatment_location'][$location->ID]['slug'] = $location->post_name;
                $location_list .= $location->post_title;

                if (count($location_query->posts) > $i) {

                    $location_list .= ', ';

                }

                $i++;

            } // endforeach

        } // endif

    }

    $data['treatment_location_list'] = $location_list;

    return $data;

}
