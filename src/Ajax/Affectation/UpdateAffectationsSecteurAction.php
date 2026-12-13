<?php
/**
 * ajax BDD_updateAffectationSecteur : affecte / désaffecte des bénévoles sur un secteur
 *
 * [V2] nouveau fichier
 * réservé aux organisateurs de l'événement et au responsable du secteur
 */

declare(strict_types=1);

namespace PlanifEvent\Ajax\Affectation;

use PlanifEvent\Ajax\AbstractAjaxAction;
use PlanifEvent\Domain\Affectation\AffectationRepository;
use PlanifEvent\Domain\Benevole\BenevoleRepository;
use PlanifEvent\Domain\Edition\EditionRepository;
use PlanifEvent\Domain\Secteur\SecteurRepository;
use PlanifEvent\Security\Permissions;
use PlanifEvent\Security\Request;

defined('ABSPATH') || exit;

final class UpdateAffectationsSecteurAction extends AbstractAjaxAction
{
    public function actions(): array
    {
        return ['BDD_updateAffectationSecteur'];
    }

    protected function handle(string $action): void
    {
        $me        = $this->currentUserId();
        $eventId   = Request::int('idEvent');
        $editionId = Request::int('idPeriode');
        $secteurId = Request::int('idSecteur');

        $secteurs = new SecteurRepository();
        $perm     = new Permissions();

        // 1) Cohérence des identifiants : édition ⊂ événement, secteur ⊂ événement
        if (!(new EditionRepository())->belongsToEvent($editionId, $eventId)
            || !$secteurs->belongsToEvent($secteurId, $eventId)) {
            $this->respondLegacy('-1');
        }

        // 2) Droits : organisateur, ou responsable de CE secteur pour cette édition
        if (!$perm->canManageEvent($me, $eventId) && !$perm->isResponsable($me, $eventId, $editionId, $secteurId)) {
            $this->respondLegacy('-1');
        }

        // 3) Le secteur est (ré)activé dans l'édition
        $secteurs->activateForEdition($secteurId, $editionId);

        // 4) Affectations, créneau par créneau
        $parCreneau = $this->readAffectations();
        if ($parCreneau !== []) {
            $affectations = new AffectationRepository();
            $benevoles    = new BenevoleRepository();

            // on ne garde que les créneaux de CE secteur dans cette édition
            $creneauxValides = $affectations->filterCreneauxOfEdition(array_keys($parCreneau), $eventId, $editionId, $secteurId);

            foreach ($creneauxValides as $creneauId) {
                $userIds = AffectationRepository::cleanUserIds($parCreneau[$creneauId]);
                foreach ($userIds as $userId) {
                    $benevoles->ensureInscrit($userId, $eventId, $editionId);
                }
                $affectations->replaceForCreneau($creneauId, $eventId, $editionId, $userIds);
            }
        }

        $this->respondLegacy('1');
    }

    /**
     * Lit listIdUserByIdplannning : [id créneau => [id bénévole, ...]].
     *
     * @return array<int, array<mixed>>
     */
    private function readAffectations(): array
    {
        $raw = $_REQUEST['listIdUserByIdplannning'] ?? null;
        if (!is_array($raw)) {
            return [];
        }

        $result = [];
        foreach (wp_unslash($raw) as $creneauId => $userIds) {
            $result[(int) $creneauId] = is_array($userIds) ? $userIds : [$userIds];
        }
        return $result;
    }
}
