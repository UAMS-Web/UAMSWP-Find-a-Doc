<?php

declare(strict_types=1);

// REST API: the Clinical Resource payload and the provider query variables. Loaded by class.fad-custom-post.php.

// Clinical Resources API

/**
 * @param  array{id: int}&array<string, mixed>  $object
 * @return mixed
 */
function get_resource_meta($object)
{

    // Each query is built only when its field has a value, and every read below checks that field first.
    $clinical_resource_query = null;
    $condition_cpt_query = null;
    $treatment_cpt_query = null;
    $provider_query = null;
    $location_query = null;
    $expertise_query = null;
    $postId = $object['id'];
    $resource_image = get_the_post_thumbnail_url(uamswp_fad_int($postId), 'large');
    $resource_type = get_field('clinical_resource_type', $postId);
    $resource_type_value = uamswp_fad_arr($resource_type)['value'];
    $resource_type_label = uamswp_fad_arr($resource_type)['label'];
    // Conditions
    $conditions_cpt = get_field('clinical_resource_conditions', $postId);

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

    }

    // Treatments
    $treatments_cpt = get_field('clinical_resource_treatments', $postId);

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

    }

    // Physicians
    $providers = get_field('clinical_resource_providers', $postId);

    if ($providers) {

        $args = [
            'post_type' => 'provider',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
            'post__in' => $providers,
        ];
        $provider_query = new WP_Query($args);

    }

    // Locations
    $locations = get_field('clinical_resource_locations', $postId);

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

    }

    // Expertise
    $expertises = get_field('clinical_resource_aoe', $postId);

    if ($expertises) {

        $args = ([
            'post_type' => 'expertise',
            'order' => 'ASC',
            'orderby' => 'title',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'post__in' => $expertises,
        ]);
        $expertise_query = new WP_Query($args);

    }

    // Related Resources
    $clinical_resources = get_field('clinical_resource_related', $postId);

    if ($clinical_resources) {

        $args = ([
            'post_type' => 'clinical-resource',
            'order' => 'DESC',
            'orderby' => 'post_date',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'post__in' => $clinical_resources,
        ]);
        $clinical_resource_query = new WP_Query($args);

    }

    $text = get_field('clinical_resource_text', $postId);
    $nci_query = get_field('clinical_resource_text_nci_query', $postId);
    $nci_embed = get_field('clinical_resource_nci_embed', $postId);

    $infographic = get_field('clinical_resource_infographic', $postId);
    $infographic_descr = get_field('clinical_resource_infographic_descr', $postId);
    $infographic_transcript = get_field('clinical_resource_infographic_transcript', $postId);

    $document_descr = get_field('clinical_resource_document_descr', $postId);
    $documents = get_field('clinical_resource_document', $postId);

    $video = get_field('clinical_resource_video', $postId);
    $video_descr = get_field('clinical_resource_video_descr', $postId);
    $video_transcript = get_field('clinical_resource_video_transcript', $postId);

    $data['clinical_resource_title'] = get_the_title(uamswp_fad_int($postId));
    $data['clinical_resource_link'] = get_permalink(uamswp_fad_int($postId));
    $data['clinical_resource_excerpt'] = get_field('clinical_resource_excerpt', $postId);
    $data['clinical_resource_image'] = $resource_image;
    $data['clinical_resource_type'] = $resource_type_label;
    $data['clinical_resource_text'] = $text;
    $data['clinical_resource_text_nci_query'] = $nci_query;
    $data['clinical_resource_nci_embed'] = $nci_embed;
    $data['clinical_resource_infographic'] = $infographic;
    $data['clinical_resource_infographic_descr'] = $infographic_descr;
    $data['clinical_resource_infographic_transcript'] = $infographic_transcript;
    $data['clinical_resource_video'] = $video;
    $data['clinical_resource_video_descr'] = $video_descr;
    $data['clinical_resource_video_transcript'] = $video_transcript;

    // Short Title is a general field, present on every resource type
    $data['clinical_resource_title_short'] = get_field('clinical_resource_title_short', $postId);

    // Provider Spotlight
    $spotlight_provider = uamswp_fad_int(get_field('clinical_resource_spotlight_provider', $postId));

    // Require the featured provider to still be published. The
    // post_object query filter only restricts the admin dropdown at
    // selection time; the provider can be unpublished, made private, or
    // trashed afterward, and its title/slug/link must not leak through
    // this public REST field once it is no longer public.
    // Schema string choices compare identically with loose or strict equality.
    if (
        // @pest-mutate-ignore: EqualToIdentical
        $resource_type_value == 'provider_spotlight'
        &&
        $spotlight_provider
        &&
        get_post_status($spotlight_provider) === 'publish'
    ) {

        $data['clinical_resource_spotlight_provider']['id'] = $spotlight_provider;
        $data['clinical_resource_spotlight_provider']['link'] = get_permalink($spotlight_provider);
        $data['clinical_resource_spotlight_provider']['title'] = get_field('physician_full_name', $spotlight_provider);
        $data['clinical_resource_spotlight_provider']['slug'] = get_post_field('post_name', $spotlight_provider);

        // The introduction is always generated from the provider (the
        // manual field was removed), so export what a reader sees.
        $data['clinical_resource_spotlight_intro'] = uamswp_spotlight_default_intro($spotlight_provider, uamswp_fad_int(get_field('clinical_resource_spotlight_location', $postId)));

        $data['clinical_resource_spotlight_image_wide'] = get_field('clinical_resource_spotlight_image_wide', $postId);
        $data['clinical_resource_spotlight_phone'] = get_field('clinical_resource_spotlight_phone', $postId);

        $spotlight_qa = get_field('clinical_resource_spotlight_qa', $postId);
        $q = 0;

        if ($spotlight_qa) {

            foreach (uamswp_fad_arr($spotlight_qa) as $spotlight_qa_row) {

                $spotlight_qa_question = uamswp_fad_arr($spotlight_qa_row)['spotlight_qa_question'];
                $spotlight_qa_answer = uamswp_fad_arr($spotlight_qa_row)['spotlight_qa_answer'];

                if ($spotlight_qa_question) {

                    $data['clinical_resource_spotlight_qa'][$q]['question'] = $spotlight_qa_question;
                    $data['clinical_resource_spotlight_qa'][$q]['answer'] = $spotlight_qa_answer;

                }

                $q++;

            }

        }

    }

    // $data['clinical_resource_document'] = $document;
    $data['clinical_resource_document_descr'] = $document_descr;
    $i = 0;

    if ($documents) {

        foreach (uamswp_fad_arr($documents) as $document) {
            $document_title = uamswp_fad_arr($document)['document_title'];
            $document_file = uamswp_fad_arr($document)['document_file'];
            if ($document_title && is_array($document_file)) {
                $document_url = user_trailingslashit(uamswp_fad_str($document_file['url']));
                $data['clinical_resource_document'][$i]['title'] = $document_title;
                $data['clinical_resource_document'][$i]['url'] = $document_url;
            }

            $i++;
        }

    }

    // while ( have_rows($document) ): the_row();

    // 	$document_title = get_sub_field('document_title');
    // 	$document_file = get_sub_field('document_file');
    // 	if ( $document_title && is_array($document_file) ) {
    // 		$document_url = user_trailingslashit($document_file['url']);
    // 		$data['clinical_resource_document'][$i]['title'] = $document_title;
    // 		$data['clinical_resource_document'][$i]['url'] = $document_url;
    // 	}
    // 	$i++;

    // endwhile; // endwhile

    if (
        $clinical_resources
        &&
        $clinical_resource_query->posts
    ) {

        foreach (uamswp_fad_query_posts($clinical_resource_query) as $resource) {

            $data['clinical_resource_associated'][$resource->ID]['link'] = get_permalink($resource->ID);
            $data['clinical_resource_associated'][$resource->ID]['title'] = $resource->post_title;
            $data['clinical_resource_associated'][$resource->ID]['slug'] = $resource->post_name;

        } // endforeach

    } // endif

    $condition_list = '';
    $i = 1;

    if (
        $conditions_cpt
        &&
        $condition_cpt_query->posts
    ) {

        foreach (uamswp_fad_query_posts($condition_cpt_query) as $condition) {

            $data['clinical_resource_conditions'][$condition->ID]['link'] = get_permalink($condition->ID);
            $data['clinical_resource_conditions'][$condition->ID]['title'] = $condition->post_title;
            $data['clinical_resource_conditions'][$condition->ID]['slug'] = $condition->post_name;
            $condition_list .= $condition->post_title;

            if ($condition_cpt_query->found_posts > $i) {

                $condition_list .= ', ';

            }

            $i++;

        } // endforeach

    } // endif

    $data['clinical_resource_conditions_list'] = $condition_list;
    $treatment_list = '';
    $i = 1;

    if (
        $treatments_cpt
        &&
        $treatment_cpt_query->posts
    ) {

        foreach (uamswp_fad_query_posts($treatment_cpt_query) as $treatment) {

            $data['clinical_resource_treatments'][$treatment->ID]['link'] = get_permalink($treatment->ID);
            $data['clinical_resource_treatments'][$treatment->ID]['title'] = $treatment->post_title;
            $data['clinical_resource_treatments'][$treatment->ID]['slug'] = $treatment->post_name;
            $treatment_list .= $treatment->post_title;

            if ($treatment_cpt_query->found_posts > $i) {

                $treatment_list .= ', ';

            }

            $i++;

        } // endforeach

    } // endif

    $data['clinical_resource_treatments_list'] = $treatment_list;
    $provider_list = '';
    $i = 1;

    if (
        $providers
        &&
        $provider_query->posts
    ) {

        foreach (uamswp_fad_query_posts($provider_query) as $provider) {

            $data['clinical_resource_provider'][$provider->ID]['link'] = get_permalink($provider->ID);
            $data['clinical_resource_provider'][$provider->ID]['title'] = get_field('physician_full_name', $provider->ID);
            $data['clinical_resource_provider'][$provider->ID]['slug'] = $provider->post_name;
            $provider_list .= uamswp_fad_str(get_field('physician_full_name', $provider->ID));

            if ($provider_query->found_posts > $i) {

                $provider_list .= ' | ';

            }

            $i++;

        } // endforeach

    } // endif

    $data['clinical_resource_provider_list'] = $provider_list;
    $location_list = '';
    $i = 1;

    if (
        $locations
        &&
        $location_query->posts
    ) {

        foreach (uamswp_fad_query_posts($location_query) as $location) {

            $data['clinical_resource_location'][$location->ID]['link'] = get_permalink($location->ID);
            $data['clinical_resource_location'][$location->ID]['title'] = $location->post_title;
            $data['clinical_resource_location'][$location->ID]['slug'] = $location->post_name;
            $location_list .= $location->post_title;

            if ($location_query->found_posts > $i) {

                $location_list .= ', ';

            }

            $i++;

        } // endforeach

    } // endif

    $data['clinical_resource_location_list'] = $location_list;
    $expertise_list = '';
    $i = 1;

    if (
        $expertises
        &&
        $expertise_query->posts
    ) {

        foreach (uamswp_fad_query_posts($expertise_query) as $expertise) {

            $data['clinical_resource_expertise'][$expertise->ID]['link'] = get_permalink($expertise->ID);
            $data['clinical_resource_expertise'][$expertise->ID]['title'] = $expertise->post_title;
            $data['clinical_resource_expertise'][$expertise->ID]['slug'] = $expertise->post_name;
            $expertise_list .= $expertise->post_title;

            if ($expertise_query->found_posts > $i) {

                $expertise_list .= ', ';

            }

            $i++;

        } // endforeach

    } // endif

    $data['clinical_resource_expertise_list'] = $expertise_list;

    return $data;

}

// Add REST API query var filters

add_filter('rest_query_vars', 'provider_add_rest_query_vars');

/**
 * @param  array<int, string>  $query_vars
 * @return array<mixed>
 */
function provider_add_rest_query_vars($query_vars): array
{

    return array_merge($query_vars, ['meta_key', 'meta_value', 'meta_compare']);

}
