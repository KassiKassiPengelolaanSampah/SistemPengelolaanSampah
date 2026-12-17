import './landing.js';
import './workspace.js';
import { setupCustomerPicker } from './deposit-customer.js';

document.querySelector('[data-print-receipt]')?.addEventListener('click', () => window.print());

const currency = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 2,
});
const deposit = document.querySelector('[data-deposit-form]');

if (deposit) {
    const items = deposit.querySelector('[data-items]');
    const bank = deposit.querySelector('[data-bank-select]');
    const date = deposit.elements.deposited_at;
    const template = items.firstElementChild.cloneNode(true);
    const add = deposit.querySelector('[data-add-item]');
    let prices = {};
    let priceRequest;
    const dialog = document.querySelector('[data-type-dialog]');
    const catalog = [...deposit.querySelector('[data-type-catalog]').children].map(entry => ({
        ...entry.dataset,
        name: entry.textContent,
    }));

    setupCustomerPicker(deposit, bank);

    function matchType(row) {
        const category = row.querySelector('[data-category]').value;
        const input = row.querySelector('[data-type-name]');
        const id = row.querySelector('[data-type-id]');
        const hints = row.querySelector('[data-type-hints]');
        const matches = row.querySelector('[data-matches]');
        const query = input.value.trim().toLowerCase();
        const available = catalog.filter(type => type.category === category && (!type.bank || type.bank === bank.value));
        const exact = available.filter(type => type.name.toLowerCase() === query);
        const type = exact.find(type => type.id === id.value) ?? (exact.length === 1 ? exact[0] : null);
        id.value = type?.id ?? '';
        hints.hidden = !bank.value || !category || !query || Boolean(type);
        input.setCustomValidity(input.value && !query ? 'Ketik nama jenis sampah.' : '');
        matches.replaceChildren();
        if (hints.hidden) return;

        const choices = exact.length ? exact : available.filter(type => type.name.toLowerCase().includes(query)).slice(0, 4);
        const message = exact.length || !dialog
            ? 'Pilih jenis yang sesuai dengan katalog.'
            : 'Pilih jenis yang tersedia atau daftarkan jenis baru.';
        input.setCustomValidity(message);
        if (dialog) row.querySelector('[data-create-type]').hidden = exact.length > 0;
        matches.textContent = choices.length ? 'Pilih jenis:' : 'Jenis belum terdaftar.';
        for (const choice of choices) {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.chooseType = choice.id;
            const sameName = available.some(other => other.id !== choice.id && other.name.toLowerCase() === choice.name.toLowerCase());
            button.textContent = choice.name + (sameName ? (choice.bank ? ' · Bank ini' : ' · Bersama') : '');
            matches.append(button);
        }
    }

    function renderTotal() {
        let total = 0;
        let missingPrice = false;
        let valued = false;
        for (const row of items.children) {
            const category = row.querySelector('[data-category]').value;
            const id = row.querySelector('[data-type-id]').value;
            const type = catalog.find(type => type.id === id);
            valued ||= type?.valued === '1';
            const grams = Math.round(Number(row.querySelector('[data-weight]').value) * 1000);
            const price = type?.valued === '1' ? prices[id] : 0;
            const subtotal = Math.round((grams * Math.round(Number(price || 0) * 100)) / 1000);
            row.querySelector('[data-subtotal]').textContent =
                price === undefined ? 'Harga belum tersedia' : currency.format(subtotal / 100);
            const caption = row.querySelector('[data-caption]');
            const output = row.querySelector('[data-subtotal]');
            caption.textContent = 'Perkiraan nilai';
            if (category === 'organik' || category === 'residu') {
                caption.textContent = 'Tanpa nilai jual';
                output.textContent = category === 'organik' ? 'Bahan kompos' : 'Residu ke TPA';
            } else if (type?.valued === '1' && price) {
                caption.textContent = currency.format(price) + '/kg';
            } else if (type && type.valued !== '1') {
                output.textContent = 'Tanpa nilai jual';
            }
            missingPrice ||= price === undefined;
            total += subtotal;
            const remove = row.querySelector('[data-remove-item]');
            remove.disabled = items.children.length === 1;
            remove.title = remove.disabled ? 'Setoran harus memiliki minimal satu item' : 'Hapus item ini';
        }
        deposit.querySelector('[data-total]').textContent = missingPrice
            ? 'Periksa harga item'
            : currency.format(total / 100);
        deposit.querySelector('[data-missing-price]').hidden = !missingPrice;
        deposit.querySelector('[data-payment]').hidden = !valued;
        deposit.elements.metode_pembayaran.required = valued;
        deposit.elements.metode_pembayaran.disabled = !valued;
        add.disabled = items.children.length >= 50;
    }

    async function refreshPrices() {
        priceRequest?.abort();
        prices = {};
        renderTotal();
        if (!bank.value || !date.value) return;
        const request = new AbortController();
        priceRequest = request;
        const query = new URLSearchParams({ bank_id: bank.value, date: date.value });
        try {
            const response = await fetch(deposit.dataset.priceUrl + '?' + query, {
                signal: request.signal,
                headers: { Accept: 'application/json' },
            });
            if (response.ok) {
                const found = await response.json();
                if (request === priceRequest) {
                    prices = found;
                    renderTotal();
                }
            }
        } catch (error) {
            if (error.name !== 'AbortError') renderTotal();
        }
    }

    function reindex() {
        [...items.children].forEach((row, index) => {
            row.querySelector('[data-type-id]').name = 'items[' + index + '][waste_type_id]';
            row.querySelector('[data-weight]').name = 'items[' + index + '][weight_kg]';
        });
    }

    function addRow() {
        if (items.children.length >= 50) return;
        const row = template.cloneNode(true);
        row.querySelector('[data-category]').value = '';
        row.querySelector('[data-type-id]').value = '';
        row.querySelector('[data-type-name]').value = '';
        row.querySelector('[data-weight]').value = '';
        matchType(row);
        items.append(row);
        reindex();
        renderTotal();
        row.querySelector('select').focus();
    }

    add.addEventListener('click', addRow);
    items.addEventListener('click', (event) => {
        const row = event.target.closest('[data-item-row]');
        if (event.target.closest('[data-remove-item]') && items.children.length > 1) {
            const next = row.nextElementSibling ?? row.previousElementSibling;
            row.remove();
            reindex();
            renderTotal();
            next.querySelector('[data-type-name]').focus();
        }
        const choice = event.target.closest('[data-choose-type]');
        if (choice) {
            const type = catalog.find(type => type.id === choice.dataset.chooseType);
            row.querySelector('[data-type-name]').value = type.name;
            row.querySelector('[data-type-id]').value = type.id;
            matchType(row);
            renderTotal();
            row.querySelector('[data-weight]').focus();
        }
    });
    items.addEventListener('input', event => {
        if (event.target.matches('[data-type-name], [data-category]')) {
            matchType(event.target.closest('[data-item-row]'));
        }
        renderTotal();
    });
    bank.addEventListener('change', () => {
        for (const row of items.children) matchType(row);
        refreshPrices();
    });
    date.addEventListener('change', refreshPrices);
    window.addEventListener('focus', refreshPrices);
    for (const row of items.children) matchType(row);
    refreshPrices();

    if (dialog) {
        const form = dialog.querySelector('form');
        const feedback = dialog.querySelector('[data-type-feedback]');
        let selectedRow;
        items.addEventListener('click', event => {
            if (!event.target.closest('[data-create-type]') || !bank.reportValidity()) return;
            selectedRow = event.target.closest('[data-item-row]');
            form.reset();
            feedback.textContent = '';
            form.elements.bank_sampah_id.value = bank.value;
            form.elements.name.value = selectedRow.querySelector('[data-type-name]').value.trim();
            const category = selectedRow.querySelector('[data-category]').value;
            form.elements.kategori_id.value = [...form.elements.kategori_id.options]
                .find(option => option.dataset.code === category).value;
            form.elements.kategori_id.dispatchEvent(new Event('change'));
            dialog.showModal();
        });
        const cancel = dialog.querySelector('[data-close-type]');
        cancel.addEventListener('click', () => dialog.close());
        dialog.addEventListener('cancel', event => {
            if (cancel.disabled) event.preventDefault();
        });
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const submit = form.querySelector('button');
            submit.disabled = cancel.disabled = true;
            feedback.textContent = '';
            const category = form.elements.kategori_id.selectedOptions[0].dataset.code;
            const valued = form.elements.bernilai_jual.value;
            const row = selectedRow;
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { Accept: 'application/json' },
                });
                const payload = await response.json();
                if (!response.ok) {
                    feedback.textContent = Object.values(payload.errors || {}).flat().join(' ') || 'Jenis belum tersimpan.';
                    return;
                }
                const type = { id: String(payload.id), name: payload.name, category, valued, bank: String(payload.bank_id) };
                catalog.push(type);
                dialog.close();
                row.querySelector('[data-category]').value = category;
                row.querySelector('[data-type-name]').value = type.name;
                row.querySelector('[data-type-id]').value = type.id;
                for (const item of items.children) matchType(item);
                renderTotal();
                row.querySelector('[data-weight]').focus();
            } catch {
                feedback.textContent = 'Permintaan gagal. Coba lagi.';
            } finally {
                submit.disabled = cancel.disabled = false;
            }
        });
    }
}

