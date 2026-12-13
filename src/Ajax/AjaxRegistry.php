<?php
/**
 * Liste des actions ajax passées en classes
 *
 * [V2] nouveau fichier
 * une classe ajoutée ici est branchée automatiquement au démarrage du thème
 */

declare(strict_types=1);

namespace PlanifEvent\Ajax;

defined('ABSPATH') || exit;

final class AjaxRegistry
{
    /** @var list<class-string<AbstractAjaxAction>> */
    private const ACTIONS = [
        // édition
        Edition\UpdateEditionOptionAction::class,
        Edition\GetEditionAction::class,

        // affectations
        Affectation\UpdateAgendaBenevoleAction::class,
        Affectation\UpdateAffectationsSecteurAction::class,
        Affectation\GetCalendarBenevoleAction::class,
    ];

    public function register(): void
    {
        foreach (self::ACTIONS as $class) {
            (new $class())->register();
        }
    }
}
