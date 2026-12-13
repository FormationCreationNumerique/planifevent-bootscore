<?php
/**
 * Secteurs (= activités) et leurs responsables
 *
 * [V2] nouveau fichier
 * isFull() : secteur complet, activateForEdition() : rattache un secteur à une édition
 */

declare(strict_types=1);

namespace PlanifEvent\Domain\Secteur;

use PlanifEvent\Database\AbstractRepository;
use PlanifEvent\Database\Tables;

defined('ABSPATH') || exit;

final class SecteurRepository extends AbstractRepository
{
    /**
     * Fiche d'un secteur pour une édition (avec difficulté et responsables)
     * Remplace getDataSecteur()
     *
     * ATTENTION : comme l'ancienne fonction, renvoie une liste de lignes (get_results), car l'ancien
     * code appelant lit $data[0]. Correction au passage : la description était "formatée"
     * sur la liste au lieu de la ligne (le test isset($data->descriptif) était toujours faux)
     *
     * @return list<object>
     */
    public function findForEdition(int $eventId, int $editionId, int $secteurId): array
    {
        if ($eventId <= 0 || $editionId <= 0 || $secteurId <= 0) {
            return [];
        }

        $rows = $this->rows(
            'SELECT s.id, s.name,
                    IFNULL(s.descriptif, "") AS descriptif,
                    IFNULL(s.localisation, "") AS localisation,
                    IFNULL(s.zoom, 13) AS zoom,
                    sp.is_valide, sp.date_validate, s.is_visible,
                    d.id AS difficulty_ref, d.label, d.ratio, d.color, d.icon,
                    sp.difficulty_id,
                    GROUP_CONCAT(rs.user_id) AS listRespId
               FROM ' . Tables::SECTEUR . ' s
               JOIN ' . Tables::SECTEUR_EDITION . ' sp ON sp.secteur_id = s.id AND sp.event_periode_id = %d
               LEFT JOIN ' . Tables::RESPONSABLE_SECTEUR . ' rs
                      ON rs.secteur_id = s.id AND rs.event_periode_id = %d AND rs.event_id = %d
                     AND rs.date_unaffect IS NULL
               LEFT JOIN ' . Tables::DIFFICULTE . ' d ON d.id = sp.difficulty_id
              WHERE s.id = %d AND s.date_delete IS NULL
              GROUP BY s.id',
            $editionId, $editionId, $eventId, $secteurId
        );

        foreach ($rows as $row) {
            $row->descriptif = function_exists('formatRicheEditor_BDD_to_HTML')
                ? formatRicheEditor_BDD_to_HTML($row->descriptif)
                : $row->descriptif;
        }
        return $rows;
    }

    /**
     * Le secteur est-il complet pour cette édition ?
     * = il a au moins un créneau avec un quota maximum, et tous ses créneaux à quota
     *   maximum ont atteint ce quota. Les créneaux sans quota (0) sont ignorés
     * Remplace getSecteurIsFull()
     *
     * Amélioration : l'ancienne version lançait une requête PAR créneau (boucle) ;
     * ici une seule requête groupée compte les bénévoles de tous les créneaux
     */
    public function isFull(int $secteurId, int $eventId, int $editionId): bool
    {
        if ($secteurId <= 0) {
            return false;
        }

        $creneaux = $this->rows(
            'SELECT p.id, p.quota_max, COUNT(DISTINCT a.userId) AS nb_benevole
               FROM ' . Tables::CRENEAU . ' p
               JOIN ' . Tables::JOUR . ' pc ON pc.id = p.jour AND pc.event_id = %d AND pc.event_periode_id = %d
               LEFT JOIN ' . Tables::AFFECTATION . ' a ON a.planningId = p.id AND a.event_periode_id = %d
              WHERE p.secteur = %d AND p.quota_max > 0
              GROUP BY p.id, p.quota_max',
            $eventId, $editionId, $editionId, $secteurId
        );

        if ($creneaux === []) {
            return false; // aucun créneau limité : jamais "complet"
        }
        foreach ($creneaux as $c) {
            if ((int) $c->nb_benevole !== (int) $c->quota_max) {
                return false;
            }
        }
        return true;
    }

    /** Le secteur appartient-il à cet événement ? (contrôle anti-falsification) */
    public function belongsToEvent(int $secteurId, int $eventId): bool
    {
        return $this->exists(
            'SELECT COUNT(*) FROM ' . Tables::SECTEUR . ' WHERE id = %d AND id_event = %d',
            $secteurId, $eventId
        );
    }

    /**
     * Active le secteur pour une édition (ou le réactive s'il avait été retiré)
     * Note : la table secteurs_periodes n'a pas de clé unique ; on vérifie donc l'existence avant
     * d'insérer, au lieu de compter sur l'échec de l'insert comme l'ancien code
     */
    public function activateForEdition(int $secteurId, int $editionId): void
    {
        $exists = $this->exists(
            'SELECT COUNT(*) FROM ' . Tables::SECTEUR_EDITION . ' WHERE secteur_id = %d AND event_periode_id = %d',
            $secteurId, $editionId
        );

        if ($exists) {
            $this->db->update(
                Tables::SECTEUR_EDITION,
                ['date_delete' => null],
                ['secteur_id' => $secteurId, 'event_periode_id' => $editionId]
            );
            return;
        }

        $this->db->insert(
            Tables::SECTEUR_EDITION,
            ['secteur_id' => $secteurId, 'event_periode_id' => $editionId, 'date_create' => current_time('mysql')]
        );
    }
}
