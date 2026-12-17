<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667). The
 * values the parts share are the properties of `$profile` (#1693).
 *
 * @var UAMSWP_FAD_Provider_Profile $profile
 */

// Begin Conditions Section
// load all 'conditions' terms for the post

// Conditions CPT
// we will use the first term to load ACF data from
if ($profile->show_conditions_section) {
    $condition_context = 'single-provider';
    $condition_heading_related_name = uamswp_provider_name_html($profile->short_name); // To what is it related? (escaped here; the loop escapes the heading again, which leaves these entities as they are)

    // templates/loops/conditions-cpt-loop.php reads these from the scope it is included in.
    $conditions_cpt_query = $profile->conditions_cpt_query;
    include UAMS_FAD_PATH.'/templates/loops/conditions-cpt-loop.php';
    // $profile->condition_schema .= ',"medicalSpecialty": [';
    $i = 0;
    foreach (uamswp_fad_query_posts($profile->conditions_cpt_query) as $condition) {
        if ($i > 0) {
            $profile->condition_schema .= ',
            ';
        }
        $profile->condition_schema .= '{
        "@type": "MedicalSpecialty",
        "name": "'.uamswp_fad_schema_text($condition->post_title).'",
        "url":"'.uamswp_fad_schema_text(get_the_permalink($condition->ID)).'"
        }';
        $i++;
    } // endforeach;
    // $profile->condition_schema .= '"" ]';
} // endif;

// Treatments CPT
if ($profile->show_treatments_section) {
    $treatment_context = 'single-provider';
    $treatment_heading_related_name = uamswp_provider_name_html($profile->short_name); // To what is it related? (escaped here; the loop escapes the heading again, which leaves these entities as they are)
    // templates/loops/treatments-cpt-loop.php reads these from the scope it is included in.
    $treatments_cpt_query = $profile->treatments_cpt_query;
    include UAMS_FAD_PATH.'/templates/loops/treatments-cpt-loop.php';
    // $profile->treatment_schema .= ',"medicalSpecialty": [';
    $i = 0;
    foreach (uamswp_fad_query_posts($profile->treatments_cpt_query) as $treatment) {
        if ($i > 0 || $profile->condition_schema) {
            $profile->treatment_schema .= ',
            ';
        }
        $profile->treatment_schema .= '{
        "@type": "MedicalSpecialty",
        "name": "'.uamswp_fad_schema_text($treatment->post_title).'",
        "url":"'.uamswp_fad_schema_text(get_the_permalink($treatment->ID)).'"
        }';
        $i++;
    } // endforeach
    // $profile->treatment_schema .= ']';
} // endif

if ($profile->show_aoe_section) { ?>
            <section class="uams-module expertise-list bg-auto" id="expertise">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-12">
                            <h2 class="module-title"><span class="title"><?php echo uamswp_provider_name_html($profile->short_name_possessive); ?> Areas of Expertise</span></h2>
                            <div class="card-list-container">
                                <div class="card-list card-list-expertise">
                                    <?php foreach (uamswp_fad_arr($profile->expertises) as $expertise) {
                                        $id = $expertise;
                                        if (get_post_status(uamswp_fad_int($expertise)) === 'publish' && $expertise !== 0) {
                                            include UAMS_FAD_PATH.'/templates/loops/expertise-card.php';
                                        }
                                    } ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        <?php } // endif?>
