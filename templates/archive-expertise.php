<?php

// add_filter('seopress_titles_title', 'uamswp_fad_title_archive_expertise', 15, 2);

get_header();

add_filter('facetwp_template_use_archive', '__return_true');

$expertise_title = get_field('expertise_archive_headline', 'option') ?: 'Areas of Expertise';
$expertise_text = get_field('expertise_archive_intro_text', 'option');

?>

<div class="content-sidebar-wrap">
    <main id="genesis-content">
        <section class="archive-description">
            <header class="entry-header">
                <h1 class="entry-title" itemprop="headline"><?php echo esc_html(uamswp_fad_str($expertise_title)); ?></h1>
            </header>
            <?php echo $expertise_text ? '<div class="entry-content clearfix" itemprop="text">'.uamswp_fad_rich_text($expertise_text).'</div>' : ''; ?>
        </section>
        <section class="uams-module" id="expertise">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-xs-12">
                        <h2 class="module-title sr-only">List of Areas of Expertise</h2>
                        <div class="card-list-container">
                            <div class="card-list card-list-expertise">
                                <?php echo uamswp_fad_facetwp_display('template', 'expertise'); ?>
                                <?php // get_template_part( 'templates/physician-loop' );?>
                            </div>
                        </div>
                        <div class="row list-pagination">
                            <div class="col">
                                <?php echo uamswp_fad_facetwp_display('pager'); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php // FacetWP Hide elements
                   // Set # value depending on element
?>
            <script>
                (function($) {
                    $(document).on('facetwp-loaded', function() {
                        if (3 >= FWP.settings.pager.total_rows ) {
                            $('.list-pagination').hide()
                        }
                        if (FWP.loaded) {
                            $('html, body').animate({
                                scrollTop: $('main').offset().top
                            }, 500);
                        }
                    });
                })(jQuery);
            </script>
        </section>
    </main>
</div>
<?php get_footer(); ?>