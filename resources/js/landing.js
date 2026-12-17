const landing = document.querySelector('[data-kk-landing]');

if (landing) {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const carousel = landing.querySelector('[data-kk-carousel]');
    const track = carousel.querySelector('.kk-location-track');
    const cards = [...track.children];
    const previous = carousel.querySelector('[data-kk-prev]');
    const next = carousel.querySelector('[data-kk-next]');
    const count = carousel.querySelector('[data-kk-count]');
    const progress = carousel.querySelector('[data-kk-progress]');
    const formatNumber = (number) => String(number).padStart(2, '0');
    let requestedCard = null;

    function cardOffset(card) {
        return card.getBoundingClientRect().left - track.getBoundingClientRect().left + track.scrollLeft;
    }

    function activeCard() {
        const left = track.getBoundingClientRect().left;
        return cards.findIndex((card) => card.getBoundingClientRect().right > left + 1);
    }

    function updateCarousel() {
        if (!cards.length) {
            previous.disabled = next.disabled = true;
            count.textContent = '00 / 00';
            progress.style.width = '0%';
            return;
        }
        const atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 2;
        const index =
            atEnd && track.scrollWidth > track.clientWidth ? cards.length - 1 : Math.max(0, activeCard());
        count.textContent = formatNumber(index + 1) + ' / ' + formatNumber(cards.length);
        progress.style.width = ((index + 1) / cards.length) * 100 + '%';
        previous.disabled = track.scrollLeft < 2;
        next.disabled = atEnd;
    }

    function advance(direction) {
        const index = requestedCard ?? Math.max(0, activeCard());
        const target = Math.min(cards.length - 1, Math.max(0, index + direction));
        if (!cards[target]) return;
        requestedCard = target;
        track.scrollTo({
            left: cardOffset(cards[target]),
            behavior: reducedMotion.matches ? 'instant' : 'smooth',
        });
    }

    previous.addEventListener('click', () => advance(-1));
    next.addEventListener('click', () => advance(1));
    track.addEventListener('scroll', updateCarousel, { passive: true });
    track.addEventListener('scrollend', () => {
        requestedCard = null;
    });
    for (const event of ['pointerdown', 'wheel', 'keydown']) {
        track.addEventListener(
            event,
            () => {
                requestedCard = null;
            },
            { passive: true },
        );
    }
    new ResizeObserver(() => {
        requestedCard = null;
        updateCarousel();
    }).observe(track);
    updateCarousel();

    const tabList = landing.querySelector('[data-kk-tabs]');
    const tabs = [...tabList.querySelectorAll('[data-kk-tab]')];
    const panels = [...landing.querySelectorAll('[data-kk-tab-panel]')];

    const guideArt = landing.querySelector('[data-kk-guide-art]');
    const guideCaption = landing.querySelector('[data-kk-guide-caption]');

    function selectTab(index, moveFocus = false) {
        guideArt.dataset.kkGuideArt = tabs[index].dataset.kkTab;
        guideCaption.textContent = 'Contoh ' + tabs[index].textContent.toLowerCase();
        tabs.forEach((tab, i) => {
            const active = i === index;
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
            panels[i].hidden = !active;
        });
        if (moveFocus) tabs[index].focus();
    }

    tabList.setAttribute('role', 'tablist');
    tabs.forEach((tab, index) => {
        const panel = panels[index];
        tab.setAttribute('role', 'tab');
        tab.setAttribute('aria-controls', panel.id);
        panel.setAttribute('role', 'tabpanel');
        panel.setAttribute('aria-labelledby', tab.id);
        panel.tabIndex = 0;
        tab.addEventListener('click', () => selectTab(index));
        tab.addEventListener('keydown', (event) => {
            const last = tabs.length - 1;
            const movements = {
                ArrowRight: index === last ? 0 : index + 1,
                ArrowLeft: index === 0 ? last : index - 1,
                Home: 0,
                End: last,
            };
            if (!Object.hasOwn(movements, event.key)) return;
            event.preventDefault();
            selectTab(movements[event.key], true);
        });
    });
    selectTab(0);

    const dialog = landing.querySelector('[data-kk-steps]');
    const walkthrough = landing.querySelector('[data-kk-open-steps]');
    if (typeof dialog.showModal === 'function') {
        walkthrough.setAttribute('aria-haspopup', 'dialog');
        walkthrough.addEventListener('click', (event) => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            dialog.showModal();
        });
        dialog.querySelector('[data-kk-dialog-location]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (event) => {
            if (event.target !== dialog) return;
            const box = dialog.getBoundingClientRect();
            if (
                event.clientX < box.left ||
                event.clientX > box.right ||
                event.clientY < box.top ||
                event.clientY > box.bottom
            )
                dialog.close();
        });
    }

    if (!reducedMotion.matches && 'IntersectionObserver' in window) {
        const reveal = new IntersectionObserver(
            (entries, observer) => {
                for (const entry of entries) {
                    if (!entry.isIntersecting) continue;
                    entry.target.setAttribute('data-kk-visible', '');
                    observer.unobserve(entry.target);
                }
            },
            { threshold: 0.22 },
        );
        landing.querySelectorAll('.kk-panel').forEach((panel) => reveal.observe(panel));
    }
}
