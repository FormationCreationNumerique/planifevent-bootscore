<?php
/**
 * Template Name: basique
 *
 * Page simple : titre + contenu saisi dans l'éditeur WordPress, sur toute la largeur.
 * (Le nom "basique" est conservé : les pages qui utilisaient ce modèle le gardent.)
 *
 * Ce fichier sert aussi de modèle par défaut pour toutes les pages (hiérarchie WordPress).
 * Réécrit pour Bootscore : l'ancienne version reprenait le code de l'ancien thème parent et
 * appelait wp_head() sans balise <html>, ce qui produisait une page HTML invalide.
 *
 * @package PlanifEvent
 */

defined('ABSPATH') || exit;

get_header();
?>

<div id="content" class="site-content container pt-4 pb-5">
    <div id="primary" class="content-area">
        <main id="main" class="site-main">
            <?php
            while (have_posts()) {
                the_post();
                get_template_part('template-parts/planifevent/content');
            }
            ?>
        </main>
    </div>
</div>

<?php
get_footer();
