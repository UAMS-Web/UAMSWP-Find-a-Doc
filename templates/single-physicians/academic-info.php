<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667).
 *
 * @var array<int, mixed>|false|null $academic_admin_title
 * @var array<int, mixed>|false|null $academic_appointment
 * @var string|false|null $academic_bio
 * @var array<int, int|string>|false|null $associations
 * @var array<int, int|string>|false|null $boards
 * @var array<int, mixed>|false|null $education
 * @var bool $resident
 * @var string $resident_academic_department_name
 * @var string $resident_academic_name
 * @var non-falsy-string $short_name
 * @var non-falsy-string $short_name_possessive
 * @var bool $show_academic_section
 * @var bool $show_related_resource_section
 * @var string $sort_name_param_value
 */

// Begin Clinical Resources Section
$resource_heading_related_pre = false; // "Related Resources"
$resource_heading_related_post = true; // "Resources Related to __"
$resource_heading_related_name = uamswp_provider_name_html($short_name); // To what is it related? (escaped here; the block escapes it again, which leaves these entities as they are)
$resource_more_suppress = false; // Force div.more to not display
$resource_more_key = '_resource_provider';
$resource_more_value = $sort_name_param_value;
if ($show_related_resource_section) {
    include UAMS_FAD_PATH.'/templates/blocks/clinical-resources.php';
}
// End Clinical Resources Section

// Begin Academic Bio Section
$physician_academic_split = false;
if ($academic_bio && ($academic_appointment || $academic_admin_title || $education || $boards)) {
    $physician_academic_split = true;
}

if ($show_academic_section) { ?>
        <section class="uams-module academic-info bg-auto" id="academic-info">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-xs-12">
                        <h2 class="module-title"><span class="title"><?php echo uamswp_provider_name_html($short_name_possessive); ?> Academic Background</span></h2>
                        <?php if ($physician_academic_split) {
                            // If there is a bio AND at least one of the other academic things, visually split the layout?>
                            <div class="row content-split-lg">
                            <div class="col-xs-12 col-lg-7">
                            <div class="content-width">
                        <?php } else { ?>
                            <div class="module-body">
                        <?php } // endif
    if ($academic_bio) { ?>
                            <h3 class="sr-only">Academic Biography</h3>
                            <?php echo uamswp_fad_rich_text($academic_bio); ?>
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
                                if ($resident) { ?>
                                    <h3 class="h4">Residency Program</h3>
                                    <dl>
                                        <dt><?php echo esc_html(uamswp_fad_str($resident_academic_department_name)); ?></dt>
                                        <dd><?php echo esc_html(uamswp_fad_str($resident_academic_name)); ?></dd>
                                    </dl>
                            <?php } ?>
                            <?php
                                if (have_rows('physician_education')) { ?>
                                    <h3 class="h4">Education and Training</h3>
                                    <dl>
                                    <?php while (have_rows('physician_education')) {
                                        the_row();
                                        $school_name = uamswp_fad_term_name(get_sub_field('school'), 'school');
                                        $education_type = uamswp_fad_term_name(get_sub_field('education_type'), 'educationtype');
                                        ?>
                                        <dt><?php echo esc_html(uamswp_fad_str($education_type)); ?></dt>
                                        <dd><?php echo esc_html(uamswp_fad_str($school_name)); ?><?php echo get_sub_field('description') ? '<br /><span class="subtitle">'.esc_html(uamswp_fad_str(get_sub_field('description'))).'</span>' : ''; ?></dd>
                                    <?php } ?>
                                    </dl>
                            <?php }

                                if (! empty($boards)) { ?>
                            <h3 class="h4">Professional Certifications</h3>
                            <ul>
                            <?php foreach ($boards as $board) {
                                $board_name = uamswp_fad_term_name($board, 'board'); ?>
                                <li><?php echo esc_html(uamswp_fad_str($board_name)); ?></li>
                                <?php // };?>
                            <?php } ?>
                            </ul>
                            <?php }

                                if (! empty($associations)) { ?>
                            <h3 class="h4">Associations</h3>
                            <ul>
                            <?php foreach ($associations as $association) {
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
