<?php
/**
 * Fonctions utilitaires communes (PDF, téléphones, chargement composer)
 *
 * avant elles étaient copiées dans plusieurs fichiers
 *
 * [V2] nouveau fichier
 * pe_telephones_utilisateur() : mobile / fixe d'un utilisateur sans doublon (PDF des secteurs)
 * pe_require_composer_library() : message clair si le dossier vendor/ manque sur le serveur
 */

defined('ABSPATH') || exit;

use PlanifEvent\Support\Encoding;

if (!function_exists('htmlToText')) {
    /**
     * Texte HTML/UTF-8 -> texte brut encodé pour FPDF (Windows-1252)
     * Les entités (&eacute; ...) sont décodées avant conversion
     */
    function htmlToText($txt)
    {
        return Encoding::toPdf(html_entity_decode((string) $txt, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}

if (!function_exists('txtentities')) {
    /** Décode les entités HTML puis encode pour FPDF. */
    function txtentities($html)
    {
        return htmlToText($html);
    }
}

if (!function_exists('hex2dec')) {
    /**
     * Couleur HTML "#3FE5AA" -> ['R' => 63, 'V' => 229, 'B' => 170] (format attendu par FPDF_HTML)
     */
    function hex2dec($couleur = '#000000')
    {
        $hex = ltrim((string) $couleur, '#');
        return [
            'R' => hexdec(substr($hex, 0, 2)),
            'V' => hexdec(substr($hex, 2, 2)),
            'B' => hexdec(substr($hex, 4, 2)),
        ];
    }
}

if (!function_exists('px2mm')) {
    /** Pixels -> millimètres (à 72 points par pouce) */
    function px2mm($px)
    {
        return (float) $px * 25.4 / 72;
    }
}

if (!function_exists('pe_require_composer_library')) {
    /**
     * Vérifie qu'une bibliothèque installée par Composer est disponible ; sinon arrête
     * proprement avec un message clair (au lieu d'une "Fatal error: Class not found")
     *
     * @param string $class Classe à tester, ex. \PhpOffice\PhpSpreadsheet\IOFactory::class
     */
    function pe_require_composer_library(string $class): void
    {
        if (!class_exists($class)) {
            wp_die(
                esc_html__('Bibliothèque manquante. Lancez « composer install » dans le dossier du thème planifevent-bootscore.', 'planifevent')
                . '<br><code>' . esc_html($class) . '</code>',
                esc_html__('PlanifEvent — installation incomplète', 'planifevent'),
                ['response' => 500]
            );
        }
    }
}

if (!function_exists('pe_telephones_utilisateur')) {
    /**
     * Téléphones d'un utilisateur (table user_plus), prêts à imprimer, sans doublon
     *
     *   - mobile et fixe différents -> "06 11 22 33 44 / 04 66 00 00 00"
     *   - un seul renseigné, ou le même numéro saisi deux fois -> un seul numéro
     *   - aucun -> chaîne vide
     *
     * Les numéros sont comparés sans espaces, points ni tirets ("06.11" = "06 11")
     *
     * [V2] Remplace la lecture des listes GROUP_CONCAT(distinct phoneFixe/phoneMobile) dans les PDF :
     * ces listes se décalaient (le numéro d'un responsable pouvait s'afficher en face d'un autre)
     * et le même numéro apparaissait deux fois
     *
     * @param int    $userId    identifiant WordPress de l'utilisateur
     * @param string $separator séparateur entre deux numéros différents
     */
    function pe_telephones_utilisateur($userId, $separator = ' / ')
    {
        global $wpdb;

        $row = $wpdb->get_row($wpdb->prepare(
            'SELECT phoneMobile, phoneFixe FROM user_plus WHERE userIdWP = %d LIMIT 1',
            (int) $userId
        ));
        return $row ? pe_format_telephones($row->phoneMobile, $row->phoneFixe, $separator) : '';
    }
}

if (!function_exists('pe_format_telephones')) {
    /**
     * Assemble un numéro mobile et un numéro fixe sans doublon (voir pe_telephones_utilisateur())
     *
     * @param string|null $mobile
     * @param string|null $fixe
     */
    function pe_format_telephones($mobile, $fixe, $separator = ' / ')
    {
        $numeros = array();
        foreach (array($mobile, $fixe) as $numero) {
            $numero = trim((string) $numero);
            $cle    = preg_replace('/\D/', '', $numero); // uniquement les chiffres, pour comparer
            if ($numero !== '' && $cle !== '' && !isset($numeros[$cle])) {
                $numeros[$cle] = $numero;
            }
        }
        return implode($separator, $numeros);
    }
}
