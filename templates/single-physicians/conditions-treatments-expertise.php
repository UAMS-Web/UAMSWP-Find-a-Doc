<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667).
 *
 * @var '' $condition_schema
 * @var WP_Query $conditions_cpt_query
 * @var array<int, int|string>|false|null $expertises
 * @var non-falsy-string $short_name
 * @var non-falsy-string $short_name_possessive
 * @var bool $show_aoe_section
 * @var bool $show_conditions_section
 * @var bool $show_treatments_section
 * @var '' $treatment_schema
 * @var WP_Query $treatments_cpt_query
 */

// Begin Conditions Section
// load all 'conditions' terms for the post

// Conditions CPT
// we will use the first term to load ACF data from
if ($show_conditions_section) {
    $condition_context = 'single-provider';
    $condition_heading_related_name = uamswp_provider_name_html($short_name); // To what is it related? (escaped here; the loop escapes the heading again, which leaves these entities as they are)

    include UAMS_FAD_PATH.'/templates/loops/conditions-cpt-loop.php';
    // $condition_schema .= ',"medicalSpecialty": [';
    $i = 0;
    foreach (uamswp_fad_query_posts($conditions_cpt_query) as $condition) {
        if ($i > 0) {
            $condition_schema .= ',
            ';
        }
        $condition_schema .= '{
        "@type": "MedicalSpecialty",
        "name": "'.uamswp_fad_schema_text($condition->post_title).'",
        "url":"'.uamswp_fad_schema_text(get_the_permalink($condition->ID)).'"
        }';
        $i++;
    } // endforeach;
    // $condition_schema .= '"" ]';
} // endif;

// Treatments CPT
if ($show_treatments_section) {
    $treatment_context = 'single-provider';
    $treatment_heading_related_name = uamswp_provider_name_html($short_name); // To what is it related? (escaped here; the loop escapes the heading again, which leaves these entities as they are)
    include UAMS_FAD_PATH.'/templates/loops/treatments-cpt-loop.php';
    // $treatment_schema .= ',"medicalSpecialty": [';
    $i = 0;
    foreach (uamswp_fad_query_posts($treatments_cpt_query) as $treatment) {
        if ($i > 0 || $condition_schema) {
            $treatment_schema .= ',
            ';
        }
        $treatment_schema .= '{
        "@type": "MedicalSpecialty",
        "name": "'.uamswp_fad_schema_text($treatment->post_title).'",
        "url":"'.uamswp_fad_schema_text(get_the_permalink($treatment->ID)).'"
        }';
        $i++;
    } // endforeach
    // $treatment_schema .= ']';
} // endif

if ($show_aoe_section) { ?>
            <section class="uams-module expertise-list bg-auto" id="expertise">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-12">
                            <h2 class="module-title"><span class="title"><?php echo uamswp_provider_name_html($short_name_possessive); ?> Areas of Expertise</span></h2>
                            <div class="card-list-container">
                                <div class="card-list card-list-expertise">
                                    <?php foreach (uamswp_fad_arr($expertises) as $expertise) {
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
