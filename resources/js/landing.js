const landing = document.querySelector('[data-kk-landing]');

if (landing) {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const carousel = landing.querySelector('[data-kk-carousel]');
    const track = carousel.querySelector('.kk-location-track');
    const cards = [...track.children];
    const dots = carousel.querySelectorAll('.kk-carousel-dots li');
    let timer;
    let visible = !('IntersectionObserver' in window);

    function cardOffset(card) {
        return card.getBoundingClientRect().left - track.getBoundingClientRect().left + track.scrollLeft;
    }

    function activeCard() {
        const center = track.getBoundingClientRect().left + track.clientWidth / 2;
        return cards.findIndex((card) => card.getBoundingClientRect().right > center);
    }

    function updateCarousel() {
        const index = activeCard();
        dots.forEach((dot, position) => {
            dot.setAttribute('aria-current', position === index ? 'true' : 'false');
        });
    }

    function advance() {
        const target = (activeCard() + 1) % cards.length;
        track.scrollTo({
            left: cardOffset(cards[target]),
            behavior: target === 0 && cards.length > 2 ? 'instant' : 'smooth',
        });
        scheduleSlide();
    }

    function scheduleSlide() {
        clearTimeout(timer);
        if (!visible || document.hidden || reducedMotion.matches) {
            return;
        }
        timer = setTimeout(advance, 5000);
    }

    if (cards.length > 1) {
        track.addEventListener('scroll', updateCarousel, { passive: true });
        track.addEventListener('scrollend', scheduleSlide);
        document.addEventListener('visibilitychange', scheduleSlide);
        reducedMotion.addEventListener('change', scheduleSlide);
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(([entry]) => {
                visible = entry.isIntersecting;
                scheduleSlide();
            }).observe(track);
        } else {
            scheduleSlide();
        }
        updateCarousel();
    }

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
