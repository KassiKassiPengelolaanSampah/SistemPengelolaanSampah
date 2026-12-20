export function setupCustomerPicker(deposit) {
    const picker = deposit.querySelector('[data-customer-picker]');
    const search = picker.querySelector('[role="combobox"]');
    const menu = picker.querySelector('.customer-menu');
    const list = menu.querySelector('[role="listbox"]');
    const status = menu.querySelector('[role="status"]');
    const bank = deposit.querySelector('#customer-bank');
    const warning = deposit.querySelector('#bank-warning');
    const customer = deposit.elements.customer_id;
    const token = deposit.elements.customer_token;
    const suggestions = JSON.parse(picker.dataset.customers);
    let results = [];
    let active;
    let timer;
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

    function selectCustomer(account) {
        customer.value = account?.id ?? '';
        token.value = account?.token ?? '';
        bank.value = account?.bank ?? '';
        warning.hidden = !account || String(account.bankId) === deposit.dataset.bankId;
        search.setCustomValidity(!account && search.value ? 'Pilih nasabah dari hasil pencarian.' : '');
    }

    function choose(option) {
        const account = results[option.dataset.index];
        search.value = account.name;
        selectCustomer(account);
        close();
    }

    function render(accounts, message = '') {
        highlight(null);
        results = accounts;
        list.replaceChildren(...accounts.map((account, index) => {
            const option = document.createElement('li');
            option.id = 'customer-' + account.id;
            option.dataset.index = index;
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', account.id.toString() === customer.value);
            const name = document.createElement('span');
            const origin = document.createElement('small');
            name.textContent = account.name;
            origin.textContent = account.bank;
            option.append(name, origin);
            return option;
        }));
        status.textContent = message;
        status.hidden = !message;
        menu.scrollTop = 0;
    }

    async function lookup(name) {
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
                body: JSON.stringify({ name }),
            });
            if (controller.signal.aborted) return;
            if (!response.ok) {
                const message = response.status === 429 ? 'Tunggu sebentar sebelum mencari lagi.'
                    : response.status === 422 ? 'Masukkan nama nasabah yang valid.'
                    : 'Pencarian gagal. Coba lagi.';
                render([], message);
                return;
            }
            const accounts = await response.json();
            if (controller.signal.aborted) return;
            const exact = accounts.filter(account => account.name.toLowerCase() === name.toLowerCase());
            if (!customer.value && exact.length === 1) selectCustomer(exact[0]);
            render(accounts, accounts.length ? '' : 'Nasabah tidak ditemukan.');
        } catch (error) {
            if (error.name !== 'AbortError') render([], 'Pencarian gagal. Periksa koneksi Anda.');
        }
    }

    function open() {
        clearTimeout(timer);
        request?.abort();
        menu.hidden = false;
        search.setAttribute('aria-expanded', 'true');
        const name = search.value.trim();
        if (name.length < 2) {
            const local = suggestions.filter(account => account.name.toLowerCase().includes(name.toLowerCase()));
            render(local, name || !local.length ? 'Ketik minimal 2 huruf untuk mencari di semua bank.' : '');
            return;
        }
        render([], 'Mencari nasabah…');
        timer = setTimeout(() => lookup(name), 300);
    }

    search.addEventListener('input', () => {
        selectCustomer(null);
        open();
    });
    search.addEventListener('focus', () => {
        if (customer.value) search.select();
        else open();
    });
    search.addEventListener('click', () => {
        if (customer.value) search.select();
        if (menu.hidden) open();
    });
    picker.addEventListener('mousedown', event => {
        if (event.target.closest('[role="option"]')) event.preventDefault();
    });
    picker.addEventListener('focusout', event => {
        if (!picker.contains(event.relatedTarget)) close();
    });
    menu.addEventListener('click', event => {
        const option = event.target.closest('[role="option"]');
        if (option) choose(option);
    });
    search.addEventListener('keydown', event => {
        if (event.isComposing) return;
        if (event.key === 'Escape') close();
        if (event.key === 'Enter' && !menu.hidden) {
            event.preventDefault();
            const match = active ?? list.querySelector('[aria-selected="true"]') ?? (results.length === 1 && list.firstElementChild);
            if (match) choose(match);
        }
        if (!['ArrowUp', 'ArrowDown'].includes(event.key)) return;
        event.preventDefault();
        if (menu.hidden) open();
        highlight(event.key === 'ArrowDown'
            ? active?.nextElementSibling ?? list.firstElementChild
            : active?.previousElementSibling ?? list.lastElementChild);
    });
}
