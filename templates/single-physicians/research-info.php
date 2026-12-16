<?php

declare(strict_types=1);

/**
 * Set by the template that includes this part, which runs in that template's scope (#1667).
 *
 * @var array<int, mixed>|false|null $publications
 * @var string|false|null $pubmed_author_id
 * @var string|false|null $pubmed_author_number
 * @var string|false|null $research_bio
 * @var string|false|null $research_interests
 * @var string|false|null $research_profiles_link
 * @var non-falsy-string $short_name_possessive
 * @var bool $show_research_section
 */

// Begin Research Bio Section
if ($show_research_section) { ?>
        <section class="uams-module research-info bg-auto" id="research-info">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-xs-12">
                        <h2 class="module-title"><span class="title"><?php echo uamswp_provider_name_html($short_name_possessive); ?> Research</span></h2>
                        <div class="module-body">
                            <?php
                        if ($research_bio) {
                            echo uamswp_fad_rich_text($research_bio);
                        }
    ?>
                            <?php
        if ($research_interests) { ?>
                                <h3>Research Interests</h3>
                            <?php
            echo uamswp_fad_rich_text($research_interests);
        }
    ?>
                            <?php
        if (! empty($publications)) { ?>
                            <h3>Selected Publications</h3>
                            <ul>
                            <?php foreach ($publications as $publication) { ?>
                                <li><?php echo uamswp_fad_rich_text(uamswp_fad_assoc($publication)['pubmed_information'] ?? ''); ?></li>
                            <?php } ?>
                            </ul>
                            <?php } ?>
                            <?php if ($pubmed_author_id) { ?>
                                <?php
            $pubmedid = trim($pubmed_author_id);
                                $pubmedcount = ($pubmed_author_number ?: '3');
                                ?>
                                <h3>Latest Publications</h3>
                                <p>Publications listed below are automatically derived from MEDLINE/PubMed and other sources, which might result in incorrect or missing publications.</p>
                                <?php echo do_shortcode('[pubmed terms="'.urlencode($pubmedid).'%5BAuthor%5D" count="'.$pubmedcount.'"]'); ?>
                            <?php } ?>
                            <?php if ($research_profiles_link) { ?>
                                <h3>UAMS Research Profile</h3>
                                <p>Each UAMS faculty member has a research profile page that includes biographical and contact information, a list of their most recent grant activity and a list of their PubMed publications.</p>
                                <p><a class="btn btn-outline-primary" href="<?php echo esc_url($research_profiles_link); ?>" data-categorytitle="View Research Profile">View <?php echo uamswp_provider_name_html($short_name_possessive); ?> research profile</a></p>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <?php }
// End Research Bio Section
