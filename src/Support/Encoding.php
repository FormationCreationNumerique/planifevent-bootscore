<?php
/**
 * Encodage pour FPDF (Windows-1252, FPDF ne gère pas l'utf-8 avec ses polices)
 *
 * remplace utf8_decode() (obsolète en PHP 8.2) qui changeait les € et œ en ?
 *
 * [V2] nouveau fichier
 * avant chaque PDF avait sa conversion (utf8_decode, iconv iso-8859-1 ou -2...), maintenant Encoding::toPdf()
 */

declare(strict_types=1);

namespace PlanifEvent\Support;

final class Encoding
{
    /**
     * Texte UTF-8 -> Windows-1252 pour FPDF.
     * Les caractères impossibles à représenter (émojis...) sont translittérés ou supprimés,
     * jamais remplacés par une erreur
     */
    public static function toPdf(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        // texte déjà converti (l'ancien code appelle parfois htmlToText() deux fois sur le même texte) :
        // ce n'est plus de l'UTF-8 valide, on le renvoie tel quel pour ne pas perdre les accents
        if (!mb_check_encoding($text, 'UTF-8')) {
            return $text;
        }

        // //translit : "ę" devient "e" ; //ignore : ce qui reste impossible est retiré
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($converted !== false) {
            return $converted;
        }

        // secours si iconv n'est pas disponible ou échoue (texte déjà en ISO-8859-1...)
        return mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
    }

    /**
     * Remplaçant de utf8_decode() (obsolète en PHP 8.2)
     * Conserve le comportement attendu par FPDF, en mieux (gère €, œ, guillemets typographiques)
     */
    public static function utf8Decode(?string $text): string
    {
        return self::toPdf($text);
    }

    /**
     * Remplaçant de utf8_encode() (obsolète en PHP 8.2) : ISO-8859-1 -> UTF-8.
     */
    public static function utf8Encode(?string $text): string
    {
        return $text === null ? '' : mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1');
    }
}
