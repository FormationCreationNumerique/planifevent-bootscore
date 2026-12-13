<?php
/**
 * Galerie d'images en fond du bandeau d'accueil (avec parallaxe)
 *
 * c'était l'image d'en-tête du thème wp-bootstrap-4, Bootscore ne la gère pas
 * donc on remet custom-header. les images se gèrent dans
 * Apparence > Personnaliser > Image d'en-tête (celles de l'ancien thème sont reprises)
 * diaporama + parallaxe : assets/js/pe-hero-gallery.js
 *
 * [V2] nouveau fichier
 * ordre des images : celle choisie dans le Personnaliseur, puis toutes les images d'en-tête envoyées
 * (thème actuel + ancien wp-bootstrap-4-child), doublons et fichiers absents retirés
 * si aucune image : assets/images/background-home.jpg
 */

declare(strict_types=1);

namespace PlanifEvent\Core;

defined('ABSPATH') || exit;

final class HeroGallery
{
    /** Anciens thèmes dont on reprend les images d'en-tête déjà envoyées */
    private const OLD_STYLESHEETS = ['wp-bootstrap-4-child', 'wp-bootstrap-4'];

    /** Image utilisée si aucune image d'en-tête n'a été envoyée */
    private const FALLBACK_IMAGE = '/assets/images/background-home.jpg';

    public function register(): void
    {
        add_action('after_setup_theme', [$this, 'addThemeSupport']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue'], 30);
    }

    /**
     * Active "Image d'en-tête" dans le Personnaliseur (envoi de plusieurs images possible)
     */
    public function addThemeSupport(): void
    {
        add_theme_support('custom-header', [
            'width'       => 1920,
            'height'      => 800,
            'flex-width'  => true,
            'flex-height' => true,
            'header-text' => false, // le texte du bandeau est géré par cover.php
            'uploads'     => true,
        ]);
    }

    /**
     * Script du diaporama + parallaxe, chargé uniquement sur la page d'accueil
     */
    public function enqueue(): void
    {
        if (!is_front_page()) {
            return;
        }
        $file = '/assets/js/pe-hero-gallery.js';
        wp_enqueue_script(
            'pe-hero-gallery',
            PE_THEME_URI . $file,
            [],
            is_file(PE_THEME_DIR . $file) ? (string) filemtime(PE_THEME_DIR . $file) : PE_THEME_VERSION,
            ['strategy' => 'defer', 'in_footer' => true]
        );
    }

    /**
     * Adresses des images à afficher, sans doublon, dans l'ordre d'envoi
     *
     * @return list<string>
     */
    public static function images(): array
    {
        $urls = [];

        // 1. Image d'en-tête choisie dans le Personnaliseur (si ce n'est pas "aléatoire" ou "aucune")
        $current = get_theme_mod('header_image', '');
        if (is_string($current) && str_starts_with($current, 'http')) {
            $urls[] = $current;
        }

        // 2. Toutes les images d'en-tête envoyées (thème actuel + anciens thèmes)
        $ids = get_posts([
            'post_type'      => 'attachment',
            'post_status'    => 'inherit',
            'posts_per_page' => 20,
            'orderby'        => 'date',
            'order'          => 'ASC',
            'fields'         => 'ids',
            'meta_query'     => [[
                'key'     => '_wp_attachment_is_custom_header',
                'value'   => array_merge([get_stylesheet()], self::OLD_STYLESHEETS),
                'compare' => 'IN',
            ]],
        ]);
        foreach ($ids as $id) {
            $file = get_attached_file((int) $id);
            $url  = wp_get_attachment_image_url((int) $id, 'full');
            // on ignore une image encore référencée en base mais dont le fichier a disparu
            if ($url && is_string($file) && is_file($file)) {
                $urls[] = $url;
            }
        }

        // 3. Image choisie dans l'ancien thème (si elle n'était pas dans la médiathèque)
        $oldMods = get_option('theme_mods_wp-bootstrap-4-child');
        if (is_array($oldMods) && is_string($oldMods['header_image'] ?? null) && str_starts_with($oldMods['header_image'], 'http')) {
            $urls[] = $oldMods['header_image'];
        }

        $urls = self::withoutDuplicates(array_filter($urls, [self::class, 'fileExists']));

        // 4. Image par défaut du thème
        if ($urls === [] && is_file(PE_THEME_DIR . self::FALLBACK_IMAGE)) {
            $urls[] = PE_THEME_URI . self::FALLBACK_IMAGE;
        }

        /**
         * Permet de modifier la liste des images du bandeau
         *
         * @param list<string> $urls
         */
        return (array) apply_filters('planifevent/hero_gallery_images', $urls);
    }

    /**
     * Vrai si l'image existe bien sur le disque (une image de la médiathèque peut avoir été
     * supprimée du serveur sans l'être de la base). Les adresses externes sont conservées
     */
    private static function fileExists(string $url): bool
    {
        $uploads = wp_get_upload_dir();
        if (!str_starts_with($url, (string) $uploads['baseurl'])) {
            return true;
        }
        $path = (string) $uploads['basedir'] . substr($url, strlen((string) $uploads['baseurl']));
        return is_file(rawurldecode($path));
    }

    /**
     * Retire les doublons, y compris la même photo envoyée plusieurs fois
     * (ex. 2021/12/cropped-moto.jpg et 2022/06/cropped-moto-1.jpg)
     *
     * @param list<string> $urls
     * @return list<string>
     */
    private static function withoutDuplicates(array $urls): array
    {
        $kept = [];
        foreach (array_filter($urls) as $url) {
            $name = strtolower((string) pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_FILENAME));
            // retire les suffixes ajoutés par WordPress : -1, -2, -scaled, -1920x800...
            $key = preg_replace('/(-scaled|-\d+x\d+|-\d+)+$/', '', $name);
            $kept[$key] ??= $url;
        }
        return array_values($kept);
    }
}
