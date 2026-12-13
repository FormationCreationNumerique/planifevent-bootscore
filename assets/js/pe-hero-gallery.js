/**
 * Galerie d'images en parallaxe du bandeau d'accueil (voir src/Core/HeroGallery.php)
 * [V2] nouveau fichier : reprend l'image d'en-tête de l'ancien thème wp-bootstrap-4
 *
 *  - Diaporama : une image toutes les 2 s, en fondu, même si "réduire les animations"
 *    est activé dans le système (Windows le coche souvent par défaut, ce qui figeait la galerie)
 *  - toutes les images sont préchargées au démarrage : avec 2 s par image il faut qu'elles soient prêtes
 *  - la 1re image est dans le html (style=...), les autres dans data-bg -> background-image
 *  - Parallaxe : le calque d'images glisse moins vite que la page pendant le défilement
 *  - Accessibilité : si le visiteur a demandé "réduire les animations", seule la parallaxe
 *    est désactivée (le mouvement au défilement est ce qui gêne le plus)
 */
(function () {
    'use strict';

    var hero = document.querySelector('.pe-hero--gallery');
    if (!hero) {
        return;
    }

    var layer = hero.querySelector('.pe-hero-bg');
    var slides = hero.querySelectorAll('.pe-hero-slide');
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // ---------------------------------------------------------------- diaporama
    var DELAI_MS = 2000; // durée d'affichage de chaque image
    var current = 0;
    var timer = null;

    function load(slide) {
        if (slide && slide.dataset.bg) {
            slide.style.backgroundImage = 'url("' + slide.dataset.bg + '")';
            slide.removeAttribute('data-bg');
        }
    }

    function next() {
        var following = (current + 1) % slides.length;
        load(slides[following]);
        slides[current].classList.remove('is-active');
        slides[following].classList.add('is-active');
        current = following;
        load(slides[(current + 1) % slides.length]); // précharge la suivante
    }

    function start() {
        if (!timer && slides.length > 1) {
            timer = window.setInterval(next, DELAI_MS);
        }
    }

    function stop() {
        window.clearInterval(timer);
        timer = null;
    }

    if (slides.length > 1) {
        // précharge toutes les images : avec 2 s par image, il faut qu'elles soient prêtes
        for (var i = 1; i < slides.length; i++) { load(slides[i]); }
        start();
        // pas de diaporama quand l'onglet est en arrière-plan (économie de batterie)
        document.addEventListener('visibilitychange', function () {
            document.hidden ? stop() : start();
        });
    }

    // ---------------------------------------------------------------- parallaxe
    if (reduceMotion || !layer) {
        return;
    }

    var VITESSE = 0.35; // 0 = image fixe avec la page, 1 = image immobile à l'écran
    var ticking = false;

    function update() {
        var rect = hero.getBoundingClientRect();
        // inutile de calculer quand le bandeau n'est plus visible
        if (rect.bottom > 0 && rect.top < window.innerHeight) {
            layer.style.transform = 'translate3d(0,' + (-rect.top * VITESSE).toFixed(1) + 'px,0)';
        }
        ticking = false;
    }

    window.addEventListener('scroll', function () {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(update);
        }
    }, { passive: true });

    update();
})();
