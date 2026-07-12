/**
 * Riamel Landing Page — navbar, counters, scroll reveals, mobile carousel
 */
(function () {
    'use strict';

    const navWrap = document.querySelector('.landing-nav-wrap');
    const navToggle = document.querySelector('.landing-nav-toggle');
    const navLinks = document.querySelector('.landing-nav-links');
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function onScroll() {
        if (!navWrap) return;
        navWrap.classList.toggle('is-scrolled', window.scrollY > 24);
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    if (navToggle && navLinks) {
        navToggle.addEventListener('click', function () {
            const open = navLinks.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        navLinks.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                navLinks.classList.remove('is-open');
                navToggle.setAttribute('aria-expanded', 'false');
            });
        });
    }

    document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
        anchor.addEventListener('click', function (e) {
            const id = anchor.getAttribute('href');
            if (!id || id === '#') return;
            const target = document.querySelector(id);
            if (!target) return;
            e.preventDefault();
            const offset = parseInt(getComputedStyle(document.documentElement).getPropertyValue('--nav-h'), 10) || 72;
            const top = target.getBoundingClientRect().top + window.scrollY - offset;
            window.scrollTo({ top: top, behavior: prefersReducedMotion ? 'auto' : 'smooth' });
        });
    });

    /* Active nav section highlight */
    const sectionIds = ['home', 'features', 'workflow', 'showcase', 'analytics', 'platform', 'security', 'contact'];
    const navAnchors = navLinks ? Array.from(navLinks.querySelectorAll('a[href^="#"]')) : [];

    function updateActiveNav() {
        if (!navAnchors.length) return;
        const offset = (parseInt(getComputedStyle(document.documentElement).getPropertyValue('--nav-h'), 10) || 72) + 48;
        let current = 'home';
        sectionIds.forEach(function (id) {
            const el = document.getElementById(id);
            if (el && el.getBoundingClientRect().top <= offset) {
                current = id;
            }
        });
        navAnchors.forEach(function (a) {
            const href = a.getAttribute('href').slice(1);
            a.classList.toggle('is-active', href === current);
        });
    }
    window.addEventListener('scroll', updateActiveNav, { passive: true });
    updateActiveNav();

    const revealEls = document.querySelectorAll('.reveal');
    if (!prefersReducedMotion && revealEls.length && 'IntersectionObserver' in window) {
        const revealObs = new IntersectionObserver(
            function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        revealObs.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.1, rootMargin: '0px 0px -32px 0px' }
        );
        revealEls.forEach(function (el) { revealObs.observe(el); });
    } else {
        revealEls.forEach(function (el) { el.classList.add('is-visible'); });
    }

    function animateCounter(el) {
        const target = parseFloat(el.dataset.count) || 0;
        const suffix = el.dataset.suffix || '';
        const prefix = el.dataset.prefix || '';
        const decimals = parseInt(el.dataset.decimals || '0', 10);
        const duration = prefersReducedMotion ? 0 : 1400;
        const start = performance.now();

        function tick(now) {
            const progress = duration === 0 ? 1 : Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            const current = target * eased;
            el.textContent =
                prefix +
                current.toLocaleString('en-US', {
                    minimumFractionDigits: decimals,
                    maximumFractionDigits: decimals,
                }) +
                suffix;
            if (progress < 1) requestAnimationFrame(tick);
        }
        requestAnimationFrame(tick);
    }

    const counters = document.querySelectorAll('[data-count]');
    if (!prefersReducedMotion && counters.length && 'IntersectionObserver' in window) {
        const counterObs = new IntersectionObserver(
            function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        animateCounter(entry.target);
                        counterObs.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.4 }
        );
        counters.forEach(function (el) { counterObs.observe(el); });
    } else if (counters.length) {
        counters.forEach(animateCounter);
    }

    const showcaseTrack = document.querySelector('.showcase-track');
    const showcaseDots = document.querySelectorAll('.showcase-dot');
    if (showcaseTrack && showcaseDots.length) {
        showcaseDots.forEach(function (dot, i) {
            dot.addEventListener('click', function () {
                const card = showcaseTrack.children[i];
                if (card) {
                    card.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth', inline: 'center', block: 'nearest' });
                }
                showcaseDots.forEach(function (d) { d.classList.remove('active'); });
                dot.classList.add('active');
            });
        });

        showcaseTrack.addEventListener('scroll', function () {
            const scrollLeft = showcaseTrack.scrollLeft;
            const cardWidth = showcaseTrack.children[0] ? showcaseTrack.children[0].offsetWidth : 1;
            const index = Math.round(scrollLeft / (cardWidth + 16));
            showcaseDots.forEach(function (d, i) { d.classList.toggle('active', i === index); });
        }, { passive: true });
    }
})();
