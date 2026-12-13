/**
 * PlanifEvent - filet de sécurité Bootstrap 4 -> Bootstrap 5.
 * [V2] nouveau fichier (passage de wp-bootstrap-4 à Bootscore / Bootstrap 5)
 *
 * Le HTML du thème a été converti en Bootstrap 5 (data-bs-toggle, data-bs-dismiss...)
 * Mais une partie du HTML est fabriquée dynamiquement (chaînes construites en PHP dans
 * inc/legacy/ajax.php ou en JavaScript) : si un ancien attribut "data-toggle" a échappé
 * à la conversion, ce script le traduit à la volée, y compris dans le HTML ajouté après
 * le chargement de la page (réponses AJAX)
 *
 * Ce fichier pourra être supprimé quand tout le HTML généré sera passé en Bootstrap 5.
 */
(function () {
    'use strict';

    // attributs Bootstrap 4 -> équivalent Bootstrap 5
    var ATTRS = ['toggle', 'target', 'dismiss', 'parent', 'placement', 'content', 'trigger', 'backdrop', 'keyboard', 'ride', 'slide', 'html', 'container'];
    var SELECTOR = ATTRS.map(function (a) { return '[data-' + a + ']'; }).join(',');

    /** Ajoute data-bs-xxx à partir de data-xxx sur un élément (sans écraser une valeur existante) */
    function upgradeElement(el) {
        ATTRS.forEach(function (a) {
            var old = el.getAttribute('data-' + a);
            if (old !== null && !el.hasAttribute('data-bs-' + a)) {
                el.setAttribute('data-bs-' + a, old);
            }
        });
        // bouton de fermeture Bootstrap 4 (<button class="close">×</button>) -> .btn-close
        if (el.classList && el.classList.contains('close') && el.getAttribute('data-bs-dismiss')) {
            el.classList.add('btn-close');
            el.innerHTML = '';
        }
    }

    /** Traite un élément et tous ses descendants */
    function upgradeTree(root) {
        if (!root || root.nodeType !== 1) {
            return;
        }
        if (root.matches && root.matches(SELECTOR)) {
            upgradeElement(root);
        }
        root.querySelectorAll(SELECTOR).forEach(upgradeElement);
    }

    function start() {
        upgradeTree(document.body);

        // surveille le HTML injecté plus tard (réponses AJAX, modales construites en JS...)
        new MutationObserver(function (mutations) {
            mutations.forEach(function (m) {
                m.addedNodes.forEach(upgradeTree);
            });
        }).observe(document.body, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
