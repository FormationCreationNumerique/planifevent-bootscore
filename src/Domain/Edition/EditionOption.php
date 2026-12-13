<?php
/**
 * Options on/off d'une édition (colonnes de event_periode) modifiables en ajax
 *
 * une liste fermée : on ne peut pas modifier une autre colonne en trafiquant la requête
 *
 * [V2] nouveau fichier (enum PHP 8.1)
 * ex : EditionOption::from('is_blocked') ; une valeur inconnue lève une erreur au lieu de modifier la base
 */

declare(strict_types=1);

namespace PlanifEvent\Domain\Edition;

defined('ABSPATH') || exit;

enum EditionOption: string
{
    // --- Publication des liens d'inscription ---
    case LienInscriptionVisible  = 'is_visible';            // lien "agenda" visible sur la page d'accueil
    case LienVoeuxVisible        = 'link_wish_is_visible';  // lien "vœux" visible
    case LienInscriptionBloque   = 'is_blocked';            // inscriptions "agenda" fermées
    case LienVoeuxBloque         = 'link_wish_is_blocked';  // inscriptions "vœux" fermées

    // --- Fonctionnement du planning ---
    case MultiCreneaux           = 'is_multi_time';               // un bénévole peut prendre plusieurs créneaux le même jour
    case AgendaVideAutorise      = 'allow_agenda_calendar_empty'; // inscription possible sans choisir de créneau
    case VoeuxVideAutorise       = 'allow_wish_calendar_empty';   // idem pour les vœux

    // --- Droits accordés ---
    case BenevolePeutModifier    = 'allow_update_benevole';     // le bénévole peut modifier son agenda
    case ResponsablePeutModifier = 'allow_update_responsable';  // le responsable peut modifier les affectations
    case AccesPageSecteur        = 'allow_acces_page_secteur';  // les bénévoles voient la page des secteurs

    // --- Données affichées aux responsables ---
    case AfficheAdresse          = 'is_display_bene_adress';
    case AfficheMobile           = 'is_display_bene_phone_mob';
    case AfficheFixe             = 'is_display_bene_phone_fix';

    // --- Calendriers affichés sur les formulaires ---
    case AfficheCalendrier             = 'is_display_calendar';
    case AfficheRechercheCalendrier    = 'is_display_finder_calendar';
    case VoeuxAfficheCalendrier        = 'wish_is_display_calendar';
    case VoeuxAfficheRechercheCalendrier = 'wish_is_display_finder_calendar';

    /**
     * Options pouvant être envoyées par "BDD_optionIsDisplayPeriode" (paramètre name_att)
     *
     * @return list<self>
     */
    public static function displayOptions(): array
    {
        return [
            self::AfficheAdresse, self::AfficheMobile, self::AfficheFixe,
            self::AfficheCalendrier, self::AfficheRechercheCalendrier,
            self::VoeuxAfficheCalendrier, self::VoeuxAfficheRechercheCalendrier,
        ];
    }
}
