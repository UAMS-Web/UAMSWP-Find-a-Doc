<?php
/**
 *  Template Name: Clinical Trials loop / text block
 *  Designed for UAMS Find-a-Doc
 *
 *  Required vars:
 *      $clinical_trial_title
 */

/**
 * Set by the file that includes this partial, which runs in that file's scope (#1232).
 *
 * @var string $clinical_trial_title
 */
?>
<section class="uams-module cta-bar cta-bar-1 bg-auto" id="clinical-trials">
    <div class="container-fluid">
        <div class="row">
            <div class="col-xs-12">
                <h2 class="module-title"><span class="title">Clinical Trials</span></h2>
                <p><a href="https://uams.trialstoday.org/" aria-label="Search UAMS Clinical Trials">Search our clinical trials</a> for those related to <?php echo esc_html(uamswp_fad_str($clinical_trial_title)); ?>.</p>
            </div>
        </div>
    </div>
</section>