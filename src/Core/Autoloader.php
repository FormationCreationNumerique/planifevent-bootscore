<?php
/**
 * Autoload des classes PlanifEvent\... dans src/
 *
 * utilisé si vendor/autoload.php (composer) n'est pas là
 *
 * [V2] nouveau fichier
 * PlanifEvent\Security\AjaxGuard -> src/Security/AjaxGuard.php (même règle que composer, PSR-4)
 */

declare(strict_types=1);

namespace PlanifEvent\Core;

defined('ABSPATH') || exit;

final class Autoloader
{
    /**
     * Enregistre l'autoloader auprès de PHP.
     *
     * @param string $prefix  Préfixe d'espace de noms géré (ex. "PlanifEvent\\").
     * @param string $baseDir Dossier racine des classes (ex. ".../src/").
     */
    public static function register(string $prefix, string $baseDir): void
    {
        spl_autoload_register(static function (string $class) use ($prefix, $baseDir): void {
            // La classe demandée n'est pas à nous : on laisse les autres autoloaders s'en occuper
            if (!str_starts_with($class, $prefix)) {
                return;
            }

            // "PlanifEvent\Domain\Edition\Edition" -> "Domain/Edition/Edition.php"
            $relative = substr($class, strlen($prefix));
            $file     = $baseDir . str_replace('\\', '/', $relative) . '.php';

            if (is_readable($file)) {
                require_once $file;
            }
        });
    }
}
