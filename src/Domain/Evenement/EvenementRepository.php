<?php
/**
 * Événements (table mod17_events)
 *
 * [V2] nouveau fichier
 * find() un événement, listForUser() ceux d'un utilisateur (créateur ou admin)
 */

declare(strict_types=1);

namespace PlanifEvent\Domain\Evenement;

use PlanifEvent\Database\AbstractRepository;
use PlanifEvent\Database\Tables;

defined('ABSPATH') || exit;

final class EvenementRepository extends AbstractRepository
{
    /** Position par défaut de la carte quand l'événement n'est pas localisé (centre de la France) */
    private const DEFAULT_LOCALISATION = '[45.7713547044504, 3.0844277264462]';
    private const DEFAULT_ZOOM = 5;

    /**
     * Un événement par son identifiant, prêt à afficher
     * Remplace getEvent()
     *
     * Correction PHP 8 : l'ancienne fonction écrivait $e->localisation même quand l'événement
     * n'existait pas ($e = null) -> "Fatal error: Attempt to assign property on null".
     */
    public function find(int $eventId): ?object
    {
        if ($eventId <= 0) {
            return null;
        }

        $e = $this->row('SELECT * FROM ' . Tables::events() . ' e WHERE e.ide = %d', $eventId);
        if ($e === null) {
            return null;
        }

        if (empty($e->localisation)) {
            $e->localisation = self::DEFAULT_LOCALISATION;
            $e->zoom         = self::DEFAULT_ZOOM;
        }
        if (isset($e->descriptif)) {
            $e->descriptif = html_entity_decode(wp_kses_post((string) $e->descriptif));
        }
        return $this->cleanAddress($e);
    }

    /**
     * Un événement, seulement si l'utilisateur y a accès (créateur, administrateur,
     * bénévole inscrit ou responsable de secteur). Remplace getEventCurentUser()
     */
    public function findForUser(int $eventId, int $userId): ?object
    {
        if ($eventId <= 0 || $userId <= 0) {
            return null;
        }

        $e = $this->row(
            'SELECT * FROM ' . Tables::events() . ' e
              WHERE e.date_delete IS NULL
                AND e.ide = %d
                AND (e.user_id = %d
                     OR e.ide IN (SELECT event_id FROM ' . Tables::ADMIN_EVENT . ' WHERE user_id = %d)
                     OR e.ide IN (SELECT event_id FROM ' . Tables::INSCRIPTION . ' WHERE user_id = %d)
                     OR e.ide IN (SELECT event_id FROM ' . Tables::RESPONSABLE_SECTEUR . ' WHERE user_id = %d))',
            $eventId, $userId, $userId, $userId, $userId
        );
        return $e === null ? null : $this->cleanAddress($e);
    }

    /**
     * Retire les \ enregistrés en trop par l'ancien code (Saint-Chély-d\'Apcher)
     * la base est corrigée au prochain enregistrement de l'événement
     */
    private function cleanAddress(object $e): object
    {
        foreach (['adresse', 'ville'] as $champ) {
            if (isset($e->$champ)) {
                $e->$champ = str_replace('\\', '', (string) $e->$champ);
            }
        }
        return $e;
    }

    /**
     * Tous les événements auxquels un utilisateur participe, triés par nom
     * Remplace getListEventCurentUser()
     *
     * @return list<object>
     */
    public function listForUser(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        return $this->rows(
            'SELECT DISTINCT * FROM ' . Tables::events() . ' e
              WHERE e.date_delete IS NULL
                AND (e.user_id = %d
                     OR e.ide IN (SELECT event_id FROM ' . Tables::ADMIN_EVENT . ' WHERE user_id = %d)
                     OR e.ide IN (SELECT event_id FROM ' . Tables::INSCRIPTION . ' WHERE user_id = %d)
                     OR e.ide IN (SELECT event_id FROM ' . Tables::RESPONSABLE_SECTEUR . ' WHERE user_id = %d))
              ORDER BY e.name',
            $userId, $userId, $userId, $userId
        );
    }

    /**
     * Libellé personnalisé des "secteurs" de l'événement (ex. "postes", "missions"),
     * en minuscules. Remplace getSecteurName()
     */
    public function secteurLabel(int $eventId): string
    {
        $label = $eventId > 0
            ? $this->value('SELECT secteur_name FROM ' . Tables::events() . ' WHERE ide = %d', $eventId)
            : null;

        return mb_strtolower($label !== null && $label !== '' ? $label : "Secteurs d'activité");
    }
}
