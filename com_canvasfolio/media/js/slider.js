(() => {
    'use strict';

    const init = () => {
        document.querySelectorAll('[data-cf-slider]').forEach((slider) => {
            if (slider.dataset.cfReady === '1') return;
            const slides = Array.from(slider.querySelectorAll('[data-cf-slide]'));
            if (!slides.length) return;
            slider.dataset.cfReady = '1';
            const previous = slider.querySelector('[data-cf-prev]');
            const next = slider.querySelector('[data-cf-next]');
            const counter = slider.querySelector('[data-cf-counter]');
            let current = Math.max(0, slides.findIndex((slide) => slide.classList.contains('is-active')));

            const show = (index) => {
                current = (index + slides.length) % slides.length;
                slides.forEach((slide, i) => {
                    const active = i === current;
                    slide.hidden = !active;
                    slide.classList.toggle('is-active', active);
                });
                if (counter) counter.textContent = `${current + 1} / ${slides.length}`;
            };

            previous?.addEventListener('click', () => show(current - 1));
            next?.addEventListener('click', () => show(current + 1));
            slider.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowLeft') { event.preventDefault(); show(current - 1); }
                if (event.key === 'ArrowRight') { event.preventDefault(); show(current + 1); }
            });
            slider.tabIndex = 0;
            show(current);
        });
    };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
