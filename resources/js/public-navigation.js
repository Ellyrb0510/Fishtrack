import { initializeLandingMotion } from './landing-motion.js';

const header = document.querySelector('[data-public-header]');
const menu = header?.querySelector('[data-public-menu]');
const hero = document.querySelector('[data-landing-hero]');

if (header && hero) {
    const links = [...header.querySelectorAll('[data-public-section]')];
    const sections = [...new Set(links.map((link) => link.dataset.publicSection))]
        .map((id) => document.getElementById(id))
        .filter(Boolean);
    const updateMotion = initializeLandingMotion(hero);
    let frame = 0;
    let currentSection;

    const updatePage = () => {
        frame = 0;
        const heroBounds = hero.getBoundingClientRect();
        const guide = header.offsetHeight + 24;
        let activeSection = hero.id;

        for (const section of sections) {
            if (section.getBoundingClientRect().top > guide) {
                break;
            }
            activeSection = section.id;
        }

        if (window.scrollY > 0 && window.scrollY + window.innerHeight >= document.documentElement.scrollHeight - 2) {
            activeSection = sections.at(-1)?.id ?? activeSection;
        }

        header.toggleAttribute('data-scrolled', window.scrollY > 20);
        if (activeSection !== currentSection) {
            for (const link of links) {
                if (link.dataset.publicSection === activeSection) {
                    link.setAttribute('aria-current', 'location');
                } else {
                    link.removeAttribute('aria-current');
                }
            }
            currentSection = activeSection;
        }
        updateMotion(heroBounds);
    };

    const scheduleUpdate = () => {
        if (!frame) {
            frame = window.requestAnimationFrame(updatePage);
        }
    };

    updatePage();
    window.addEventListener('scroll', scheduleUpdate, { passive: true });
    window.addEventListener('resize', scheduleUpdate, { passive: true });
    window.addEventListener('pageshow', scheduleUpdate);
    window.addEventListener('load', scheduleUpdate, { once: true });
}

if (menu instanceof HTMLDetailsElement) {
    menu.addEventListener('click', (event) => {
        if (event.target.closest('a[href]')) {
            menu.open = false;
            menu.querySelector('summary').focus({ preventScroll: true });
        }
    });

    menu.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
}
