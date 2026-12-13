<?php
/**
 * Démarrage du thème
 *
 * on charge d'abord l'ancien code (inc/legacy) car les templates utilisent encore
 * ses fonctions globales (getEvent, isAdminEvent...), puis les services en POO.
 * pour ajouter un service : une classe avec register() + l'ajouter dans services
 *
 * [V2] nouveau fichier
 * chaque service est instancié une fois puis register() pose ses add_action / add_filter
 * AjaxGuard (priorité 1) et ExportGuard (priorité 2) passent sur admin_init avant les fonctions ajax
 */

declare(strict_types=1);

namespace PlanifEvent\Core;

use PlanifEvent\Ajax\AjaxRegistry;
use PlanifEvent\Security\AjaxGuard;
use PlanifEvent\Security\ExportGuard;

defined('ABSPATH') || exit;

final class Theme
{
    /**
     * Services démarrés au chargement du thème
     * Chaque classe doit posséder une méthode publique register(): void
     *
     * @var list<class-string>
     */
    private const SERVICES = [
        Assets::class,        // CSS / JS du site et de l'administration
        Layout::class,        // personnalisation de l'en-tête et du pied de page Bootscore
        HeroGallery::class,   // galerie d'images en parallaxe du bandeau d'accueil
        AjaxGuard::class,     // contrôle centralisé du nonce sur toutes les actions AJAX du thème
        ExportGuard::class,   // droits sur les exports qui n'en vérifiaient aucun
        AjaxRegistry::class,  // actions AJAX réécrites en classes
    ];

    /** Empêche un double démarrage (si functions.php était inclus deux fois) */
    private static bool $booted = false;

    /**
     * Point d'entrée unique, appelé depuis functions.php
     */
    public static function boot(): void
    {
        if (self::$booted) {
            return;
        }
        self::$booted = true;

        self::loadLegacy();

        foreach (self::SERVICES as $serviceClass) {
            (new $serviceClass())->register();
        }

        // traductions éventuelles du thème enfant (dossier languages/)
        add_action('after_setup_theme', static function (): void {
            load_child_theme_textdomain('planifevent', PE_THEME_DIR . '/languages');
        });
    }

    /**
     * Charge l'ancien code (corrigé pour PHP 8.3)
     * À mesure que les fonctions sont migrées vers src/, ces fichiers maigrissent
     */
    private static function loadLegacy(): void
    {
        $legacyDir = PE_THEME_DIR . '/inc/legacy/';

        require_once $legacyDir . 'Config_planif_event.php'; // constantes historiques
        require_once $legacyDir . 'compat.php';              // fonctions utilitaires partagées (PDF, encodage)
        require_once $legacyDir . 'functions.php';           // ancien functions.php
        require_once $legacyDir . 'ajax.php';                // ancien function_ajax.php
    }
}
