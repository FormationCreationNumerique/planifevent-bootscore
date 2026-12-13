<?php
/**
 * ajax getCalendarByUser : planning d'un bénévole
 *
 * volontairement public : en connaissant le nom d'un bénévole on peut voir son planning
 * pour se mettre sur les mêmes créneaux que lui
 *
 * [V2] nouveau fichier
 * on vérifie quand même que l'édition appartient bien à l'événement demandé
 * et le html renvoyé est échappé (noms de secteurs saisis par les organisateurs)
 */

declare(strict_types=1);

namespace PlanifEvent\Ajax\Affectation;

use PlanifEvent\Ajax\AbstractAjaxAction;
use PlanifEvent\Domain\Affectation\AffectationRepository;
use PlanifEvent\Domain\Edition\EditionRepository;
use PlanifEvent\Security\Request;

defined('ABSPATH') || exit;

final class GetCalendarBenevoleAction extends AbstractAjaxAction
{
    public function actions(): array
    {
        return ['getCalendarByUser'];
    }

    /** Accessible aux visiteurs non connectés (pages d'inscription publiques) */
    protected function isPublic(): bool
    {
        return true;
    }

    protected function handle(string $action): void
    {
        $benevoleId = Request::int('id');
        $eventId    = Request::int('idEvent');
        $editionId  = Request::int('idPeriode');

        // simple cohérence des paramètres (pas de contrôle de droits : l'accès est public)
        if ($benevoleId <= AffectationRepository::RESERVED_USER_MAX_ID
            || !(new EditionRepository())->belongsToEvent($editionId, $eventId)) {
            $this->respondLegacy('');
        }

        $jours = (new AffectationRepository())->calendarOfBenevole($benevoleId, $eventId, $editionId);
        $this->respondLegacy($jours === [] ? '' : $this->render($jours));
    }

    /**
     * Construit le tableau HTML (même structure qu'avant, pour ne pas changer l'affichage)
     *
     * @param list<object> $jours
     */
    private function render(array $jours): string
    {
        $html = '<thead><tr><th class="align-middle"><div class="row">'
            . '<div class="col-4 text-center"><b>Matin</b></div>'
            . '<div class="col-4 text-center"><b>Après-midi</b></div>'
            . '<div class="col-4 text-center"><b>Soir</b></div>'
            . '</div></th></tr></thead><tbody>';

        foreach ($jours as $jour) {
            $html .= '<tr><td class="align-middle"><div class="row justify-content-between">'
                . '<div class="col-12 text-start text-break">'
                . '<b style="color:' . esc_attr((string) $jour->color_day) . '">' . esc_html((string) $jour->label_jour) . '</b>'
                . '<div class="row">'
                . $this->column($jour->matin)
                . $this->column($jour->aprem)
                . $this->column($jour->soir)
                . '</div></div></div></td></tr>';
        }

        return $html . '</tbody>';
    }

    /** Une colonne (matin, après-midi ou soir) : un bloc par créneau */
    private function column(?string $slots): string
    {
        $items = '';
        foreach (array_filter(explode("\n", (string) $slots)) as $slot) {
            [$debut, $fin, $secteur] = array_pad(explode('|', $slot, 3), 3, '');
            $horaire = $debut . ($fin !== '' ? ' à ' . $fin : '');
            $items  .= '<div class="list-group-item text-start text-break" title="' . esc_attr($secteur) . '">'
                . '<div class="row"><div class="col-12">' . esc_html($horaire) . '</div></div>'
                . '<div class="row"><div class="col-12">' . esc_html($secteur) . '</div></div>'
                . '</div>';
        }
        return '<div class="col-4 text-start text-truncate"><div class="list-group">' . $items . '</div></div>';
    }
}
