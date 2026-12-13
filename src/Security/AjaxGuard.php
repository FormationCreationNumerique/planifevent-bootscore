<?php
/**
 * Vérif du nonce pour toutes les actions ajax du thème
 *
 * au départ seules 4 actions sur 130 vérifiaient un nonce. plutôt que de reprendre
 * chaque fonction ajax_xxx on contrôle avant qu'elle soit appelée
 * pour savoir si l'action est a nous on regarde (Reflection) dans quel fichier est la fonction :
 * si c'est dans le thème on vérifie, sinon (plugins, wp) on laisse passer
 * pdf_ / xls_ / csv_ : ce sont des liens directs, pas de nonce (les droits sont vérifiés dans la fonction)
 *
 * [V2] nouveau fichier
 * côté JS le nonce est ajouté tout seul à chaque $.ajax par assets/js/pe-ajax.js (en-tête X-PE-Nonce)
 * les visiteurs non connectés (pages d'inscription) ne sont pas contrôlés : pas de session à détourner
 * Config::ajaxNonceMode() = 'log' permet de seulement tracer dans debug.log pendant les tests
 */

declare(strict_types=1);

namespace PlanifEvent\Security;

use PlanifEvent\Core\Config;
use ReflectionFunction;
use ReflectionMethod;
use Throwable;

defined('ABSPATH') || exit;

final class AjaxGuard
{
    /** Actions de simple lecture/téléchargement (liens directs), exemptées de nonce */
    private const EXEMPT_PREFIXES = ['pdf_', 'xls_', 'csv_'];

    public function register(): void
    {
        // admin_init est exécuté par admin-ajax.php juste avant de lancer l'action demandée
        add_action('admin_init', [$this, 'verify'], 1);
    }

    /**
     * Vérifie le nonce si la requête courante est une action AJAX du thème
     */
    public function verify(): void
    {
        // visiteur non connecté (pages d'inscription publiques) : une attaque CSRF n'a pas de sens
        // sans session à détourner, et un nonce mis en cache par un plugin de cache bloquerait
        // l'inscription. Le contrôle ne s'applique donc qu'aux utilisateurs connectés
        if (!wp_doing_ajax() || !is_user_logged_in()) {
            return;
        }

        // ATTENTION : pas de sanitize_key() ici : elle met le nom en minuscules, or les actions du thème
        // sont en camelCase (BDD_setIsBlocked) - elles n'auraient alors jamais été contrôlées
        // on garde le nom exact, en refusant tout caractère autre que lettres, chiffres et "_".
        $action = isset($_REQUEST['action']) && is_string($_REQUEST['action']) ? wp_unslash($_REQUEST['action']) : '';
        if (!preg_match('/^\w+$/', $action) || $this->isExempt($action) || !$this->belongsToTheme($action)) {
            return;
        }

        if ($this->hasValidNonce()) {
            return;
        }

        // nonce absent ou expiré
        if (Config::ajaxNonceMode() === 'log') {
            // mode recette : on laisse passer mais on garde une trace pour corriger le JavaScript
            error_log(sprintf('[PlanifEvent] Action AJAX "%s" appelée sans nonce valide (mode log).', $action));
            return;
        }

        wp_send_json_error(
            [
                'code'    => 'pe_invalid_nonce',
                'message' => __('Votre session a expiré. Merci de recharger la page puis de recommencer.', 'planifevent'),
            ],
            403
        );
    }

    /**
     * Le nonce est lu dans l'en-tête X-PE-Nonce (ajouté par assets/js/pe-ajax.js)
     * ou, à défaut, dans le champ _pe_nonce / security des données envoyées
     */
    private function hasValidNonce(): bool
    {
        $candidates = [
            $_SERVER['HTTP_X_PE_NONCE'] ?? null,
            $_REQUEST[Config::AJAX_NONCE_FIELD] ?? null,
            $_REQUEST['security'] ?? null, // ancien nom utilisé par ajax_object.security
        ];

        foreach ($candidates as $nonce) {
            if (is_string($nonce) && $nonce !== ''
                && wp_verify_nonce(sanitize_text_field(wp_unslash($nonce)), Config::AJAX_NONCE_ACTION)) {
                return true;
            }
        }
        return false;
    }

    private function isExempt(string $action): bool
    {
        foreach (self::EXEMPT_PREFIXES as $prefix) {
            if (str_starts_with($action, $prefix)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Vrai si au moins une fonction branchée sur wp_ajax_<action> (ou wp_ajax_nopriv_<action>)
     * est définie dans un fichier du thème
     */
    private function belongsToTheme(string $action): bool
    {
        global $wp_filter;

        $hook = 'wp_ajax_' . $action; // verify() n'est appelé que pour un utilisateur connecté
        if (empty($wp_filter[$hook])) {
            return false;
        }

        $themeDir = wp_normalize_path(PE_THEME_DIR);

        foreach ($wp_filter[$hook]->callbacks as $callbacks) {
            foreach ($callbacks as $callback) {
                $file = $this->callbackFile($callback['function']);
                if ($file !== null && str_starts_with(wp_normalize_path($file), $themeDir)) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Retourne le fichier PHP qui définit une fonction de rappel (callback), ou null
     *
     * @param mixed $callback 'nom_fonction' | [objet, 'methode'] | ['Classe', 'methode'] | Closure
     */
    private function callbackFile(mixed $callback): ?string
    {
        try {
            if (is_string($callback) && function_exists($callback)) {
                return (new ReflectionFunction($callback))->getFileName() ?: null;
            }
            if (is_array($callback) && count($callback) === 2) {
                return (new ReflectionMethod($callback[0], (string) $callback[1]))->getFileName() ?: null;
            }
            if ($callback instanceof \Closure) {
                return (new ReflectionFunction($callback))->getFileName() ?: null;
            }
        } catch (Throwable) {
            // callback invalide : on considère qu'il n'est pas à nous
        }
        return null;
    }
}
