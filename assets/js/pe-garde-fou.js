/**
 * PlanifEvent - garde-fous
 * [V2] nouveau fichier
 *  - PlanifEvent.confirmer() : fenêtre de confirmation (bootstrap 5)
 *  - plannings d'affectation (bénévole ou secteur) : alerte si on part sans enregistrer
 */
(function ($) {
    'use strict';

    window.PlanifEvent = window.PlanifEvent || {};

    // ----------------------------------------
    // fenêtre de confirmation
    // ----------------------------------------

    /**
     * ouvre une fenêtre de confirmation, renvoie une promesse (true = ok)
     * @param {object} opt : titre, message (html), ok, annuler, classeOk
     */
    PlanifEvent.confirmer = function (opt) {
        opt = $.extend({
            titre: 'Confirmation',
            message: '',
            ok: 'Confirmer',
            annuler: 'Annuler',
            classeOk: 'btn-primary'
        }, opt || {});

        return new Promise(function (resolve) {
            // on se replie sur la boîte du navigateur si bootstrap est absent
            if (typeof bootstrap === 'undefined' || !bootstrap.Modal) {
                resolve(window.confirm($('<div>').html(opt.message).text()));
                return;
            }
            var $m = $(
                '<div class="modal fade pe-confirmer" tabindex="-1" role="dialog" aria-modal="true">'
                + '<div class="modal-dialog modal-dialog-centered"><div class="modal-content">'
                + '<div class="modal-header bg-warning-subtle"><h5 class="modal-title"></h5>'
                + '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>'
                + '<div class="modal-body"></div>'
                + '<div class="modal-footer">'
                + '<button type="button" class="btn btn-secondary pe-annuler" data-bs-dismiss="modal"></button>'
                + '<button type="button" class="btn pe-ok"></button>'
                + '</div></div></div></div>'
            );
            $m.find('.modal-title').text(opt.titre);
            $m.find('.modal-body').html(opt.message);
            $m.find('.pe-annuler').text(opt.annuler);
            $m.find('.pe-ok').text(opt.ok).addClass(opt.classeOk);

            var reponse = false;
            $m.find('.pe-ok').on('click', function () {
                reponse = true;
                modal.hide();
            });
            $m.on('hidden.bs.modal', function () {
                modal.dispose();
                $m.remove();
                resolve(reponse);
            });
            $('body').append($m);
            var modal = new bootstrap.Modal($m[0]);
            modal.show();
        });
    };

    // ----------------------------------------
    // plannings d'affectation non enregistrés
    // ----------------------------------------

    // chargement et enregistrement des plannings (bénévole / secteur)
    var ACTIONS_CHARGE = ['editCalendarByUser', 'editCalendarBySecteur'];
    var ACTIONS_SAUVE = ['BDD_updateAgenda', 'BDD_updateAffectationSecteur'];
    var ZONE_PLANNING = '#containerTable';
    var CHAMPS = 'input[name="selectDispo[]"], input[name="benevoleDispo[]"]';
    var BTN_SAUVE = '[onclick*="updatePlanningBenevole"], [onclick*="updateAffecationBenevoleOnSecteur"]';

    var etatEnregistre = null;   // null = pas de planning modifiable affiché
    var enAttente = false;       // fenêtre déjà ouverte

    // on résume les affectations affichées en une chaîne comparable
    function signature() {
        var liste = [];
        $(CHAMPS).each(function () {
            var v = $.trim(String($(this).val()));
            if (v !== '') {
                liste.push(this.name + '|' + ($(this).attr('data-planning-id') || '') + '|'
                    + ($(this).attr('data-pc') || '') + '|' + ($(this).attr('data-time-day') || '') + '|' + v);
            }
        });
        return liste.sort().join(';');
    }

    function memoriser() {
        etatEnregistre = signature();
    }

    function estModifie() {
        return etatEnregistre !== null && signature() !== etatEnregistre;
    }
    PlanifEvent.affectationModifiee = estModifie;

    // on lit le nom de l'action ajax envoyée
    function actionAjax(settings) {
        var d = settings && settings.data;
        if (typeof d === 'string') {
            return new URLSearchParams(d).get('action') || '';
        }
        return (d && d.action) ? String(d.action) : '';
    }

    $(document).ajaxSend(function (e, xhr, settings) {
        // on oublie l'état pendant le rechargement du planning
        if (ACTIONS_CHARGE.indexOf(actionAjax(settings)) !== -1) {
            etatEnregistre = null;
        }
    });

    $(document).ajaxSuccess(function (e, xhr, settings) {
        var action = actionAjax(settings);
        if (ACTIONS_CHARGE.indexOf(action) !== -1) {
            // on mémorise le planning tel qu'il vient d'être chargé
            memoriser();
        }
        else if (ACTIONS_SAUVE.indexOf(action) !== -1 && parseInt(xhr.responseText, 10) >= 0) {
            memoriser();
        }
    });

    // on demande avant de perdre les modifications ; suite() relance l'action
    function demander(suite) {
        if (enAttente) {
            return;
        }
        enAttente = true;
        PlanifEvent.confirmer({
            titre: 'Modifications non enregistrées',
            message: '<p>Vous avez modifié des affectations sans cliquer sur <strong>Enregistrer</strong>.</p>'
                + '<p class="mb-0">Si vous continuez, ces modifications seront perdues.</p>',
            ok: 'Continuer sans enregistrer',
            annuler: 'Rester sur la page',
            classeOk: 'btn-danger'
        }).then(function (ok) {
            enAttente = false;
            if (ok) {
                etatEnregistre = null;
                suite();
            }
        });
    }

    // éléments qui ne font pas perdre les modifications
    function estSansRisque(el) {
        var $el = $(el);
        // on contrôle toujours un lien qui change de page (ex : nom du bénévole dans le planning)
        var href = $el.is('a') ? String($el.attr('href') || '') : '';
        if (href !== '' && href.charAt(0) !== '#' && href.indexOf('javascript:') !== 0 && $el.attr('target') !== '_blank') {
            return false;
        }
        return $el.closest(ZONE_PLANNING).length > 0
            || $el.closest('.modal').length > 0
            || $el.is(BTN_SAUVE) || $el.closest(BTN_SAUVE).length > 0
            || $el.is('a[target="_blank"]')
            || $el.is('[data-bs-toggle="collapse"], [data-bs-toggle="dropdown"], [data-bs-toggle="tooltip"], .navbar-toggler');
    }

    // clic ailleurs (liens, boutons, listes de bénévoles / secteurs...)
    document.addEventListener('click', function (e) {
        if (!estModifie()) {
            return;
        }
        var cible = e.target.closest('a[href], button, [onclick], li[data-id], .list-group-item');
        if (!cible || estSansRisque(cible)) {
            return;
        }
        e.preventDefault();
        e.stopImmediatePropagation();
        demander(function () {
            cible.click();
        });
    }, true);

    // ouverture d'une liste déroulante (édition, secteur, bénévole...)
    document.addEventListener('mousedown', function (e) {
        var sel = e.target.closest('select');
        if (!sel || !estModifie() || estSansRisque(sel)) {
            return;
        }
        e.preventDefault();
        e.stopImmediatePropagation();
        demander(function () {
            sel.focus();
        });
    }, true);

    // fermeture de l'onglet, retour arrière, autre adresse
    window.addEventListener('beforeunload', function (e) {
        if (estModifie()) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

})(jQuery);
