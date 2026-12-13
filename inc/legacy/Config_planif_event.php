<?php
/**
 * Ancienne classe de configuration, conservée pour compatibilité.
 *
 * Toutes les constantes sont maintenant déclarées dans src/Core/Config.php.
 * Grâce à l'héritage, Config_planif_event::__URL_PROFIL fonctionne toujours.
 * Dans le nouveau code, utiliser directement \PlanifEvent\Core\Config.
 *
 * @deprecated 2.0.0 Utiliser \PlanifEvent\Core\Config
 */

defined('ABSPATH') || exit;

if (!class_exists('Config_planif_event', false)) {
    class Config_planif_event extends \PlanifEvent\Core\Config
    {
    }
}
