export function setupCustomerPicker(deposit, bank) {
    const picker = deposit.querySelector('[data-customer-picker]');
    const search = picker.querySelector('[role="combobox"]');
    const menu = picker.querySelector('.customer-menu');
    const options = [...menu.querySelectorAll('[role="option"]')];
    const labels = new Map(options.map(option => [
        option,
        option.querySelector('span').textContent + ' · ' + option.querySelector('small').textContent,
    ]));
    const customer = deposit.elements.customer_id;
    const lookup = deposit.querySelector('[data-find-customer]');
    const result = deposit.querySelector('[data-customer-result]');
    const number = deposit.elements.customer_number;
    const phone = deposit.elements.customer_phone;
    let active;
    let external = false;
    let request;

    function highlight(option) {
        active?.classList.remove('highlighted');
        active = option;
        if (option) {
            option.classList.add('highlighted');
            search.setAttribute('aria-activedescendant', option.id);
            option.scrollIntoView({ block: 'nearest' });
        } else {
            search.removeAttribute('aria-activedescendant');
        }
    }

    function close() {
        highlight(null);
        menu.hidden = true;
        search.setAttribute('aria-expanded', 'false');
    }

    function open() {
        if (search.disabled) return;
        const query = customer.value ? '' : search.value.trim().toLowerCase();
        highlight(null);
        for (const option of options) {
            option.hidden = option.dataset.bank !== bank.value || !labels.get(option).toLowerCase().includes(query);
            option.setAttribute('aria-selected', String(option.dataset.id === customer.value));
        }
        menu.querySelector('[role="status"]').hidden = options.some(option => !option.hidden);
        menu.hidden = false;
        menu.scrollTop = 0;
        search.setAttribute('aria-expanded', 'true');
    }

    function resetLookup() {
        request?.abort();
        lookup.disabled = false;
        result.textContent = '';
        if (external) {
            customer.value = search.value = '';
            external = false;
        }
    }

    function choose(option) {
        resetLookup();
        customer.value = option.dataset.id;
        search.value = labels.get(option);
        search.setCustomValidity('');
        close();
    }

    function syncBank() {
        resetLookup();
        close();
        search.disabled = !bank.value;
        search.placeholder = bank.value ? 'Cari nama atau nomor induk' : 'Pilih bank terlebih dahulu';
        const selected = options.find(option => option.dataset.id === customer.value && option.dataset.bank === bank.value);
        if (selected) {
            choose(selected);
        } else {
            customer.value = search.value = '';
            search.setCustomValidity('');
        }
    }

    search.addEventListener('input', () => {
        external = false;
        resetLookup();
        customer.value = '';
        search.setCustomValidity(search.value ? 'Pilih nasabah dari hasil pencarian.' : '');
        open();
    });
    search.addEventListener('focus', open);
    search.addEventListener('click', () => {
        if (customer.value) search.select();
        if (menu.hidden) open();
    });
    picker.querySelector('[data-customer-toggle]').addEventListener('click', () => {
        if (!menu.hidden) return close();
        search.focus();
        open();
    });
    picker.addEventListener('mousedown', event => {
        if (event.target.closest('button, [role="option"]')) event.preventDefault();
    });
    picker.addEventListener('focusout', event => {
        if (!picker.contains(event.relatedTarget)) close();
    });
    menu.addEventListener('click', event => {
        const option = event.target.closest('[role="option"]');
        if (option) choose(option);
    });
    search.addEventListener('keydown', event => {
        if (event.key === 'Escape') close();
        if (event.key === 'Enter' && !menu.hidden && !event.isComposing) {
            event.preventDefault();
            const match = active ?? options.find(option => !option.hidden && (!customer.value || option.dataset.id === customer.value));
            if (match) choose(match);
        }
        if (!['ArrowUp', 'ArrowDown'].includes(event.key)) return;
        event.preventDefault();
        if (menu.hidden) open();
        const visible = options.filter(option => !option.hidden);
        const index = visible.indexOf(active);
        const next = event.key === 'ArrowDown' ? index + 1 : index < 1 ? visible.length - 1 : index - 1;
        highlight(visible[next] ?? visible[0]);
    });
    bank.addEventListener('change', syncBank);
    syncBank();

    number.addEventListener('input', resetLookup);
    phone.addEventListener('input', resetLookup);
    lookup.addEventListener('click', async () => {
        resetLookup();
        if (!number.value.trim() || !phone.value.trim() || !bank.value) {
            result.textContent = 'Pilih bank penerima dan lengkapi nomor induk serta nomor HP.';
            return;
        }
        customer.value = search.value = '';
        search.setCustomValidity('');
        lookup.disabled = true;
        const controller = new AbortController();
        request = controller;
        try {
            const response = await fetch(deposit.dataset.customerUrl, {
                method: 'POST',
                signal: controller.signal,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': deposit.elements._token.value,
                },
                body: JSON.stringify({ number: number.value.trim(), phone: phone.value.trim() }),
            });
            if (!response.ok) {
                result.textContent = response.status === 404 ? 'Nasabah tidak ditemukan.' : 'Pencarian gagal. Coba lagi.';
                return;
            }
            const account = await response.json();
            if (controller.signal.aborted) return;
            external = true;
            number.value = account.number;
            customer.value = account.id;
            search.value = account.name + ' · ' + account.number;
            result.textContent = 'Terpilih · ' + account.name;
            close();
        } catch (error) {
            if (error.name !== 'AbortError') result.textContent = 'Pencarian gagal. Periksa koneksi Anda.';
        } finally {
            if (request === controller) lookup.disabled = false;
        }
    });
}
