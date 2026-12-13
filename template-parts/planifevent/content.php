<?php
/**
 * Contenu d'une page (repris de template-parts-child/content.php)
 *
 * [V2] repris en Bootstrap 5
 */

defined('ABSPATH') || exit;
?>

<article id="post-<?php the_ID(); ?>" <?php post_class('pe-content mb-4'); ?>>

    <header class="entry-header mb-3">
        <?php
        if (is_singular()) {
            the_title('<h1 class="entry-title h2 fw-bold">', '</h1>');
        } else {
            the_title('<h2 class="entry-title h4"><a class="link-body-emphasis text-decoration-none" href="' . esc_url(get_permalink()) . '" rel="bookmark">', '</a></h2>');
        }
        ?>
    </header>

    <?php if (has_post_thumbnail()) : ?>
        <div class="mb-3"><?php the_post_thumbnail('large', ['class' => 'img-fluid rounded-3']); ?></div>
    <?php endif; ?>

    <div class="entry-content">
        <?php
        if (is_singular()) {
            the_content();
            wp_link_pages(['before' => '<nav class="page-links">' . esc_html__('Pages :', 'planifevent'), 'after' => '</nav>']);
        } else {
            the_excerpt();
            echo '<a class="btn btn-sm btn-outline-primary" href="' . esc_url(get_permalink()) . '">'
                . esc_html__('Lire la suite', 'planifevent') . '</a>';
        }
        ?>
    </div>

</article>
