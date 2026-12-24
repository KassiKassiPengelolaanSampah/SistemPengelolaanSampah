const workspace = document.querySelector('[data-kk-workspace]');

const passbookFilters = document.querySelector('.passbook-filters');
if (passbookFilters) {
    const area = passbookFilters.elements.rt;
    const names = passbookFilters.querySelector('datalist');
    const options = [...names.options];
    function filterSuggestions() {
        names.replaceChildren(...options.filter(option => !area.value || option.dataset.rt === area.value));
    }
    area.addEventListener('change', filterSuggestions);
    filterSuggestions();
}

if (workspace) {
    const menu = workspace.querySelector('[data-portal-menu]');
    const sidebarToggle = workspace.querySelector('[data-sidebar-toggle]');
    const nav = workspace.querySelector('#portal-nav');
    const compact = window.matchMedia('(max-width: 900px)');
    const sidebarKey = 'kassi-kassi.sidebar.collapsed';
    let collapsed = false;

    function updateSidebar() {
        const iconOnly = collapsed && !compact.matches;
        workspace.classList.toggle('sidebar-collapsed', iconOnly);
        sidebarToggle.setAttribute('aria-expanded', String(!iconOnly));
        sidebarToggle.title = iconOnly ? 'Perluas sidebar' : 'Ciutkan sidebar';
        sidebarToggle.setAttribute('aria-label', sidebarToggle.title);
    }

    sidebarToggle.addEventListener('click', () => {
        collapsed = !collapsed;
        updateSidebar();
        try {
            localStorage.setItem(sidebarKey, collapsed ? '1' : '0');
        } catch {
            // The toggle still works for this page.
        }
    });

    function showNavigation(open) {
        menu.setAttribute('aria-expanded', String(open));
        nav.hidden = !open;
    }

    function syncNavigation() {
        try {
            collapsed = localStorage.getItem(sidebarKey) === '1';
        } catch {
            // Keep the current layout when the browser blocks storage.
        }
        menu.hidden = !compact.matches;
        sidebarToggle.hidden = compact.matches;
        showNavigation(!compact.matches);
        updateSidebar();
    }

    menu.addEventListener('click', () => showNavigation(nav.hidden));
    workspace.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !compact.matches || nav.hidden) return;
        if (nav.contains(event.target) || menu.contains(event.target)) {
            showNavigation(false);
            menu.focus();
        }
    });
    compact.addEventListener('change', syncNavigation);
    window.addEventListener('pageshow', event => {
        if (event.persisted) syncNavigation();
    });
    syncNavigation();

    const period = workspace.querySelector('[data-bank-period]');
    if (period) {
        const syncPeriod = () => {
            for (const field of period.form.querySelectorAll('[data-period-field]')) {
                field.hidden = field.dataset.periodField !== period.value;
                field.querySelector('input').disabled = field.hidden;
            }
        };
        period.addEventListener('change', syncPeriod);
        window.addEventListener('pageshow', syncPeriod);
        syncPeriod();
    }

    const hover = window.matchMedia('(hover: hover) and (prefers-reduced-motion: no-preference)');
    for (const card of workspace.querySelectorAll('[data-card-hover]')) {
        card.addEventListener('pointermove', (event) => {
            if (!hover.matches || event.pointerType === 'touch') return;
            const rect = card.getBoundingClientRect();
            card.style.setProperty('--hover-x', event.clientX - rect.left + 'px');
            card.style.setProperty('--hover-y', event.clientY - rect.top + 'px');
        });
    }

    const bankPhotoForm = workspace.querySelector('[data-bank-photo-form]');
    if (bankPhotoForm) {
        const input = bankPhotoForm.elements.photo;
        const remove = bankPhotoForm.elements.remove_photo;
        const preview = bankPhotoForm.querySelector('[data-bank-photo-preview]');
        const image = preview.querySelector('img');
        const placeholder = preview.querySelector('.bank-photo-placeholder');
        const savedPhoto = image.getAttribute('src');
        let previewUrl;

        function showBankPhoto() {
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            const file = input.files[0];
            const canPreview = file && ['image/jpeg', 'image/png', 'image/webp'].includes(file.type);
            previewUrl = canPreview ? URL.createObjectURL(file) : null;
            const source = remove?.checked ? null : previewUrl || savedPhoto;

            image.hidden = !source;
            placeholder.hidden = Boolean(source);
            if (source) {
                image.src = source;
            } else {
                image.removeAttribute('src');
            }
        }

        input.addEventListener('change', () => {
            if (remove && input.files.length) remove.checked = false;
            showBankPhoto();
        });
        remove?.addEventListener('change', () => {
            if (remove.checked) input.value = '';
            showBankPhoto();
        });
        showBankPhoto();
    }

    for (const table of workspace.querySelectorAll('.db-records .table-wrap')) {
        function syncTableScroll() {
            if (table.scrollWidth > table.clientWidth) {
                table.tabIndex = 0;
                table.setAttribute('role', 'region');
                table.setAttribute('aria-labelledby', table.closest('section').getAttribute('aria-labelledby'));
            } else {
                table.removeAttribute('tabindex');
                table.removeAttribute('role');
                table.removeAttribute('aria-labelledby');
            }
        }
        new ResizeObserver(syncTableScroll).observe(table);
        syncTableScroll();
    }

    for (const section of workspace.querySelectorAll('[data-db-tabs]')) {
        const list = section.querySelector('[data-db-tablist]');
        const tabs = [...list.querySelectorAll('[data-db-tab]')];
        const panels = tabs.map((tab) => document.getElementById(tab.dataset.dbTab));

        function select(index, focus = false) {
            tabs.forEach((tab, position) => {
                const selected = index === position;
                tab.setAttribute('aria-selected', String(selected));
                tab.tabIndex = selected ? 0 : -1;
                panels[position].hidden = !selected;
            });
            if (focus) tabs[index].focus();
        }

        list.setAttribute('role', 'tablist');
        tabs.forEach((tab, index) => {
            const panel = panels[index];
            tab.setAttribute('role', 'tab');
            tab.setAttribute('aria-controls', panel.id);
            panel.setAttribute('role', 'tabpanel');
            panel.setAttribute('aria-labelledby', tab.id);
            panel.tabIndex = 0;
            tab.addEventListener('click', () => select(index));
            tab.addEventListener('keydown', (event) => {
                const movement = {
                    ArrowLeft: (index - 1 + tabs.length) % tabs.length,
                    ArrowRight: (index + 1) % tabs.length,
                    Home: 0,
                    End: tabs.length - 1,
                };
                if (!Object.hasOwn(movement, event.key)) return;
                event.preventDefault();
                select(movement[event.key], true);
            });
        });
        select(0);
    }
}
