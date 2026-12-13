<?php
/**
 * Droits sur un événement : créateur, admin (admin_event), responsable de secteur, bénévole
 *
 * remplace isCreatorEvent / isAdminEvent / isResponsableSecteur (les anciennes fonctions appellent cette classe)
 * résultats gardés en cache pendant la requête
 *
 * [V2] nouveau fichier
 * ex : Permissions::currentUserCanManageEvent($eventId) = créateur ou admin de l'événement
 * isResponsable($userId, $eventId, $editionId, $secteurId) pour les responsables de secteur
 */

declare(strict_types=1);

namespace PlanifEvent\Security;

use PlanifEvent\Database\AbstractRepository;
use PlanifEvent\Database\Tables;

defined('ABSPATH') || exit;

final class Permissions extends AbstractRepository
{
    /** @var array<string, bool> cache mémoire "clé de question" -> réponse */
    private static array $cache = [];

    /** L'utilisateur a-t-il créé l'événement ? */
    public function isCreator(int $userId, int $eventId): bool
    {
        if ($userId <= 0 || $eventId <= 0) {
            return false;
        }
        return $this->remember("creator:$userId:$eventId", fn (): bool => $this->exists(
            'SELECT COUNT(*) FROM ' . Tables::events() . ' WHERE user_id = %d AND ide = %d',
            $userId, $eventId
        ));
    }

    /** L'utilisateur est-il administrateur (actif) de l'événement ? */
    public function isAdmin(int $userId, int $eventId): bool
    {
        if ($userId <= 0 || $eventId <= 0) {
            return false;
        }
        return $this->remember("admin:$userId:$eventId", fn (): bool => $this->exists(
            'SELECT COUNT(*) FROM ' . Tables::ADMIN_EVENT . '
              WHERE user_id = %d AND event_id = %d AND date_unaffect IS NULL AND date_delete IS NULL',
            $userId, $eventId
        ));
    }

    /**
     * Peut-il gérer l'événement (configuration, éditions, secteurs, bénévoles) ?
     * = créateur ou administrateur. C'est le test le plus utilisé dans les actions AJAX.
     */
    public function canManageEvent(int $userId, int $eventId): bool
    {
        return $this->isCreator($userId, $eventId) || $this->isAdmin($userId, $eventId);
    }

    /**
     * L'utilisateur est-il responsable de secteur ?
     * Chaque filtre est optionnel : null = "peu importe".
     *   isResponsable(5)              -> responsable de n'importe quel secteur ;
     *   isResponsable(5, 12)          -> ... d'un secteur de l'événement 12 ;
     *   isResponsable(5, 12, 3, 40)   -> ... du secteur 40 pour l'édition 3 de l'événement 12.
     */
    public function isResponsable(int $userId, ?int $eventId = null, ?int $editionId = null, ?int $secteurId = null): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $sql  = 'SELECT COUNT(*) FROM ' . Tables::RESPONSABLE_SECTEUR . ' rs
                   JOIN ' . Tables::SECTEUR . ' s ON s.id = rs.secteur_id
                  WHERE rs.user_id = %d
                    AND rs.date_delete IS NULL AND rs.date_unaffect IS NULL
                    AND s.is_visible = 1 AND s.date_delete IS NULL';
        $args = [$userId];

        // Les filtres sont ajoutés seulement s'ils sont fournis
        foreach (['rs.event_id' => $eventId, 'rs.event_periode_id' => $editionId, 'rs.secteur_id' => $secteurId] as $col => $val) {
            if ($val !== null && $val >= 0) {
                $sql   .= " AND $col = %d";
                $args[] = $val;
            }
        }

        $key = 'resp:' . implode(':', $args);
        return $this->remember($key, fn (): bool => $this->exists($sql, ...$args));
    }

    /** Raccourci pour l'utilisateur connecté */
    public static function currentUserCanManageEvent(int $eventId): bool
    {
        return (new self())->canManageEvent(get_current_user_id(), $eventId);
    }

    /** Mémorise une réponse pour la durée de la requête HTTP. */
    private function remember(string $key, callable $compute): bool
    {
        return self::$cache[$key] ??= (bool) $compute();
    }

    /** Vide le cache (à appeler après avoir ajouté/retiré un administrateur ou un responsable) */
    public static function flush(): void
    {
        self::$cache = [];
    }
}
