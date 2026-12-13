<?php
/**
 * ajax getObjectEdition : renvoie l'édition en json (ancienne ajax_getObjectEdition)
 *
 * ajout du contrôle des droits, avant n'importe qui pouvait lire une édition
 *
 * [V2] nouveau fichier
 * réservé à ceux qui gèrent l'édition (canManageEdition)
 */

declare(strict_types=1);

namespace PlanifEvent\Ajax\Edition;

use PlanifEvent\Ajax\AbstractAjaxAction;
use PlanifEvent\Security\Request;

defined('ABSPATH') || exit;

final class GetEditionAction extends AbstractAjaxAction
{
    public function actions(): array
    {
        return ['getObjectEdition'];
    }

    protected function handle(string $action): void
    {
        $eventId   = Request::int('idEvent');
        $editionId = Request::int('idPeriode');

        if (!$this->canManageEdition($eventId, $editionId)) {
            $this->respondLegacy('null');
        }

        // getDataEventPeriode() (ancien code) ajoute la mise en forme de la description et le barème
        // des points : on la réutilise pour renvoyer exactement les mêmes données qu'avant
        $this->respondLegacy((string) wp_json_encode(getDataEventPeriode($eventId, $editionId)));
    }
}
