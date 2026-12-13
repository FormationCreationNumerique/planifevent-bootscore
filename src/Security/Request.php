<?php
/**
 * Lecture des $_POST / $_GET / $_REQUEST avec le bon type
 *
 * ex : $idEvent = Request::int('idEvent');
 * attention ca ne remplace pas prepare() pour le SQL ni esc_html() a l'affichage
 *
 * [V2] nouveau fichier
 * avant : if (isset($_REQUEST['idEvent']) && !empty(...)) $idEvent = (int)(esc_sql($_REQUEST['idEvent']));
 * chaque méthode fait wp_unslash, nettoie selon le type et renvoie une valeur par défaut si absent
 */

declare(strict_types=1);

namespace PlanifEvent\Security;

defined('ABSPATH') || exit;

final class Request
{
    /** Valeur brute (non nettoyée) - usage interne uniquement */
    private static function raw(string $key): mixed
    {
        return isset($_REQUEST[$key]) ? wp_unslash($_REQUEST[$key]) : null;
    }

    /** Vrai si le champ a été envoyé (même vide) */
    public static function has(string $key): bool
    {
        return isset($_REQUEST[$key]);
    }

    /** Entier (identifiants, quantités). Renvoie $default si absent ou non numérique */
    public static function int(string $key, int $default = 0): int
    {
        $v = self::raw($key);
        return is_scalar($v) && is_numeric($v) ? (int) $v : $default;
    }

    /** Booléen : "1", "true", "on", "yes" -> true */
    public static function bool(string $key, bool $default = false): bool
    {
        $v = self::raw($key);
        if ($v === null) {
            return $default;
        }
        return filter_var($v, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default;
    }

    /** Texte sur une ligne (nom, ville...) : balises HTML et retours à la ligne supprimés */
    public static function text(string $key, string $default = ''): string
    {
        $v = self::raw($key);
        return is_scalar($v) ? sanitize_text_field((string) $v) : $default;
    }

    /** Texte sur plusieurs lignes (commentaire) : balises supprimées, retours à la ligne conservés */
    public static function textarea(string $key, string $default = ''): string
    {
        $v = self::raw($key);
        return is_scalar($v) ? sanitize_textarea_field((string) $v) : $default;
    }

    /** HTML venant d'un éditeur riche (TinyMCE) : seules les balises autorisées dans un article sont gardées */
    public static function html(string $key, string $default = ''): string
    {
        $v = self::raw($key);
        return is_scalar($v) ? wp_kses_post((string) $v) : $default;
    }

    /** Adresse e-mail valide, sinon chaîne vide */
    public static function email(string $key): string
    {
        $v = self::raw($key);
        return is_scalar($v) ? sanitize_email((string) $v) : '';
    }

    /** Clé technique (lettres minuscules, chiffres, - et _). Idéal pour un nom d'option ou d'action */
    public static function key(string $key, string $default = ''): string
    {
        $v = self::raw($key);
        return is_scalar($v) ? sanitize_key((string) $v) : $default;
    }

    /** Date au format aaaa-MM-JJ, sinon null */
    public static function date(string $key): ?string
    {
        $v = self::text($key);
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v);
        return $d && $d->format('Y-m-d') === $v ? $v : null;
    }

    /**
     * Liste d'entiers (ex. cases cochées name="ids[]" ou chaîne "1,2,3")
     *
     * @return list<int>
     */
    public static function intList(string $key): array
    {
        $v = self::raw($key);
        if (is_string($v)) {
            $v = explode(',', $v);
        }
        if (!is_array($v)) {
            return [];
        }
        return array_values(array_filter(array_map('intval', $v), static fn (int $i): bool => $i > 0));
    }
}
