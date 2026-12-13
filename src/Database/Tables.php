<?php
/**
 * Noms des tables (avec ou sans préfixe wp)
 *
 * [V2] nouveau fichier
 * les tables métier n'ont pas de préfixe (agenda, planning...) sauf events qui prend le préfixe wp (mod17_events)
 */

declare(strict_types=1);

namespace PlanifEvent\Database;

defined('ABSPATH') || exit;

final class Tables
{
    /** Événement (organisation). Colonne clé : ide. Préfixée : voir events() */
    public static function events(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'events';
    }

    /** Édition d'un événement (= "période"). Clé : id, lien : event_id */
    public const EDITION = 'event_periode';

    /** Jour d'une édition (= "planning_config"). Clés : id, event_id, event_periode_id, dateDay */
    public const JOUR = 'planning_config';

    /** Secteur / activité. Clé : id, lien : id_event */
    public const SECTEUR = 'secteurs';

    /** Paramètres d'un secteur propres à une édition (validation, difficulté...) */
    public const SECTEUR_EDITION = 'secteurs_periodes';

    /** Créneau : un secteur, un jour, un horaire, des quotas. Clés : id, secteur, jour (-> planning_config.id) */
    public const CRENEAU = 'planning';

    /** Affectation d'un bénévole à un créneau. Colonnes : userId, planningId, event_id, event_periode_id */
    public const AFFECTATION = 'agenda';

    /** Vœux d'affectation exprimés par un bénévole */
    public const VOEU = 'agenda_voeux';

    /** Inscription d'un bénévole à une édition */
    public const INSCRIPTION = 'events_inscrit';

    /** Administrateurs (co-organisateurs) d'un événement */
    public const ADMIN_EVENT = 'admin_event';

    /** Responsables d'un secteur pour une édition */
    public const RESPONSABLE_SECTEUR = 'responsables_secteurs';

    /** Informations complémentaires des utilisateurs (téléphones...). Lien : userIdWP. */
    public const USER_PLUS = 'user_plus';

    /** Déclarations de certification par le responsable légal d'une édition */
    public const CERTIFICATION_RESPONSABLE = 'certification_responsable';

    /** Niveaux de difficulté des missions (points "jeu") */
    public const DIFFICULTE = 'game_mission_difficulty';
}
