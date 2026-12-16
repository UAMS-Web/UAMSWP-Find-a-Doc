<?php if (have_posts()) {
    while (have_posts()) {
        the_post();

        $id = get_the_ID();
        include UAMS_FAD_PATH.'/templates/loops/expertise-card.php';

    }
} else { ?>
	<p><?php esc_html_e('Sorry, no locations matched your criteria.'); ?></p>
<?php } ?>