<?php
/**
 * Chargement des CSS / JS (site et admin)
 *
 * main.css = notre scss compilé par Bootscore (assets/scss/main.scss)
 * les libs (leaflet, tinymce, fullcalendar...) sont chargées ici et plus dans les templates
 *
 * [V2] nouveau fichier : avant chaque template faisait ses propres <script> / <link>
 * les versions des fichiers = date de modif (filemtime) : plus besoin de vider le cache après un envoi FTP
 * on remplace le handle 'main' du parent Bootscore, sinon c'est son css qui est chargé à la place du nôtre
 */

declare(strict_types=1);

namespace PlanifEvent\Core;

defined('ABSPATH') || exit;

final class Assets
{
    /**
     * Préfixes des pages d'administration de l'application (paramètre ?page=... dans l'URL)
     * Ex. : admin.php?page=config_12 (configuration de l'événement n° 12)
     */
    private const ADMIN_PAGE_PATTERN = '/^(event|config|secteur|benevole|dashbord|calendrier)_\d+$/';

    /** Pages d'administration "fixes" de l'application */
    private const ADMIN_PAGES = [
        'create-event', 'create-annonce', 'moderateur-event', 'moderateur-annonce', 'mon-compte',
    ];

    public function register(): void
    {
        add_action('wp_enqueue_scripts', [$this, 'enqueueFront'], 20);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAdmin']);
        add_action('wp_head', [$this, 'printGoogleAnalytics'], 1);

        // retire le numéro de version de WordPress des URL des fichiers du cœur (repris de l'ancien code)
        add_filter('script_loader_src', [$this, 'removeCoreVersion']);
        add_filter('style_loader_src', [$this, 'removeCoreVersion']);
    }

    // ----------------------------------------
    // site public
    // ----------------------------------------

    /**
     * Fichiers du site public. Bootscore a déjà chargé Bootstrap 5, Font Awesome et jQuery
     */
    public function enqueueFront(): void
    {
        // notre CSS compilé par Bootscore depuis assets/scss/main.scss
        // Le parent a déjà enregistré le handle "main" (son propre CSS) : WordPress ignore alors
        // un second wp_enqueue_style('main', ...). On retire donc d'abord celui du parent, sinon
        // nos styles (dont la classe .hidden de l'ancien Bootstrap) ne sont jamais chargés
        wp_dequeue_style('main');
        wp_deregister_style('main');
        $mainCss = PE_THEME_DIR . '/assets/css/main.css';
        wp_enqueue_style(
            'main',
            PE_THEME_URI . '/assets/css/main.css',
            [],
            is_file($mainCss) ? (string) filemtime($mainCss) : PE_THEME_VERSION
        );

        // cases à cocher dans les listes (formulaires d'inscription)
        wp_enqueue_style('pe-checkbox-list', PE_THEME_URI . '/assets/css/bootstrap-checkbox-radio-list-group-item.min.css', ['main'], PE_THEME_VERSION);

        $this->enqueueCommon();
    }

    // ----------------------------------------
    // administration
    // ----------------------------------------

    /**
     * Fichiers de l'administration WordPress (wp-admin)
     *
     * @param string $hookSuffix Identifiant de l'écran courant fourni par WordPress (ex. "index.php").
     */
    public function enqueueAdmin(string $hookSuffix): void
    {
        if (!$this->isApplicationAdminScreen($hookSuffix)) {
            return; // pages standard de WordPress : on ne touche à rien
        }

        $bs = Config::BOOTSTRAP_VERSION;

        // Bootstrap 5 aux couleurs PlanifEvent + styles de l'application, compilés depuis
        // assets/scss/admin.scss (dans l'admin, Bootscore n'est pas chargé)
        wp_enqueue_style('pe-admin', PE_THEME_URI . '/assets/css/admin.css', [], $this->version('/assets/css/admin.css'));

        // javaScript de Bootstrap 5 (modales, menus déroulants, onglets...) et icônes Font Awesome 6.
        wp_enqueue_script('pe-bootstrap', "https://cdn.jsdelivr.net/npm/bootstrap@{$bs}/dist/js/bootstrap.bundle.min.js", ['jquery'], $bs, true);
        wp_enqueue_style('pe-fontawesome', 'https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/css/all.min.css', [], '6.7.2');

        // anciennes bibliothèques encore utilisées par les écrans d'administration
        wp_enqueue_style('pe-on-off-switch', PE_THEME_URI . '/assets/css/on-off-switch.css', [], PE_THEME_VERSION);
        wp_enqueue_script('pe-on-off-switch', PE_THEME_URI . '/assets/js/vendor/on-off-switch.js', ['jquery'], PE_THEME_VERSION, false);
        wp_enqueue_script('pe-on-off-switch-onload', PE_THEME_URI . '/assets/js/vendor/on-off-switch-onload.js', ['pe-on-off-switch'], PE_THEME_VERSION, false);
        wp_enqueue_script('pe-formhelpers', PE_THEME_URI . '/assets/js/vendor/bootstrap-formhelpers.min.js', ['jquery'], PE_THEME_VERSION, false);
        wp_enqueue_style('pe-colorpicker', 'https://cdnjs.cloudflare.com/ajax/libs/bootstrap-colorpicker/2.5.3/css/bootstrap-colorpicker.min.css', [], '2.5.3');
        wp_enqueue_script('pe-colorpicker', 'https://cdnjs.cloudflare.com/ajax/libs/bootstrap-colorpicker/2.5.3/js/bootstrap-colorpicker.min.js', ['jquery'], '2.5.3', true);

        // jQuery UI fourni par WordPress (remplace jquery-ui 1.9.1 chargé en http://)
        wp_enqueue_script('jquery-ui-sortable');

        $this->enqueueCommon();
    }

