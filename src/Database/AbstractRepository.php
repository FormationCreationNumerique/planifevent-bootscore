<?php
/**
 * Classe mère des repositories
 *
 * tout le SQL d'une notion (édition, secteur...) est dans son repository et passe par prepare()
 * on renvoie des stdClass comme $wpdb->get_row(), l'ancien code continue de marcher
 *
 * [V2] nouveau fichier
 * méthodes : row() une ligne, rows() plusieurs, value() une valeur, exists(), transaction()
 * ex : $this->row("SELECT * FROM event_periode WHERE id = %d", $id)
 */

declare(strict_types=1);

namespace PlanifEvent\Database;

use wpdb;

defined('ABSPATH') || exit;

abstract class AbstractRepository
{
    protected wpdb $db;

    public function __construct(?wpdb $db = null)
    {
        global $wpdb;
        $this->db = $db ?? $wpdb;
    }

    /**
     * Une seule ligne (ou null si rien trouvé)
     *
     * @param string $sql  Requête avec des marqueurs %d (entier), %s (texte), %f (décimal).
     * @param mixed  ...$args Valeurs à insérer à la place des marqueurs, dans l'ordre.
     */
    protected function row(string $sql, mixed ...$args): ?object
    {
        $row = $this->db->get_row($args ? $this->db->prepare($sql, ...$args) : $sql);
        return is_object($row) ? $row : null;
    }

    /**
     * Plusieurs lignes (toujours un tableau, éventuellement vide - jamais null)
     *
     * @return list<object>
     */
    protected function rows(string $sql, mixed ...$args): array
    {
        $rows = $this->db->get_results($args ? $this->db->prepare($sql, ...$args) : $sql);
        return is_array($rows) ? $rows : [];
    }

    /** Une seule valeur (ex. un count(*)) */
    protected function value(string $sql, mixed ...$args): ?string
    {
        $v = $this->db->get_var($args ? $this->db->prepare($sql, ...$args) : $sql);
        return $v === null ? null : (string) $v;
    }

    /** Raccourci : une requête count(*) renvoie-t-elle au moins 1 ? */
    protected function exists(string $sql, mixed ...$args): bool
    {
        return (int) $this->value($sql, ...$args) > 0;
    }

    /**
     * Exécute une fonction dans une transaction : tout est enregistré, ou rien
     * En cas d'exception, les modifications sont annulées (rollback) et l'exception remonte
     *
     * Exemple :
     *   $this->transaction(function () { $this->db->update(...); $this->db->insert(...); });
     */
    protected function transaction(callable $work): mixed
    {
        $this->db->query('START TRANSACTION');
        try {
            $result = $work();
            $this->db->query('COMMIT');
            return $result;
        } catch (\Throwable $e) {
            $this->db->query('ROLLBACK');
            throw $e;
        }
    }
}
