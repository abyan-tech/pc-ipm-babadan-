import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

const initializeFadeUpAnimations = () => {
    const regions = [...document.querySelectorAll('[data-home-fade-up-region]')];

    if (
        regions.length === 0
        || window.matchMedia('(prefers-reduced-motion: reduce)').matches
        || !('IntersectionObserver' in window)
    ) {
        return;
    }

    const selector = [
        'h1',
        'h2',
        'h3',
        'p',
        'section',
        'article',
        '.ipm-card',
        'form',
        'a',
        'button',
        'input',
        'select',
        'textarea',
        'img',
        'li',
        'table tbody tr',
    ].join(',');

    const targets = regions.flatMap((region) => [...region.querySelectorAll(selector)])
        .filter((element) => !element.closest('[x-transition], [x-show]'));

    if (targets.length === 0) {
        return;
    }

    const groupIndexes = new Map();

    targets.forEach((element) => {
        const group = element.closest('[data-home-fade-up-region]');
        const index = groupIndexes.get(group) ?? 0;

        element.style.setProperty('--fade-up-delay', `${Math.min(index * 90, 450)}ms`);
        element.dataset.homeFadeUp = 'pending';
        groupIndexes.set(group, index + 1);
    });

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                return;
            }

            entry.target.dataset.homeFadeUp = 'visible';
            observer.unobserve(entry.target);
        });
    }, {
        threshold: 0.12,
        rootMargin: '0px 0px -24px 0px',
    });

    requestAnimationFrame(() => {
        targets.forEach((target) => observer.observe(target));
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeFadeUpAnimations, { once: true });
} else {
    initializeFadeUpAnimations();
}
