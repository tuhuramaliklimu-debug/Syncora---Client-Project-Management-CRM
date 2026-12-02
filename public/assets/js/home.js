// public/assets/js/home.js — landing page motion: pointer-driven 3D tilt, scroll reveal, nav state.
// Everything is decorative; the page is complete without this file.
(function () {
    'use strict';

    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    // Nav gets a firmer glass once the page scrolls
    var nav = document.querySelector('[data-nav]');
    if (nav) {
        var onScroll = function () { nav.classList.toggle('is-scrolled', window.scrollY > 12); };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    // Scroll reveal
    var revealEls = document.querySelectorAll('[data-reveal]');
    if (!('IntersectionObserver' in window)) {
        revealEls.forEach(function (el) { el.classList.add('is-in'); });
    } else {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        revealEls.forEach(function (el) { io.observe(el); });
    }

    if (reduce || !finePointer) return;

    // Hero scene follows the pointer across the whole hero
    var hero = document.querySelector('.hm-hero');
    var stack = document.querySelector('[data-stack]');
    if (hero && stack) {
        hero.addEventListener('pointermove', function (e) {
            var r = hero.getBoundingClientRect();
            var x = (e.clientX - r.left) / r.width - 0.5;
            var y = (e.clientY - r.top) / r.height - 0.5;
            stack.style.setProperty('--ry', (-18 + x * 22).toFixed(2) + 'deg');
            stack.style.setProperty('--rx', (12 - y * 16).toFixed(2) + 'deg');
        });
        hero.addEventListener('pointerleave', function () {
            stack.style.removeProperty('--ry');
            stack.style.removeProperty('--rx');
        });
    }

    // Cards tilt toward the pointer, with a soft light spot
    document.querySelectorAll('[data-tilt]').forEach(function (card) {
        card.addEventListener('pointermove', function (e) {
            var r = card.getBoundingClientRect();
            var x = (e.clientX - r.left) / r.width;
            var y = (e.clientY - r.top) / r.height;
            card.classList.add('is-tilting');
            card.style.setProperty('--ry', ((x - 0.5) * 12).toFixed(2) + 'deg');
            card.style.setProperty('--rx', ((0.5 - y) * 12).toFixed(2) + 'deg');
            card.style.setProperty('--mx', (x * 100).toFixed(1) + '%');
            card.style.setProperty('--my', (y * 100).toFixed(1) + '%');
        });
        card.addEventListener('pointerleave', function () {
            card.classList.remove('is-tilting');
            card.style.setProperty('--rx', '0deg');
            card.style.setProperty('--ry', '0deg');
        });
    });
})();