const operations = document.querySelector('[data-operation-form]');
if (operations) {
    const items = operations.querySelector('[data-operation-items]');
    const template = items.firstElementChild.cloneNode(true);
    const add = operations.querySelector('[data-operation-add]');
    function reindex() {
        [...items.children].forEach((row, index) => {
            for (const input of row.querySelectorAll('[name]')) {
                input.name = input.name.replace(/items\[[^\]]+\]/, 'items[' + index + ']');
            }
            row.querySelector('[data-operation-remove]').disabled = items.children.length <= 1;
        });
        add.disabled = items.children.length >= 50;
    }
    add.addEventListener('click', () => {
        const row = template.cloneNode(true);
        for (const input of row.querySelectorAll('[name]')) input.value = '';
        items.append(row);
        reindex();
        row.querySelector('select').focus();
    });
    items.addEventListener('click', (event) => {
        if (event.target.closest('[data-operation-remove]') && items.children.length > 1) {
            event.target.closest('[data-operation-item]').remove();
            reindex();
        }
    });
    reindex();
}

for (const category of document.querySelectorAll('select[name="kategori_id"]')) {
    const value = category.form.elements.bernilai_jual;
    if (!value) continue;
    function syncValue() {
        const allowed = ['plastik', 'non_plastik'].includes(category.selectedOptions[0]?.dataset.code);
        value.closest('label').hidden = !allowed;
        if (!allowed) value.value = '0';
    }
    category.addEventListener('change', syncValue);
    syncValue();
}

const processing = document.querySelector('[data-processing]');
if (processing) {
    const fields = processing.elements;
    function syncProcess() {
        const compost = fields.process.value === 'kompos';
        fields.output.disabled = !compost;
        fields.output.closest('label').hidden = !compost;
        processing.querySelector('[data-destination-label]').textContent =
            compost ? 'Penerima atau pemanfaatan kompos' : 'Nama TPA tujuan';
        for (const option of fields.type_id.options) {
            if (option.value) option.disabled = option.hidden = option.dataset.process !== fields.process.value;
        }
        if (fields.type_id.selectedOptions[0]?.disabled) fields.type_id.value = '';
    }
    fields.process.addEventListener('change', () => {
        fields.destination.value = '';
        syncProcess();
    });
    syncProcess();
}
