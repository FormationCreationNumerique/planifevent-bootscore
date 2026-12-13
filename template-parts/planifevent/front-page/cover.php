<?php
/**
 * Bandeau de la page d'accueil (liste des événements)
 *
 * fond : galerie d'images, voir src/Core/HeroGallery.php
 *
 * [V2] refait en Bootstrap 5, le texte est posé sur un panneau clair pour rester lisible sur les photos
 */

defined('ABSPATH') || exit;

// galerie d'images en parallaxe (reprise de l'ancien thème) : voir src/Core/HeroGallery.php
// images à gérer dans Apparence -> Personnaliser -> Image d'en-tête
$pe_hero_images = \PlanifEvent\Core\HeroGallery::images();
$pe_has_gallery = $pe_hero_images !== [];
?>

<section class="pe-hero mb-5<?= $pe_has_gallery ? ' pe-hero--gallery' : '' ?>">

    <?php if ($pe_has_gallery) : ?>
        <!-- Fond : images en fondu + parallaxe (décoratif, ignoré par les lecteurs d'écran) -->
        <div class="pe-hero-bg" aria-hidden="true">
            <?php foreach ($pe_hero_images as $i => $pe_url) : ?>
                <?php if ($i === 0) : ?>
                    <div class="pe-hero-slide is-active" style="background-image:url('<?= esc_url($pe_url) ?>')"></div>
                <?php else : ?>
                    <div class="pe-hero-slide" data-bg="<?= esc_url($pe_url) ?>"></div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <div class="pe-hero-overlay" aria-hidden="true"></div>
    <?php endif; ?>

    <div class="container py-5 position-relative">
        <div class="row align-items-center g-5">

            <div class="col-lg-7">
                <div class="<?= $pe_has_gallery ? 'pe-hero-panel' : '' ?>">
                <span class="badge rounded-pill pe-badge-accent mb-3">
                    <i class="fa-solid fa-people-group me-1" aria-hidden="true"></i>
                    <?php esc_html_e('Gestion des bénévoles', 'planifevent'); ?>
                </span>

                <h1 class="display-5 fw-bold lh-sm mb-3">
                    <?php echo wp_kses_post(__('Planifiez les <span class="pe-text-accent">agendas</span> de vos bénévoles, artistes et intervenants.', 'planifevent')); ?>
                </h1>

                <p class="lead text-body-secondary mb-4">
                    <?php esc_html_e('Créez votre événement, ouvrez les inscriptions et affectez chacun à la bonne activité, au bon moment.', 'planifevent'); ?>
                </p>

                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-primary btn-lg" href="<?= esc_url(home_url('/index.php/creer-un-evenement/')) ?>">
                        <i class="fa-solid fa-calendar-plus me-1" aria-hidden="true"></i>
                        <?php esc_html_e('Créer un événement', 'planifevent'); ?>
                    </a>

                    <?php if (!is_user_logged_in()) : ?>
                        <a class="btn btn-outline-primary btn-lg" href="<?= esc_url(wp_login_url()) ?>">
                            <i class="fa-solid fa-right-to-bracket me-1" aria-hidden="true"></i>
                            <?php esc_html_e('Se connecter', 'planifevent'); ?>
                        </a>
                        <a class="btn btn-link btn-lg" href="<?= esc_url(home_url('/creer-un-compte/')) ?>">
                            <?php esc_html_e('Créer un compte', 'planifevent'); ?>
                        </a>
                    <?php else : ?>
                        <a class="btn btn-outline-primary btn-lg" href="<?= esc_url(admin_url()) ?>">
                            <i class="fa-regular fa-calendar-check me-1" aria-hidden="true"></i>
                            <?php esc_html_e('Voir mes affectations', 'planifevent'); ?>
                        </a>
                    <?php endif; ?>
                </div>
                </div><!-- /.pe-hero-panel -->
            </div>

            <!-- Illustration : les 4 niveaux du métier -->
            <div class="col-lg-5 d-none d-lg-block">
                <div class="pe-hero-card card border-0 shadow-lg">
                    <div class="card-body p-4">
                        <ol class="pe-steps list-unstyled mb-0">
                            <li><i class="fa-solid fa-flag" aria-hidden="true"></i><span><strong><?php esc_html_e('Événement', 'planifevent'); ?></strong><small><?php esc_html_e('votre organisation', 'planifevent'); ?></small></span></li>
                            <li><i class="fa-solid fa-calendar-days" aria-hidden="true"></i><span><strong><?php esc_html_e('Édition', 'planifevent'); ?></strong><small><?php esc_html_e('la période (ex. 2026)', 'planifevent'); ?></small></span></li>
                            <li><i class="fa-solid fa-sun" aria-hidden="true"></i><span><strong><?php esc_html_e('Jour', 'planifevent'); ?></strong><small><?php esc_html_e('chaque date de l\'édition', 'planifevent'); ?></small></span></li>
                            <li><i class="fa-solid fa-hands-helping" aria-hidden="true"></i><span><strong><?php esc_html_e('Activité', 'planifevent'); ?></strong><small><?php esc_html_e('où le bénévole intervient', 'planifevent'); ?></small></span></li>
                        </ol>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>
