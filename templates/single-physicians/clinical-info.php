<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667). The
 * values the parts share are the properties of `$profile` (#1693).
 *
 * @var UAMSWP_FAD_Provider_Profile $profile
 */

// End Jump Links Section?>
        <?php if ($profile->show_appointment_section) {
            $appointment_block_instance = 1;
            // templates/blocks/appointment-provider.php reads these from the scope it is included in.
            $accept_new = $profile->accept_new;
            $location_count = $profile->location_count;
            $location_valid = $profile->location_valid;
            $primary_appointment_title = $profile->primary_appointment_title;
            $refer_req = $profile->refer_req;
            $short_name = $profile->short_name;
            include UAMS_FAD_PATH.'/templates/blocks/appointment-provider.php';
        } ?>

        <?php
            $physician_clinical_split = false;
if (
    ($profile->show_clinical_bio_section) // column A stuff
    && ($profile->physician_clinical_focus) // column B stuff
    // && ( $physician_clinical_admin_title || $profile->physician_clinical_focus ) // Alternate column B stuff if we decide to display clinical admin title
) {
    $physician_clinical_split = true; // If there is stuff for column A and column B, split the section into two columns
}

// Display section for Clinical Bio, Clinical Video, Clinical Administrative Title(s), Clinical Focus ... only if there is a bio or video.
if ($profile->show_clinical_bio_section) { ?>
            <section class="uams-module clinical-info bg-auto" id="clinical-info">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-xs-12">
                            <h2 class="module-title"><span class="title">About <?php echo uamswp_provider_name_html($profile->short_name); ?></span></h2>


                            <?php if ($physician_clinical_split) {
                                // If there is a bio or video AND at least one of the other clinical things, visually split the layout?>
                                <div class="row content-split-lg">
                                <div class="col-xs-12 col-lg-7">
                                <div class="content-width">
                            <?php } else { ?>
                                <div class="module-body">
                            <?php } // endif
    if ($profile->physician_clinical_bio) { ?>
                                <h3 class="sr-only">Clinical Biography</h3>
                                <?php echo uamswp_fad_rich_text($profile->physician_clinical_bio);

    } // endif

    if ($profile->video) {

        // Check video source

        if (
            str_contains($profile->video, 'youtube')
            ||
            str_contains($profile->video, 'youtu.be')
        ) {

            $video_source = 'youtube';

        } else {

            $video_source = null;

        }

        // Display video player

        if (
            function_exists('lyte_preparse')
            &&
            $video_source === 'youtube'
        ) {

            ?>
										<div class="alignwide">
											<?php echo lyte_parse(str_replace(['https:', 'http:'], 'httpv:', $profile->video)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WP YouTube Lyte builds the player markup and escapes the address in it.?>
										</div>
										<?php

        } else {

            ?>
										<div class="alignwide wp-block-embed is-type-video embed-responsive embed-responsive-16by9">
											<?php echo wp_oembed_get($profile->video); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The embed markup comes from WordPress' oEmbed, which filters it.?>
										</div>
										<?php

        }

    } // endif

    if ($physician_clinical_split) { ?>
                                </div>
                                </div>
                                <div class="col-xs-12 col-lg-5">
                                <div class="content-width">
                            <?php } // endif?>
                            <?php if ($profile->physician_clinical_focus) { ?>
                                <h3 class="h4">Clinical Focus</h3>
                                <?php echo uamswp_fad_rich_text($profile->physician_clinical_focus); ?>
                            <?php } // endif
    if ($physician_clinical_split) { ?>
                                </div>
                                </div>
                                </div>
                            <?php } else { ?>
                                </div>
                            <?php } // endif?>
                        </div>
                    </div>
                </div>
            </section>
        <?php } // endif?>
        <?php
        // UAMS Health Talk Podcast
        if ($profile->podcast_name) {
            ?>
            <section class="uams-module podcast-list bg-auto" id="podcast">
                <script type="text/javascript" src="https://radiomd.com/widget/easyXDM.js">
                </script>
                <script type="text/javascript">
                    radiomd_embedded_filtered_doctor("uams","radiomd-embedded-filtered-doctor",303,1837,"<?php echo esc_js($profile->podcast_name); ?>"); </script>
                <style type="text/css">
                    #radiomd-embedded-filtered-doctor iframe {
                        width: 100%;
                        border: none;
                    }
                </style>
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-12">
                            <h2 class="module-title"><span class="title">UAMS Health Talk Podcast</span></h2>
                            <div class="module-body text-center">
                                <p class="lead">In the UAMS Health Talk podcast, experts from UAMS talk about a variety of health topics, providing tips and guidelines to help people lead healthier lives. Listen to the episode(s) featuring <?php echo uamswp_provider_name_html($profile->short_name); ?>.</p>
                            </div>
                            <div class="content-width mt-8" id="radiomd-embedded-filtered-doctor"></div>
                        </div>
                        <div class="col-12 more">
                            <p class="lead">Find other great episodes on other topics and from other UAMS Health providers.</p>
                            <div class="cta-container">
                                <a href="/podcast/" class="btn btn-primary" aria-label="Listen to more episodes of the UAMS Health Talk podcast">Listen to More Episodes</a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        <?php }
        // End UAMS Health Talk Podcast
