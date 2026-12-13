<?php
/**
 * ajax BDD_updateAgendaBenevole : le bénévole coche / décoche ses créneaux
 *
 * [V2] nouveau fichier
 * un bénévole modifie son agenda, sinon il faut être organisateur ou responsable de l'événement
 * les créneaux qui ne sont pas de cette édition sont ignorés
 */

declare(strict_types=1);

namespace PlanifEvent\Ajax\Affectation;

use PlanifEvent\Ajax\AbstractAjaxAction;
use PlanifEvent\Domain\Affectation\AffectationRepository;
use PlanifEvent\Domain\Benevole\BenevoleRepository;
use PlanifEvent\Domain\Edition\EditionRepository;
use PlanifEvent\Security\Permissions;
use PlanifEvent\Security\Request;

defined('ABSPATH') || exit;

final class UpdateAgendaBenevoleAction extends AbstractAjaxAction
{
    public function actions(): array
    {
        return ['BDD_updateAgenda'];
    }

    protected function handle(string $action): void
    {
        $currentUser = $this->currentUserId();
        $benevoleId  = Request::int('idbenevole', $currentUser);
        $eventId     = Request::int('idEvent');
        $editionId   = Request::int('idPeriode');

        // 1) Paramètres et droits
        if ($benevoleId <= AffectationRepository::RESERVED_USER_MAX_ID
            || !(new EditionRepository())->belongsToEvent($editionId, $eventId)
            || !$this->canEditAgendaOf($benevoleId, $eventId, $editionId)) {
            $this->respondLegacy('-1');
        }

        $affectations = new AffectationRepository();
        $benevoles    = new BenevoleRepository();

        // 2) Inscription automatique à l'édition si le bénévole n'y était pas encore inscrit
        $benevoles->ensureInscrit($benevoleId, $eventId, $editionId);

        // 3) Le bénévole modifie son propre agenda : l'organisateur devra le revalider
        if ($benevoleId === $currentUser) {
            $benevoles->markAgendaChangedByBenevole($benevoleId, $eventId, $editionId);
        }

        // 4) Remplacement des affectations (comme avant : seulement si une liste est envoyée)
        if (Request::has('newListPlanningId')) {
            $creneaux = $affectations->filterCreneauxOfEdition(Request::intList('newListPlanningId'), $eventId, $editionId);
            $affectations->replaceForBenevole($benevoleId, $eventId, $editionId, $creneaux);
        }

        $this->respondLegacy('1');
    }

    /** Le bénévole lui-même, un organisateur, ou un responsable de secteur de l'édition */
    private function canEditAgendaOf(int $benevoleId, int $eventId, int $editionId): bool
    {
        $me = $this->currentUserId();
        if ($benevoleId === $me) {
            return true;
        }
        $perm = new Permissions();
        return $perm->canManageEvent($me, $eventId) || $perm->isResponsable($me, $eventId, $editionId);
    }
}
