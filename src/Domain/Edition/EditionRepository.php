<?php
/**
 * Éditions (= periodes, table event_periode) d'un événement
 *
 * [V2] nouveau fichier
 * belongsToEvent() sert partout à vérifier qu'on ne mélange pas l'édition d'un autre événement
 * setOption() pour les interrupteurs on/off (colonne limitée par EditionOption)
 */

declare(strict_types=1);

namespace PlanifEvent\Domain\Edition;

use PlanifEvent\Database\AbstractRepository;
use PlanifEvent\Database\Tables;

defined('ABSPATH') || exit;

final class EditionRepository extends AbstractRepository
{
    /**
     * Vérifie qu'une édition appartient bien à un événement
     *
     * Indispensable avant toute modification : les droits sont vérifiés sur l'événement,
     * il faut donc s'assurer que l'édition modifiée en fait partie. Sinon, l'administrateur
     * d'un événement A pourrait modifier une édition de l'événement B en changeant l'identifiant
     * envoyé (faille présente dans l'ancien code)
     */
    public function belongsToEvent(int $editionId, int $eventId): bool
    {
        return $this->exists(
            'SELECT COUNT(*) FROM ' . Tables::EDITION . ' WHERE id = %d AND event_id = %d',
            $editionId, $eventId
        );
    }

    /**
     * Une édition seule, avec le dernier responsable de certification déclaré
     * Remplace getDataEventPeriode() (sans la partie "points", voir la fonction historique)
     */
    public function find(int $eventId, int $editionId): ?object
    {
        if ($eventId <= 0 || $editionId <= 0) {
            return null;
        }

        // sous-requête réutilisée 4 fois : "la déclaration de certification la plus récente".
        $last = static fn (string $col): string =>
            '(SELECT c.' . $col . ' FROM ' . Tables::CERTIFICATION_RESPONSABLE . ' c
               WHERE c.event_periode_id = ep.id ORDER BY c.date_declare DESC LIMIT 1)';

        return $this->row(
            'SELECT ep.*,
                    ' . $last('civilite') . ' AS certif_civilite,
                    ' . $last('nom') . '      AS certif_nom,
                    ' . $last('prenom') . '   AS certif_prenom,
                    ' . $last('statu') . '    AS certif_statu
               FROM ' . Tables::EDITION . ' ep
              WHERE ep.event_id = %d AND ep.id = %d',
            $eventId, $editionId
        );
    }

    /**
     * Une édition fusionnée avec son événement (toutes les colonnes des deux tables)
     * Remplace getEventPeriode()
     */
    public function findWithEvent(int $eventId, int $editionId): ?object
    {
        if ($eventId <= 0 || $editionId <= 0) {
            return null;
        }

        return $this->row(
            'SELECT * FROM ' . Tables::events() . ' e
               JOIN ' . Tables::EDITION . ' ep ON ep.event_id = e.ide
              WHERE e.ide = %d AND ep.id = %d',
            $eventId, $editionId
        );
    }

    /**
     * Identifiants des éditions (non supprimées) d'un événement, de la plus récente à la plus ancienne
     * Remplace getListPeriodeOfEvent()
     *
     * @return list<object> objets { id }
     */
    public function listIdsForEvent(int $eventId): array
    {
        return $this->rows(
            'SELECT ep.id FROM ' . Tables::EDITION . ' ep
              WHERE ep.event_id = %d AND ep.date_delete IS NULL
              ORDER BY ep.date_start DESC',
            $eventId
        );
    }

    /** Dernière édition (la plus récente) d'un événement. Remplace getLastPeriodeOfEvent() */
    public function findLatestForEvent(int $eventId): ?object
    {
        return $this->row(
            'SELECT * FROM ' . Tables::EDITION . ' ep
              WHERE ep.event_id = %d AND ep.date_delete IS NULL
              ORDER BY ep.date_start DESC LIMIT 1',
            $eventId
        );
    }

    /** L'édition est-elle clôturée ? Remplace isPeriodeOfEventClose() */
    public function isClosed(int $eventId, int $editionId): bool
    {
        $closed = $this->value(
            'SELECT date_closed FROM ' . Tables::EDITION . ' WHERE event_id = %d AND id = %d',
            $eventId, $editionId
        );
        return $closed !== null && $closed !== '';
    }

    /**
     * Premier et dernier jour visible du planning de l'édition
     * Remplace getDatesPlanningConfigPeriode()
     *
     * @return object|null { date_prep_min, date_prep_max }
     */
    public function planningDateRange(int $editionId): ?object
    {
        return $this->row(
            'SELECT MIN(pc.dateDay) AS date_prep_min, MAX(pc.dateDay) AS date_prep_max
               FROM ' . Tables::JOUR . ' pc
               JOIN ' . Tables::EDITION . ' ep ON ep.id = pc.event_periode_id AND ep.date_delete IS NULL
              WHERE pc.event_periode_id = %d AND pc.is_visible = 1',
            $editionId
        );
    }

    /**
     * Modifie une option oui/non d'une édition
     *
     * @return bool vrai si la base a accepté la modification (même si la valeur était déjà la bonne)
     */
    public function setOption(int $editionId, EditionOption $option, bool $enabled): bool
    {
        // $wpdb->update() échappe lui-même les valeurs ; le nom de colonne vient de l'enum (sûr)
        $result = $this->db->update(
            Tables::EDITION,
            [$option->value => $enabled ? 1 : 0],
            ['id' => $editionId],
            ['%d'],
            ['%d']
        );
        return $result !== false;
    }
}
