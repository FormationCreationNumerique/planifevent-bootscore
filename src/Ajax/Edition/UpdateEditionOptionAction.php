<?php
/**
 * ajax des interrupteurs on/off d'une édition (affichage accueil, verrou, voeux...)
 *
 * regroupe les anciennes ajax_BDD_setVisibleHomePage, ajax_BDD_setIsBlocked, etc. qui faisaient toutes la même chose
 *
 * [V2] nouveau fichier
 * le nom de la colonne est vérifié avec EditionOption, la valeur est lue en booléen (Request::bool)
 */

declare(strict_types=1);

namespace PlanifEvent\Ajax\Edition;

use PlanifEvent\Ajax\AbstractAjaxAction;
use PlanifEvent\Domain\Edition\EditionOption;
use PlanifEvent\Domain\Edition\EditionRepository;
use PlanifEvent\Security\Request;

defined('ABSPATH') || exit;

final class UpdateEditionOptionAction extends AbstractAjaxAction
{
    /**
     * Action AJAX -> [option si numLink = 1 ou absent, option si numLink = 2, paramètre de la valeur].
     * numLink distingue le lien "agenda" (1) du lien "vœux" (2)
     */
    private const MAP = [
        'BDD_setVisibleHomePage'          => [EditionOption::LienInscriptionVisible, EditionOption::LienVoeuxVisible, 'stat'],
        'BDD_setIsBlocked'                => [EditionOption::LienInscriptionBloque,  EditionOption::LienVoeuxBloque,  'stat'],
        'BDD_isMultiTimeEvent'            => [EditionOption::MultiCreneaux,          null, 'stat'],
        'BDD_allowAgendaCalendarEmpty'    => [EditionOption::AgendaVideAutorise,     null, 'stat'],
        'BDD_allowWishCalendarEmpty'      => [EditionOption::VoeuxVideAutorise,      null, 'stat'],
        'BDD_isAllowEditBenevole'         => [EditionOption::BenevolePeutModifier,   null, 'isAllow'],
        'BDD_isAllowEditResponsable'      => [EditionOption::ResponsablePeutModifier, null, 'isAllow'],
        'BDD_isAllowAccesPageSecteur'     => [EditionOption::AccesPageSecteur,       null, 'isAllow'],
        // cas particulier : la colonne est envoyée dans name_att (voir resolveOption)
        'BDD_optionIsDisplayPeriode'      => [null, null, 'stat'],
    ];

    public function actions(): array
    {
        return array_keys(self::MAP);
    }

    protected function handle(string $action): void
    {
        $eventId   = Request::int('idEvent');
        $editionId = Request::int('idPeriode');

        // 1) Droits : gérer l'événement + l'édition appartient à cet événement
        if (!$this->canManageEdition($eventId, $editionId)) {
            $this->respondLegacy('-1');
        }

        // 2) Quelle colonne modifier ?
        $option = $this->resolveOption($action);
        if ($option === null) {
            $this->respondLegacy('-1');
        }

        // 3) Nouvelle valeur (0/1). Le JS envoie Number(true/false) ou "true"/"false".
        [, , $valueParam] = self::MAP[$action];
        $enabled = Request::bool($valueParam);

        // 4) Enregistrement
        $ok = (new EditionRepository())->setOption($editionId, $option, $enabled);
        $this->respondLegacy($ok ? '1' : '-1');
    }

    /**
     * Détermine l'option (= la colonne) à modifier selon l'action appelée
     */
    private function resolveOption(string $action): ?EditionOption
    {
        [$linkOption, $wishOption] = self::MAP[$action];

        // colonne demandée par le navigateur : acceptée seulement si elle est dans la liste autorisée
        if ($action === 'BDD_optionIsDisplayPeriode') {
            $requested = EditionOption::tryFrom(Request::key('name_att'));
            return in_array($requested, EditionOption::displayOptions(), true) ? $requested : null;
        }

        // lien "vœux" (numLink = 2) ou lien "agenda" (numLink = 1 ou absent)
        if ($wishOption !== null && Request::int('numLink', 1) !== 1) {
            return $wishOption;
        }
        return $linkOption;
    }
}
