/**
 * PlanifEvent - ajout automatique du nonce de sécurité aux requêtes AJAX.
 * [V2] nouveau fichier, chargé sur toutes les pages par src/Core/Assets.php
 *
 * pourquoi ?
 * Un "nonce" est un jeton valable quelques heures, propre à l'utilisateur connecté
 * Le serveur le vérifie (src/Security/AjaxGuard.php) : sans lui, un site malveillant
 * pourrait faire exécuter des actions (supprimer un bénévole...) à un organisateur connecté
 * à son insu (attaque CSRF)
 *
 * comment ?
 * Plutôt que de modifier les ~130 appels jQuery.post / jQuery.ajax existants, on utilise
 * un "préfiltre" jQuery : il est exécuté avant chaque requête AJAX. Si la requête part
 * vers admin-ajax.php, on y ajoute :
 *   - l'en-tête HTTP  X-PE-Nonce ;
 *   - et le champ     _pe_nonce   (dans les données envoyées)
 * Les appels vers d'autres sites (OpenStreetMap...) ne sont pas touchés
 *
 * Les données PlanifEvent.nonce / PlanifEvent.ajaxUrl sont injectées par src/Core/Assets.php
 */
(function ($) {
    'use strict';

    if (!$ || !window.PlanifEvent) {
        return;
    }

    var cfg = window.PlanifEvent;

    /** Vrai si l'URL cible est le point d'entrée AJAX de WordPress */
    function isWordPressAjax(url) {
        return typeof url === 'string' && url.indexOf('admin-ajax.php') !== -1;
    }

    $.ajaxPrefilter(function (options, originalOptions, jqXHR) {
        if (!isWordPressAjax(options.url)) {
            return;
        }

        // 1) En-tête HTTP : fonctionne quel que soit le format des données
        jqXHR.setRequestHeader(cfg.nonceHeader, cfg.nonce);

        // 2) Champ de formulaire (secours si un proxy supprime les en-têtes personnalisés)
        if (window.FormData && options.data instanceof FormData) {
            // envoi de fichiers (upload)
            if (!options.data.has(cfg.nonceField)) {
                options.data.append(cfg.nonceField, cfg.nonce);
            }
        } else if (typeof options.data === 'string') {
            // jQuery a déjà transformé l'objet { action: ..., idEvent: ... } en "action=...&idEvent=..."
            options.data += (options.data ? '&' : '') + encodeURIComponent(cfg.nonceField) + '=' + encodeURIComponent(cfg.nonce);
        } else if (options.data === undefined || options.data === null) {
            // requête GET sans données
            options.url += (options.url.indexOf('?') === -1 ? '?' : '&')
                + encodeURIComponent(cfg.nonceField) + '=' + encodeURIComponent(cfg.nonce);
        }
    });

    /**
     * Réponse 403 renvoyée par AjaxGuard quand le nonce a expiré (page ouverte depuis longtemps)
     * On prévient l'utilisateur au lieu d'échouer silencieusement
     */
    $(document).ajaxError(function (event, jqXHR, settings) {
        if (jqXHR.status === 403 && isWordPressAjax(settings.url)
            && jqXHR.responseJSON && jqXHR.responseJSON.data && jqXHR.responseJSON.data.code === 'pe_invalid_nonce') {
            window.alert(jqXHR.responseJSON.data.message);
        }
    });

    /**
     * Petit utilitaire pour le nouveau code : PlanifEvent.post('action', {...}) renvoie une promesse
     * Exemple :
     *   PlanifEvent.post('pe_edition_option', { idEvent: 12, idPeriode: 3, option: 'is_visible', value: 1 })
     *       .then(function (reponse) { ... });
     */
    cfg.post = function (action, data) {
        return $.post(cfg.ajaxUrl, $.extend({ action: action }, data || {}));
    };
})(window.jQuery);
