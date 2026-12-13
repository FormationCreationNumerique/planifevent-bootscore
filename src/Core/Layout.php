<?php
/**
 * Header / footer Bootscore
 *
 * on ne recopie plus header.php et footer.php comme avec wp-bootstrap-4,
 * on passe par les filtres de Bootscore (logo, classes, footer...)
 * seul template-parts/header/actions.php est surchargé
 *
 * [V2] nouveau fichier
 * avantage : quand Bootscore est mis à jour (correctifs, accessibilité) le site en profite directement
 * sans qu'on ait à refusionner nos copies de header.php / footer.php
 */

declare(strict_types=1);

namespace PlanifEvent\Core;

defined('ABSPATH') || exit;

final class Layout
{
    public function register(): void
    {
        // logo PlanifEvent (le même fichier en mode clair et en mode sombre)
        add_filter('bootscore/logo', [$this, 'logo'], 10, 2);

        // en-tête : fond blanc, ombre légère, reste en haut de l'écran au défilement
        add_filter('bootscore/class/header', static fn (): string => 'sticky-top bg-white shadow-sm pe-header');

        // titre du menu mobile
        add_filter('bootscore/offcanvas/navbar/title', static fn (): string => 'PlanifEvent');

        // pied de page : fond sombre aux couleurs de l'application
        add_filter('bootscore/class/footer/columns', static fn (): string => 'pe-footer-columns pt-5 pb-4');
        add_filter('bootscore/class/footer/info', static fn (): string => 'pe-footer-info py-3 text-center small');
        add_action('bootscore_footer_info_after_container_open', [$this, 'footerLinks']);

        // pages sans barre latérale par défaut (application "pleine largeur")
        add_filter('bootscore/class/sidebar/col', static fn (): string => 'd-none');
        add_filter('bootscore/class/main/col', static fn (): string => 'col-12');
    }

    /**
     * URL du logo. Priorité au logo choisi dans Apparence -> Personnaliser -> Identité du site,
     * sinon le logo fourni avec le thème
     */
    public function logo(string $url, string $variant = 'default'): string
    {
        $customLogoId = (int) get_theme_mod('custom_logo');
        if ($customLogoId > 0) {
            $custom = wp_get_attachment_image_url($customLogoId, 'medium');
            if ($custom) {
                return $custom;
            }
        }
        return PE_THEME_URI . '/assets/images/logo.png';
    }

    /**
     * Liens du pied de page (mentions légales, crédit), auparavant écrits en dur dans footer.php
     */
    public function footerLinks(): void
    {
        $mentions = home_url('/index.php/mentions-legales-et-politique-de-confidentialite/');
        ?>
        <div class="d-flex flex-wrap justify-content-center gap-3 mb-1">
            <a class="link-light link-opacity-75 link-opacity-100-hover" href="<?= esc_url($mentions) ?>">
                <?php esc_html_e('Mentions légales et confidentialité', 'planifevent'); ?>
            </a>
            <span class="text-white-50">
                <?php esc_html_e('Conception', 'planifevent'); ?> &copy; Frédéric MIRMAN
            </span>
        </div>
        <?php
    }
}
