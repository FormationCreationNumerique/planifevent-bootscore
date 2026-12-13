<?php
/**
 * Constantes de l'appli
 *
 * l'ancienne classe Config_planif_event hérite de celle-ci (inc/legacy) pour ne rien casser
 *
 * [V2] nouveau fichier
 * on y met les constantes (nonce ajax, préfixes des composants carte / modale...) au lieu de les répéter dans le code
 */

declare(strict_types=1);

namespace PlanifEvent\Core;

defined('ABSPATH') || exit;

class Config
{
    // ---------------------------------------------------------------------
    // constantes historiques (noms conservés pour l'ancien code)
    // ---------------------------------------------------------------------

    /** Préfixe d'URL des profils publics des bénévoles : https://planifevent.fr/profil/<slug> */
    public const __URL_PROFIL = 'profil';

    /** Suffixe des identifiants HTML des cartes Leaflet */
    public const __MAP_SUFFIX = 'containerMap';

    /** Préfixes d'identifiants HTML des composants "carte" et "modale". */
    public const __PREFIX_COMPOSANT_FORM_MAP_EDIT_ALL = 'EditSecteurMainMap_';
    public const __PREFIX_COMPOSANT_FORM_MAP_EDIT_GPS = 'EditSecteurGPSOnly_';
    public const __PREFIX_COMPOSANT_MODAL_ADD_MISSION = 'MapSelector_';
    public const __PREFIX_COMPOSANT_FORM_DATA_SECTEUR = 'SecteurDataTimeDay_';

    // ---------------------------------------------------------------------
    // nouvelles constantes
    // ---------------------------------------------------------------------

    /** Nom de l'action utilisée pour générer / vérifier le nonce AJAX (protection CSRF) */
    public const AJAX_NONCE_ACTION = 'planif_event_security';

    /** Nom du champ POST et de l'en-tête HTTP qui transportent le nonce */
    public const AJAX_NONCE_FIELD  = '_pe_nonce';
    public const AJAX_NONCE_HEADER = 'X-PE-Nonce';

    /** Version de Bootstrap chargée dans l'administration (le front utilise celle de Bootscore) */
    public const BOOTSTRAP_VERSION = '5.3.3';

    /** Version de Leaflet (cartes) */
    public const LEAFLET_VERSION = '1.9.4';

    /**
     * Identifiant Google Analytics (balise gtag)
     * Mettre une chaîne vide pour désactiver le suivi
     */
    public const GA_MEASUREMENT_ID = 'G-STWQKGSDG7';

    /**
     * Mode de contrôle du nonce sur les anciennes actions AJAX :
     *   - 'strict' : une requête sans nonce valide est refusée (recommandé) ;
     *   - 'log'    : la requête passe, mais l'anomalie est écrite dans debug.log
     *                (utile pendant la recette pour repérer un appel JS oublié)
     * Peut être forcé dans wp-config.php : define('PE_AJAX_NONCE_MODE', 'log');
     */
    public static function ajaxNonceMode(): string
    {
        return defined('PE_AJAX_NONCE_MODE') && PE_AJAX_NONCE_MODE === 'log' ? 'log' : 'strict';
    }
}
