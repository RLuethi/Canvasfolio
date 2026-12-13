(() => {
    'use strict';

    const init = () => {
        document.querySelectorAll('.com-canvasfolio-lightbox-grid').forEach((grid) => {
            if (grid.dataset.lightboxReady === '1') return;
            const links = Array.from(grid.querySelectorAll('a[data-cf-lightbox]'));
            const dialog = grid.parentElement.querySelector('dialog[data-cf-dialog]');
            if (!dialog || !links.length) return;
            grid.dataset.lightboxReady = '1';

            const image = dialog.querySelector('[data-cf-dialog-image]');
            const caption = dialog.querySelector('[data-cf-dialog-caption]');
            const close = dialog.querySelector('[data-cf-close]');
            const previous = dialog.querySelector('[data-cf-previous]');
            const next = dialog.querySelector('[data-cf-next]');
            let current = 0;
            let opener = null;

            const show = (index) => {
                current = (index + links.length) % links.length;
                const link = links[current];
                const thumb = link.querySelector('img');
                image.src = link.href;
                image.alt = thumb ? thumb.alt : '';
                caption.textContent = link.dataset.caption || (thumb ? (thumb.alt || thumb.title || '') : '');
                previous.disabled = links.length < 2;
                next.disabled = links.length < 2;
            };

            links.forEach((link, index) => link.addEventListener('click', (event) => {
                event.preventDefault();
                opener = link;
                show(index);
                if (typeof dialog.showModal === 'function') {
                    dialog.showModal();
                    close.focus();
                } else {
                    window.location.href = link.href;
                }
            }));

            close.addEventListener('click', () => dialog.close());
            previous.addEventListener('click', () => show(current - 1));
            next.addEventListener('click', () => show(current + 1));
            dialog.addEventListener('close', () => {
                image.removeAttribute('src');
                if (opener) opener.focus();
            });
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) dialog.close();
            });
            dialog.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowLeft' && links.length > 1) {
                    event.preventDefault();
                    show(current - 1);
                }
                if (event.key === 'ArrowRight' && links.length > 1) {
                    event.preventDefault();
                    show(current + 1);
                }
            });
        });
    };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
