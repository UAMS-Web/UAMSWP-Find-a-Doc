<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667). The
 * values the parts share are the properties of `$profile` (#1693).
 *
 * @var UAMSWP_FAD_Provider_Profile $profile
 */

// Begin Clinical Resources Section
$resource_heading_related_pre = false; // "Related Resources"
$resource_heading_related_post = true; // "Resources Related to __"
$resource_heading_related_name = uamswp_provider_name_html($profile->short_name); // To what is it related? (escaped here; the block escapes it again, which leaves these entities as they are)
$resource_more_suppress = false; // Force div.more to not display
$resource_more_key = '_resource_provider';
$resource_more_value = $profile->sort_name_param_value;
if ($profile->show_related_resource_section) {
    // templates/blocks/clinical-resources.php reads these from the scope it is included in.
    $resource_query = $profile->resource_query;
    $resources = $profile->resources;
    include UAMS_FAD_PATH.'/templates/blocks/clinical-resources.php';
}
// End Clinical Resources Section

// Begin Academic Bio Section
$physician_academic_split = false;
if ($profile->academic_bio && ($profile->academic_appointment || $profile->academic_admin_title || $profile->education || $profile->boards)) {
    $physician_academic_split = true;
}

if ($profile->show_academic_section) { ?>
        <section class="uams-module academic-info bg-auto" id="academic-info">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-xs-12">
                        <h2 class="module-title"><span class="title"><?php echo uamswp_provider_name_html($profile->short_name_possessive); ?> Academic Background</span></h2>
                        <?php if ($physician_academic_split) {
                            // If there is a bio AND at least one of the other academic things, visually split the layout?>
                            <div class="row content-split-lg">
                            <div class="col-xs-12 col-lg-7">
                            <div class="content-width">
                        <?php } else { ?>
                            <div class="module-body">
                        <?php } // endif
    if ($profile->academic_bio) { ?>
                            <h3 class="sr-only">Academic Biography</h3>
                            <?php echo uamswp_fad_rich_text($profile->academic_bio); ?>
                        <?php } // endif?>
                        <?php if ($physician_academic_split) { ?>
                            </div>
                            </div>
                            <div class="col-xs-12 col-lg-5">
                            <div class="content-width">
                        <?php } // endif?>
                            <?php
            if (have_rows('physician_academic_admin_title')) { ?>
                                    <h3 class="h4">Administrative Roles</h3>
                                    <dl>
                                    <?php while (have_rows('physician_academic_admin_title')) {
                                        the_row(); ?>
                                    <?php
                                            $department_name = uamswp_fad_term_name(get_sub_field('department'), 'academic_department');
                                        $academic_admin_title_name = uamswp_fad_term_name(get_sub_field('academic_admin_title_tax'), 'academic_admin_title');
                                        ?>
                                        <dt><?php echo esc_html(uamswp_fad_str($department_name)); ?></dt>
                                        <dd><?php echo esc_html(uamswp_fad_str($academic_admin_title_name)); ?></dd>
                                    <?php } ?>
                                    </dl>
                            <?php } ?>
                            <?php
                                // $academic_appointments = get_field('physician_academic_appointment');
                                if (have_rows('physician_academic_appointment')) { ?>
                                    <h3 class="h4">Faculty Appointments</h3>
                                    <dl>
                                    <?php while (have_rows('physician_academic_appointment')) {
                                        the_row(); ?>
                                    <?php
                                            $department_name = uamswp_fad_term_name(get_sub_field('department'), 'academic_department');
                                        $academic_title_name = uamswp_fad_term_name(get_sub_field('academic_title_tax'), 'academic_title');
                                        if ($academic_title_name) {
                                            $academic_title = $academic_title_name;
                                        } else {
                                            /** @var string|false|null $academic_title */
                                            $academic_title = get_sub_field('academic_title');
                                        }
                                        ?>
                                        <dt><?php echo esc_html(uamswp_fad_str($department_name)); ?></dt>
                                        <dd><?php echo esc_html(uamswp_fad_str($academic_title)); ?></dd>
                                    <?php } ?>
                                    </dl>
                            <?php } ?>
                            <?php
                                if ($profile->resident) { ?>
                                    <h3 class="h4">Residency Program</h3>
                                    <dl>
                                        <dt><?php echo esc_html(uamswp_fad_str($profile->resident_academic_department_name)); ?></dt>
                                        <dd><?php echo esc_html(uamswp_fad_str($profile->resident_academic_name)); ?></dd>
                                    </dl>
                            <?php } ?>
                            <?php
                                if (have_rows('physician_education')) { ?>
                                    <h3 class="h4">Education and Training</h3>
                                    <dl>
                                    <?php while (have_rows('physician_education')) {
                                        the_row();
                                        $school_name = uamswp_fad_term_name(get_sub_field('school'), 'school');
                                        $education_type_id = get_sub_field('education_type');
                                        $education_type = uamswp_fad_term_name($education_type_id, 'educationtype');
                                        // Keep the degree, specialty and notes that have a value and that the row's type shows, in that order
                                        $education_details = [];
                                        foreach (['degree', 'specialty', 'description'] as $education_detail_name) {
                                            if (! uamswp_education_field_shown($education_detail_name, $education_type_id)) {
                                                continue;
                                            }
                                            $education_detail = trim(uamswp_fad_str(get_sub_field($education_detail_name)));
                                            if ($education_detail !== '') {
                                                $education_details[] = $education_detail;
                                            }
                                        }
                                        ?>
                                        <dt><?php echo esc_html(uamswp_fad_str($education_type)); ?></dt>
                                        <dd><?php echo esc_html(uamswp_fad_str($school_name)); ?><?php if ($education_details !== []) { ?><br /><span class="subtitle"><?php foreach ($education_details as $education_detail_index => $education_detail) {
                                            echo $education_detail_index > 0 ? '<br />' : '';
                                            echo esc_html($education_detail);
                                        } ?></span><?php } ?></dd>
                                    <?php } ?>
                                    </dl>
                            <?php }

                                if (! empty($profile->boards)) { ?>
                            <h3 class="h4">Professional Certifications</h3>
                            <ul>
                            <?php foreach ($profile->boards as $board) {
                                $board_name = uamswp_fad_term_name($board, 'board'); ?>
                                <li><?php echo esc_html(uamswp_fad_str($board_name)); ?></li>
                                <?php // };?>
                            <?php } ?>
                            </ul>
                            <?php }

                                if (! empty($profile->associations)) { ?>
                            <h3 class="h4">Associations</h3>
                            <ul>
                            <?php foreach ($profile->associations as $association) {
                                $association_name = uamswp_fad_term_name($association, 'association'); ?>
                                <li><?php echo esc_html(uamswp_fad_str($association_name)); ?></li>
                                <?php // };?>
                            <?php } ?>
                            </ul>
                            <?php } ?>
                        <?php if ($physician_academic_split) { ?>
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
        <?php }
// End Academic Bio Section
