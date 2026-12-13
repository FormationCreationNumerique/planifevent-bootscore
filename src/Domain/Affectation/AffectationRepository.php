<?php
/**
 * Affectations (table agenda) : un bénévole sur un créneau (planning) d'une activité
 *
 * [V2] nouveau fichier
 * updateAutoLock() : verrouillage automatique quand un créneau atteint son quota max
 */

declare(strict_types=1);

namespace PlanifEvent\Domain\Affectation;

use PlanifEvent\Database\AbstractRepository;
use PlanifEvent\Database\Tables;
use RuntimeException;

defined('ABSPATH') || exit;

final class AffectationRepository extends AbstractRepository
{
    /** Identifiants réservés (administrateur WordPress et ancien compte "gestionnaire") : jamais affectés */
    public const RESERVED_USER_MAX_ID = 2;

    // ----------------------------------------
    // lecture
    // ----------------------------------------

    /** Nombre de bénévoles distincts affectés à un créneau pour une édition */
    public function countBenevolesOnCreneau(int $creneauId, int $editionId): int
    {
        return (int) $this->value(
            'SELECT COUNT(DISTINCT userId) FROM ' . Tables::AFFECTATION . '
              WHERE planningId = %d AND event_periode_id = %d',
            $creneauId, $editionId
        );
    }

    /**
     * Agenda d'un bénévole pour une édition : jour, horaire, secteur de chaque affectation,
     * trié chronologiquement
     *
     * @return list<object> { dateDay, horaire, secteur_id, secteur_name, planningId }
     */
    public function agendaOfBenevole(int $userId, int $editionId): array
    {
        return $this->rows(
            'SELECT pc.dateDay, p.horaire, s.id AS secteur_id, s.name AS secteur_name, a.planningId
               FROM ' . Tables::AFFECTATION . ' a
               JOIN ' . Tables::CRENEAU . ' p   ON p.id = a.planningId
               JOIN ' . Tables::JOUR . ' pc     ON pc.id = p.jour
               JOIN ' . Tables::SECTEUR . ' s   ON s.id = p.secteur AND s.date_delete IS NULL
              WHERE a.userId = %d AND a.event_periode_id = %d
              ORDER BY pc.dateDay, p.horaire',
            $userId, $editionId
        );
    }

    /** Le bénévole a-t-il au moins une affectation sur cette édition ? */
    public function hasAffectation(int $userId, int $editionId): bool
    {
        return $this->exists(
            'SELECT COUNT(*) FROM ' . Tables::AFFECTATION . ' WHERE userId = %d AND event_periode_id = %d',
            $userId, $editionId
        );
    }

    /**
     * Agenda d'un bénévole, jour par jour, réparti en matin / après-midi / soir,
     * pour l'affichage en tableau (ancienne action getCalendarByUser)
     *
     * @return list<object> { label_jour, color_day, matin, aprem, soir } - matin/aprem/soir :
     *         listes "horaire|horaire_fin|nom du secteur" séparées par des sauts de ligne
     */
    public function calendarOfBenevole(int $userId, int $eventId, int $editionId): array
    {
        // un créneau par ligne : "08:30|10:00|Buvette". Le HTML est construit en PHP, avec échappement
        $slot = static fn (string $alias): string =>
            "GROUP_CONCAT(DISTINCT CASE WHEN {$alias}.horaire IS NOT NULL THEN
                CONCAT(TIME_FORMAT({$alias}.horaire, '%%Hh%%i'), '|', IFNULL(TIME_FORMAT({$alias}.horaire_fin, '%%Hh%%i'), ''), '|', s.name)
             END ORDER BY {$alias}.horaire SEPARATOR '\n')";

