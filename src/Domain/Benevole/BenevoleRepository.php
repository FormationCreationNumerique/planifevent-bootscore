<?php
/**
 * Benevoles : inscriptions a une édition (events_inscrit) et infos user_plus
 *
 * [V2] nouveau fichier
 * points() corrige l'ancienne requête invalide quand un événement était précisé
 * ensureInscrit() : inscrit à l'édition un bénévole qu'on affecte s'il ne l'était pas encore
 */

declare(strict_types=1);

namespace PlanifEvent\Domain\Benevole;

use PlanifEvent\Database\AbstractRepository;
use PlanifEvent\Database\Tables;

defined('ABSPATH') || exit;

final class BenevoleRepository extends AbstractRepository
{
    /** Points obtenus par mission (base du calcul : 40 × (1 + ratio de difficulté)) */
    private const POINTS_PAR_MISSION = 40;

    /**
     * Le bénévole est-il inscrit (inscription active) à cette édition ?
     * Remplace isInscritOfPeriodeEvent()
     */
    public function isInscritEdition(int $userId, int $eventId, int $editionId): bool
    {
        return $userId > 0 && $eventId > 0 && $editionId > 0 && $this->exists(
            'SELECT COUNT(*) FROM ' . Tables::INSCRIPTION . '
              WHERE user_id = %d AND event_id = %d AND event_periode_id = %d
                AND date_unaffect IS NULL AND date_delete IS NULL',
            $userId, $eventId, $editionId
        );
    }

    /**
     * Inscrit à une autre édition du même événement ? (permet de proposer la réinscription)
     * Remplace isInscritOfEventNotPeriode()
     */
    public function isInscritAutreEdition(int $userId, int $eventId, int $editionId): bool
    {
        return $userId > 0 && $eventId > 0 && $editionId > 0 && $this->exists(
            'SELECT COUNT(*) FROM ' . Tables::INSCRIPTION . '
              WHERE user_id = %d AND event_id = %d AND event_periode_id != %d
                AND date_unaffect IS NULL AND date_delete IS NULL',
            $userId, $eventId, $editionId
        );
    }

    /**
     * Le bénévole est-il marqué "bénévole" (statut URSSAF) pour cette édition ?
     * Remplace isBenevole()
     */
    public function isStatutBenevole(int $userId, int $eventId, int $editionId): bool
    {
        return (int) $this->value(
            'SELECT IFNULL(is_benevole, 0) FROM ' . Tables::INSCRIPTION . '
              WHERE user_id = %d AND event_id = %d AND event_periode_id = %d',
            $userId, $eventId, $editionId
        ) === 1;
    }

    /**
     * Total des points "jeu" d'un bénévole (toutes missions, ou filtré par événement / édition)
     * Remplace getPointBenevole()
     *
     * Correction de bug : l'ancienne requête oubliait le mot-clé AND devant les filtres
     * optionnels ("... AND a.userId = 5 a.event_id = 12") -> erreur SQL et 0 point affiché
     * dès qu'un événement était précisé
     */
    public function points(int $userId, ?int $eventId = null, ?int $editionId = null): int
    {
        if ($userId <= 0) {
            return 0;
        }

        $sql = 'SELECT IFNULL(ROUND(SUM(' . self::POINTS_PAR_MISSION . ' * (1 + d.ratio))), 0)
                  FROM ' . Tables::AFFECTATION . ' a
                  JOIN ' . Tables::CRENEAU . ' p ON p.id = a.planningId
                  JOIN ' . Tables::SECTEUR . ' s ON s.id = p.secteur
                  JOIN ' . Tables::SECTEUR_EDITION . ' sp ON sp.secteur_id = s.id AND sp.event_periode_id = a.event_periode_id
                  JOIN ' . Tables::DIFFICULTE . ' d ON d.id = sp.difficulty_id
                  JOIN ' . Tables::events() . ' e ON e.ide = a.event_id AND e.moderateur_bloc_jeton = 0
                 WHERE a.userId = %d';
        $args = [$userId];

        if ($eventId) {
            $sql   .= ' AND a.event_id = %d';
            $args[] = $eventId;
        }
        if ($editionId) {
            $sql   .= ' AND a.event_periode_id = %d';
            $args[] = $editionId;
        }

        return (int) $this->value($sql, ...$args);
    }

    /**
     * Inscrit un bénévole à une édition à la place du bénévole (quand un organisateur ou un responsable
     * l'affecte à un créneau d'une édition à laquelle il n'était pas encore inscrit)
     * Remplace applyInscriptionByManagerOfPeriodeEvent(). Ne fait rien s'il est déjà inscrit
     */
    public function ensureInscrit(int $userId, int $eventId, int $editionId): void
    {
        if ($this->isInscritEdition($userId, $eventId, $editionId)) {
            return;
        }
        $this->db->insert(
            Tables::INSCRIPTION,
            [
                'user_id'          => $userId,
                'event_id'         => $eventId,
                'event_periode_id' => $editionId,
                'date_inscrit'     => current_time('mysql'),
                'date_update'      => null,
                'date_validate'    => null,
            ]
        );
    }

    /**
     * Le bénévole a modifié lui-même son agenda : on note la date et on retire la validation
     * de l'organisateur (qui devra revalider)
     */
    public function markAgendaChangedByBenevole(int $userId, int $eventId, int $editionId): void
    {
        $this->db->update(
            Tables::INSCRIPTION,
            ['date_update' => current_time('mysql'), 'date_validate' => null],
            ['user_id' => $userId, 'event_id' => $eventId, 'event_periode_id' => $editionId]
        );
    }
}