    /**
     * Indique si l'écran d'administration courant appartient à l'application
     */
    private function isApplicationAdminScreen(string $hookSuffix): bool
    {
        // tableau de bord WordPress : il contient les widgets de l'application
        if ($hookSuffix === 'index.php') {
            return true;
        }

        $page = isset($_GET['page']) ? sanitize_key(wp_unslash((string) $_GET['page'])) : '';

        return $page !== ''
            && (in_array($page, self::ADMIN_PAGES, true) || preg_match(self::ADMIN_PAGE_PATTERN, $page) === 1);
    }

    // ----------------------------------------
    // commun (public + admin)
    // ----------------------------------------

    /**
     * Fichiers communs au site public et à l'administration
     */
    private function enqueueCommon(): void
    {
        // cartes Leaflet (https obligatoire ; version mise à jour 1.9.2 -> 1.9.4)
        $lf = Config::LEAFLET_VERSION;
        wp_enqueue_style('pe-leaflet', "https://unpkg.com/leaflet@{$lf}/dist/leaflet.css", [], $lf);
        wp_enqueue_script('pe-leaflet', "https://unpkg.com/leaflet@{$lf}/dist/leaflet.js", [], $lf, false);

        // éditeurs de texte riche (avant : balises <script> imprimées à la main)
        wp_enqueue_script('pe-tinymce', 'https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js', [], '6', false);
        wp_enqueue_script('pe-ckeditor', 'https://cdn.jsdelivr.net/npm/@ckeditor/ckeditor5-build-classic@41.4.2/build/ckeditor.js', [], '41.4.2', false);

        // 1) Ajout automatique du nonce à toutes les requêtes AJAX vers admin-ajax.php
        wp_enqueue_script('pe-ajax', PE_THEME_URI . '/assets/js/pe-ajax.js', ['jquery'], $this->version('/assets/js/pe-ajax.js'), false);

        // données transmises au JavaScript :
        //   - PlanifEvent.ajaxUrl / PlanifEvent.nonce : nouveau nom, à utiliser dans le nouveau code ;
        //   - ajaxurl et ajax_object : anciens noms, conservés pour l'ancien JavaScript
        $data = [
            'ajaxUrl'     => admin_url('admin-ajax.php'),
            'nonce'       => wp_create_nonce(Config::AJAX_NONCE_ACTION),
            'nonceField'  => Config::AJAX_NONCE_FIELD,
            'nonceHeader' => Config::AJAX_NONCE_HEADER,
            'themeUrl'    => PE_THEME_URI,
        ];
        wp_add_inline_script('pe-ajax', 'window.PlanifEvent = ' . wp_json_encode($data) . ';', 'before');
        wp_add_inline_script(
            'pe-ajax',
            'window.ajaxurl = window.ajaxurl || PlanifEvent.ajaxUrl;'
            . 'window.ajax_object = { ajaxurl: PlanifEvent.ajaxUrl, security: PlanifEvent.nonce };',
            'before'
        );

        // 2) Petite couche de compatibilité Bootstrap 4 -> 5 pour l'ancien JavaScript
        wp_enqueue_script('pe-bs4-compat', PE_THEME_URI . '/assets/js/bs4-compat.js', ['jquery'], $this->version('/assets/js/bs4-compat.js'), true);

        // fenêtre de confirmation commune + alerte sur les affectations non enregistrées
        wp_enqueue_script('pe-garde-fou', PE_THEME_URI . '/assets/js/pe-garde-fou.js', ['jquery'], $this->version('/assets/js/pe-garde-fou.js'), true);

        // 3) Ancien script principal (handle "script_m" conservé : les pages admin s'en servent)
        wp_enqueue_script('script_m', PE_THEME_URI . '/assets/js/legacy/script.js', ['jquery', 'pe-ajax'], $this->version('/assets/js/legacy/script.js'), false);
    }

    // ----------------------------------------
    // divers
    // ----------------------------------------

    /**
     * Balise Google Analytics (gtag.js), auparavant écrite en dur dans header.php
     */
    public function printGoogleAnalytics(): void
    {
        $id = Config::GA_MEASUREMENT_ID;
        if ($id === '' || (is_user_logged_in() && current_user_can('manage_options'))) {
            return; // pas de suivi des administrateurs
        }
        printf(
            "<script async src=\"https://www.googletagmanager.com/gtag/js?id=%1\$s\"></script>\n"
            . "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}"
            . "gtag('js',new Date());gtag('config','%1\$s');</script>\n",
            esc_attr($id)
        );
    }

    /**
     * Supprime ?ver=x.y.z des fichiers du cœur de WordPress (ne pas révéler la version installée)
     */
    public function removeCoreVersion(string $src): string
    {
        if (str_contains($src, 'wp-includes/js') || str_contains($src, 'wp-includes/css')) {
            $src = remove_query_arg('ver', $src);
        }
        return $src;
    }

    /**
     * Numéro de version d'un fichier = date de modification (force le navigateur à recharger
     * le fichier quand on le modifie, sans vider le cache à la main)
     */
    private function version(string $relativePath): string
    {
        $file = PE_THEME_DIR . $relativePath;
        return is_file($file) ? (string) filemtime($file) : PE_THEME_VERSION;
    }
}
