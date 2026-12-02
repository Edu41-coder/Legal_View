// Anima los contadores de 0 a su valor. El valor real ya viene en el HTML.
(function () {
    'use strict';

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const DURATION = 600;
    document.querySelectorAll('[data-counter]').forEach((element) => {
        const target = Number(element.dataset.counter);
        if (!Number.isFinite(target) || target <= 0) return;

        let start;
        requestAnimationFrame(function step(now) {
            start ??= now;
            const progress = Math.min((now - start) / DURATION, 1);
            element.textContent = Math.round(target * progress);
            if (progress < 1) requestAnimationFrame(step);
        });
    });
})();
