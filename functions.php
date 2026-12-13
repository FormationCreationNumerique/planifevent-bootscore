<?php
/**
 * PlanifEvent - functions.php du thème enfant Bootscore
 *
 * tout le code est rangé dans src/ (autoload PSR-4), ici on ne fait que lancer le thème
 *  src/Core      : démarrage, config, css/js
 *  src/Security  : nonce ajax, droits, lecture des $_POST/$_GET
 *  src/Database  : classe mère des repositories
 *  src/Domain    : Evenement, Edition, Jour, Secteur, Benevole, Affectation
 *  src/Ajax      : actions ajax passées en classes
 *  inc/legacy    : ancien code (functions.php / function_ajax.php) remis à niveau PHP 8.3
 *
 * [V2] nouveau functions.php : l'ancien (plus de 5 000 lignes) est devenu inc/legacy/functions.php
 * ordre de chargement : vendor/autoload.php (composer) si présent, sinon notre Autoloader,
 * puis Theme::boot() qui charge inc/legacy et branche les services de src/
 */

// sécurité : on refuse l'accès direct à ce fichier (hors WordPress)
defined('ABSPATH') || exit;

// chemin absolu et URL du thème, utilisés partout pour les include et les assets
// (On n'utilise plus d'include relatif du type include PE_THEME_DIR . '/views/components/x.php'qui dépend du dossier courant.)
define('PE_THEME_DIR', __DIR__);
define('PE_THEME_URI', get_stylesheet_directory_uri());
define('PE_THEME_VERSION', '2.0.0');

/*
 * 1) Autoload des classes
 *    - Si "composer install" a été lancé : vendor/autoload.php charge nos classes ET les bibliothèques
 *      (PhpSpreadsheet, FPDF, QR code)
 *    - Sinon, notre petit autoloader charge au moins nos propres classes, pour que le site fonctionne ;
 *      seuls les exports Excel / PDF / QR code afficheront un message demandant de lancer Composer
 */
if (is_readable(PE_THEME_DIR . '/vendor/autoload.php')) {
    require_once PE_THEME_DIR . '/vendor/autoload.php';
} else {
    require_once PE_THEME_DIR . '/src/Core/Autoloader.php';
    \PlanifEvent\Core\Autoloader::register('PlanifEvent\\', PE_THEME_DIR . '/src/');
}

// 2) Démarrage de l'application (voir src/Core/Theme.php)
\PlanifEvent\Core\Theme::boot();
