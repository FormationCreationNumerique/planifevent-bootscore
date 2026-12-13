<?php
/**
 * Jours d'une édition (planning_config)
 *
 * [V2] nouveau fichier
 */

declare(strict_types=1);

namespace PlanifEvent\Domain\Jour;

use PlanifEvent\Database\AbstractRepository;
use PlanifEvent\Database\Tables;

defined('ABSPATH') || exit;

final class JourRepository extends AbstractRepository
{
    /**
     * Jours d'une édition, dans l'ordre chronologique
     *
     * @param bool $visibleOnly true = seulement les jours ouverts aux bénévoles (is_visible = 1)
     * @return list<object>
     */
    public function listForEdition(int $eventId, int $editionId, bool $visibleOnly = false): array
    {
        return $this->rows(
            'SELECT * FROM ' . Tables::JOUR . '
              WHERE event_id = %d AND event_periode_id = %d'
              . ($visibleOnly ? ' AND is_visible = 1' : '') . '
              ORDER BY dateDay',
            $eventId, $editionId
        );
    }

    /** Un jour, uniquement s'il appartient bien à l'édition indiquée */
    public function find(int $jourId, int $editionId): ?object
    {
        return $this->row(
            'SELECT * FROM ' . Tables::JOUR . ' WHERE id = %d AND event_periode_id = %d',
            $jourId, $editionId
        );
    }
}