        return $this->rows(
            'SELECT pc.label_jour, pc.color_day,
                    ' . $slot('pmatin') . ' AS matin,
                    ' . $slot('paprem') . ' AS aprem,
                    ' . $slot('psoir') . '  AS soir
               FROM ' . Tables::JOUR . ' pc
               JOIN ' . Tables::CRENEAU . ' p ON p.jour = pc.id
               JOIN ' . Tables::SECTEUR . ' s ON s.id = p.secteur AND s.is_visible = 1 AND s.date_delete IS NULL
               LEFT JOIN ' . Tables::AFFECTATION . ' a
                      ON a.planningId = p.id AND a.event_id = %d AND a.event_periode_id = %d AND a.userId = %d
               LEFT JOIN ' . Tables::CRENEAU . " pmatin ON pmatin.id = a.planningId AND pmatin.horaire BETWEEN '00:00' AND '11:59'
               LEFT JOIN " . Tables::CRENEAU . " paprem ON paprem.id = a.planningId AND paprem.horaire BETWEEN '12:00' AND '18:59'
               LEFT JOIN " . Tables::CRENEAU . " psoir  ON psoir.id  = a.planningId AND psoir.horaire  BETWEEN '19:00:00' AND '24:00:00'
              WHERE pc.is_visible = 1 AND pc.event_id = %d AND pc.event_periode_id = %d
              GROUP BY pc.id, pc.label_jour, pc.color_day, pc.ordre
              ORDER BY pc.ordre",
            $eventId, $editionId, $userId, $eventId, $editionId
        );
    }

    // ----------------------------------------
    // contrôles (anti-falsification des identifiants envoyés par le navigateur)
    // ----------------------------------------

    /**
     * Ne garde que les créneaux qui appartiennent vraiment à l'édition (et au secteur, si précisé)
     * Sans ce filtre, un utilisateur pourrait s'affecter (ou affecter quelqu'un) à un créneau
     * d'un autre événement en modifiant les identifiants envoyés
     *
     * @param list<int> $creneauIds
     * @return list<int>
     */
    public function filterCreneauxOfEdition(array $creneauIds, int $eventId, int $editionId, ?int $secteurId = null): array
    {
        $creneauIds = array_values(array_unique(array_filter(array_map('intval', $creneauIds), static fn (int $i): bool => $i > 0)));
        if ($creneauIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($creneauIds), '%d'));
        $sql = 'SELECT p.id FROM ' . Tables::CRENEAU . ' p
                  JOIN ' . Tables::JOUR . ' pc ON pc.id = p.jour
                 WHERE pc.event_id = %d AND pc.event_periode_id = %d
                   AND p.id IN (' . $placeholders . ')';
        $args = [$eventId, $editionId, ...$creneauIds];

        if ($secteurId !== null) {
            $sql   .= ' AND p.secteur = %d';
            $args[] = $secteurId;
        }

        return array_map(static fn (object $r): int => (int) $r->id, $this->rows($sql, ...$args));
    }

    /**
     * Ne garde que de vrais identifiants de bénévoles (entiers > 2, sans doublon)
     *
     * @param array<mixed> $userIds
     * @return list<int>
     */
    public static function cleanUserIds(array $userIds): array
    {
        return array_values(array_unique(array_filter(
            array_map('intval', $userIds),
            static fn (int $id): bool => $id > self::RESERVED_USER_MAX_ID
        )));
    }

    // ----------------------------------------
    // écriture
    // ----------------------------------------

    /**
     * Remplace toutes les affectations d'un bénévole sur une édition par la liste fournie
     * Utilisé par l'écran "agenda du bénévole" (BDD_updateAgenda)
     *
     * @param list<int> $creneauIds créneaux déjà filtrés par filterCreneauxOfEdition()
     */
    public function replaceForBenevole(int $userId, int $eventId, int $editionId, array $creneauIds): void
    {
        $this->transaction(function () use ($userId, $eventId, $editionId, $creneauIds): void {
            $this->check($this->db->delete(
                Tables::AFFECTATION,
                ['userId' => $userId, 'event_id' => $eventId, 'event_periode_id' => $editionId],
                ['%d', '%d', '%d']
            ));
            foreach ($creneauIds as $creneauId) {
                $this->insert($creneauId, $userId, $eventId, $editionId);
            }
        });

        foreach ($creneauIds as $creneauId) {
            $this->updateAutoLock($creneauId, $eventId, $editionId);
        }
    }

    /**
     * Remplace la liste des bénévoles d'un créneau (écran "fiche secteur")
     *
     * @param list<int> $userIds bénévoles déjà nettoyés par cleanUserIds()
     */
    public function replaceForCreneau(int $creneauId, int $eventId, int $editionId, array $userIds): void
    {
        $this->transaction(function () use ($creneauId, $eventId, $editionId, $userIds): void {
            $this->check($this->db->delete(
                Tables::AFFECTATION,
                ['planningId' => $creneauId, 'event_id' => $eventId, 'event_periode_id' => $editionId],
                ['%d', '%d', '%d']
            ));
            foreach ($userIds as $userId) {
                $this->insert($creneauId, $userId, $eventId, $editionId);
            }
        });

        $this->updateAutoLock($creneauId, $eventId, $editionId);
    }

    /**
     * Verrouillage automatique : si le créneau a l'option "auto_lock" et que son quota
     * maximum est atteint, il est verrouillé (plus d'inscription possible)
     * Remplace checkAutoVerrouAffectation(). Un créneau verrouillé à la main n'est jamais déverrouillé
     */
    public function updateAutoLock(int $creneauId, int $eventId, int $editionId): void
    {
        $c = $this->row(
            'SELECT p.quota_max, p.locked,
                    (SELECT COUNT(*) FROM ' . Tables::AFFECTATION . ' a
                      WHERE a.planningId = p.id AND a.event_id = %d AND a.event_periode_id = %d) AS nb
               FROM ' . Tables::CRENEAU . ' p
              WHERE p.id = %d AND p.auto_lock = 1',
            $eventId, $editionId, $creneauId
        );

        if ($c !== null && (int) $c->locked === 0) {
            $this->db->update(
                Tables::CRENEAU,
                ['locked' => (int) $c->nb >= (int) $c->quota_max ? 1 : 0],
                ['id' => $creneauId],
                ['%d'],
                ['%d']
            );
        }
    }

    // ---------------------------------------------------------------------

    private function insert(int $creneauId, int $userId, int $eventId, int $editionId): void
    {
        $this->check($this->db->insert(
            Tables::AFFECTATION,
            ['planningId' => $creneauId, 'userId' => $userId, 'event_id' => $eventId, 'event_periode_id' => $editionId],
            ['%d', '%d', '%d', '%d']
        ));
    }

    /**
     * $wpdb ne lève pas d'exception en cas d'erreur SQL : il renvoie false
     * On en lève une, pour que transaction() annule tout (rollback)
     */
    private function check(int|bool $result): void
    {
        if ($result === false) {
            throw new RuntimeException('Erreur SQL : ' . $this->db->last_error);
        }
    }
}
