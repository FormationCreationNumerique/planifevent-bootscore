<?php
/**
 * Droits sur les exports qui n'avaient aucun contrôle
 *
 * n'importe quel bénévole connecté pouvait sortir la liste des bénévoles d'un autre
 * event en changeant l'id dans l'url. on bloque ici en attendant de réécrire ces exports
 * coupe aussi l'affichage des erreurs php pour ne pas casser les fichiers téléchargés
 *
 * [V2] nouveau fichier
 * branché sur admin_init (priorité 2, juste après AjaxGuard), donc avant la fonction ajax_pdf_xxx / ajax_xls_xxx
 * monte aussi la mémoire à 512M pour les exports excel (la liste toutes éditions dépassait 128M)
 */

declare(strict_types=1);

namespace PlanifEvent\Security;

defined('ABSPATH') || exit;

final class ExportGuard
{
    /** Exports d'un événement (paramètre ide) : réservés à ceux qui l'organisent */
    private const EVENT_EXPORTS = ['xls_planning'];

    /**
     * Exports historiques sans filtre d'événement (requêtes sur toute la base,
     * écrites pour une édition précise) : réservés aux administrateurs du site
     */
    private const SITE_ADMIN_EXPORTS = ['xls_planning_secteur', 'csv_pull', 'csv_benevole'];

    public function register(): void
    {
        add_action('admin_init', [$this, 'check'], 2); // juste après AjaxGuard (priorité 1)
    }

    public function check(): void
    {
        if (!wp_doing_ajax()) {
            return;
        }
        $action = isset($_REQUEST['action']) && is_string($_REQUEST['action']) ? $_REQUEST['action'] : '';

        // téléchargements (PDF, Excel, CSV) : aucun message PHP ne doit être écrit dans le fichier
        // en mode débogage, un simple avertissement "Deprecated" affiché avant le PDF suffit à le
        // casser (FPDF : "Some data has already been output"). Les erreurs restent écrites dans
        // debug.log si WP_DEBUG_LOG est actif
        if (preg_match('/^(pdf|xls|csv)_/', $action) === 1) {
            ini_set('display_errors', '0');

            // Les exports Excel chargent un modèle complet en mémoire : on relève la limite (128 Mo
            // ne suffisaient pas pour la liste "toutes éditions")
            if (str_starts_with($action, 'xls_') && wp_convert_hr_to_bytes((string) ini_get('memory_limit')) < 512 * MB_IN_BYTES) {
                @ini_set('memory_limit', '512M');
            }

        }

        if (in_array($action, self::SITE_ADMIN_EXPORTS, true) && !current_user_can('manage_options')) {
            $this->deny();
        }

        if (in_array($action, self::EVENT_EXPORTS, true)) {
            $userId  = get_current_user_id();
            $eventId = Request::int('ide');
            $perm    = new Permissions();
            if (!$perm->canManageEvent($userId, $eventId) && !$perm->isResponsable($userId, $eventId)) {
                $this->deny();
            }
        }
    }

    private function deny(): never
    {
        wp_die(
            esc_html__("Vous n'avez pas les droits pour télécharger cet export.", 'planifevent'),
            esc_html__('Accès refusé', 'planifevent'),
            ['response' => 403]
        );
    }
}
