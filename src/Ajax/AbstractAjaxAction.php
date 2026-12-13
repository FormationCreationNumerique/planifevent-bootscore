<?php
/**
 * Classe mère des actions ajax en POO.
 *
 * nouvelle action : étendre cette classe, mettre le nom dans actions(), le code dans handle()
 * et ajouter la classe dans AjaxRegistry::actions
 * le nonce est déjà vérifie par AjaxGuard. les exceptions sont loguées et on renvoie une réponse propre
 *
 * [V2] nouveau fichier
 * isPublic() = true pour brancher aussi wp_ajax_nopriv_ (visiteurs non connectés)
 * respondSuccess() / respondError() renvoient du json, respondLegacy() le texte attendu par l'ancien JS
 */

declare(strict_types=1);

namespace PlanifEvent\Ajax;

use PlanifEvent\Domain\Edition\EditionRepository;
use PlanifEvent\Security\Permissions;
use Throwable;

defined('ABSPATH') || exit;

abstract class AbstractAjaxAction
{
    /**
     * Nom(s) d'action AJAX gérés par cette classe
     *
     * @return list<string>
     */
    abstract public function actions(): array;

    /**
     * Traitement de la requête. Doit envoyer une réponse (respond...())
     *
     * @param string $action nom de l'action effectivement appelée (utile si la classe en gère plusieurs)
     */
    abstract protected function handle(string $action): void;

    /** true = accessible aux visiteurs non connectés. Par défaut : non */
    protected function isPublic(): bool
    {
        return false;
    }

    /** Branche l'action auprès de WordPress. Appelé par AjaxRegistry */
    final public function register(): void
    {
        foreach ($this->actions() as $action) {
            $callback = function () use ($action): void {
                $this->run($action);
            };
            add_action('wp_ajax_' . $action, $callback);
            if ($this->isPublic()) {
                add_action('wp_ajax_nopriv_' . $action, $callback);
            }
        }
    }

    /** Exécute handle() en interceptant les erreurs */
    private function run(string $action): void
    {
        try {
            $this->handle($action);
        } catch (Throwable $e) {
            error_log(sprintf('[PlanifEvent] Erreur dans l\'action AJAX "%s" : %s (%s:%d)', $action, $e->getMessage(), $e->getFile(), $e->getLine()));
            $this->respondLegacy('-1');
        }
        wp_die(); // sécurité : si handle() a oublié de répondre
    }

    // ---------------------------------------------------------------------
    // outils pour les classes filles
    // ---------------------------------------------------------------------

    protected function currentUserId(): int
    {
        return get_current_user_id();
    }

    /**
     * Vrai si l'utilisateur connecté peut gérer l'événement ET que l'édition en fait partie
     * Deux contrôles indispensables avant toute écriture sur une édition
     */
    protected function canManageEdition(int $eventId, int $editionId): bool
    {
        return $eventId > 0 && $editionId > 0
            && (new Permissions())->canManageEvent($this->currentUserId(), $eventId)
            && (new EditionRepository())->belongsToEvent($editionId, $eventId);
    }

    /**
     * Réponse "texte brut" comme l'ancien code (echo $return; wp_die();)
     * À utiliser tant que le JavaScript appelant attend ce format
     */
    protected function respondLegacy(string $body): never
    {
        echo $body; // valeur produite par le serveur (nombre), pas une donnée saisie
        wp_die();
    }

    /** Réponse JSON de succès : { success: true, data: ... } (format standard de WordPress) */
    protected function respondSuccess(mixed $data = null): never
    {
        wp_send_json_success($data);
    }

    /** Réponse JSON d'erreur : { success: false, data: { message } } avec un code HTTP. */
    protected function respondError(string $message, int $httpStatus = 400): never
    {
        wp_send_json_error(['message' => $message], $httpStatus);
    }
}
