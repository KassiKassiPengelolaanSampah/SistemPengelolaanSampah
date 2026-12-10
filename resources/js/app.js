import './landing.js';
import './workspace.js';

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
    const customer = deposit.querySelector('[data-customer-select]');
    const date = deposit.elements.deposited_at;
    const template = items.firstElementChild.cloneNode(true);
    const add = deposit.querySelector('[data-add-item]');
    let prices = {};
    let priceRequest;
    let selectedItem;

    function updateCustomers() {
        for (const option of customer.options) {
            if (option.value) {
                option.disabled = option.dataset.bank !== bank.value;
                option.hidden = option.disabled;
            }
        }
        if (customer.selectedOptions[0]?.disabled) customer.value = '';
    }

    function renderTotal() {
        let total = 0;
        let missingPrice = false;
        for (const row of items.children) {
            const type = row.querySelector('[data-type-select]').selectedOptions[0];
            const grams = Math.round(Number(row.querySelector('[data-weight]').value) * 1000);
            const price = type?.dataset.valued === '1' ? prices[type.value] : 0;
            const subtotal = Math.round((grams * Math.round(Number(price || 0) * 100)) / 1000);
            row.querySelector('[data-subtotal]').textContent =
                price === undefined ? 'Harga belum tersedia' : currency.format(subtotal / 100);
            missingPrice ||= price === undefined;
            total += subtotal;
            row.querySelector('[data-remove-item]').disabled = items.children.length === 1;
        }
        deposit.querySelector('[data-total]').textContent = missingPrice
            ? 'Periksa harga item'
            : currency.format(total / 100);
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
            row.querySelector('[data-type-select]').name = 'items[' + index + '][waste_type_id]';
            row.querySelector('[data-weight]').name = 'items[' + index + '][weight_kg]';
        });
    }

    function addRow() {
        if (items.children.length >= 50) return;
        const row = template.cloneNode(true);
        row.querySelector('[data-type-select]').value = '';
        row.querySelector('[data-weight]').value = '';
        items.append(row);
        reindex();
        renderTotal();
        row.querySelector('select').focus();
    }

    add.addEventListener('click', addRow);
    items.addEventListener('click', (event) => {
        if (event.target.matches('[data-remove-item]') && items.children.length > 1) {
            event.target.closest('[data-item-row]').remove();
            reindex();
            renderTotal();
        }
    });
    items.addEventListener('focusin', (event) => {
        if (event.target.matches('[data-type-select]')) selectedItem = event.target;
    });
    items.addEventListener('input', renderTotal);
    items.addEventListener('change', renderTotal);
    bank.addEventListener('change', () => {
        updateCustomers();
        refreshPrices();
    });
    date.addEventListener('change', refreshPrices);
    window.addEventListener('focus', refreshPrices);
    updateCustomers();
    refreshPrices();

    const dialog = document.querySelector('[data-type-dialog]');
    if (dialog) {
        const form = dialog.querySelector('form');
        const feedback = dialog.querySelector('[data-type-feedback]');
        deposit.querySelector('[data-create-type]').addEventListener('click', () => dialog.showModal());
        dialog.querySelector('[data-close-type]').addEventListener('click', () => dialog.close());
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const submit = form.querySelector('button');
            submit.disabled = true;
            feedback.textContent = '';
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { Accept: 'application/json' },
                });
                const payload = await response.json();
                if (!response.ok) {
                    feedback.textContent =
                        Object.values(payload.errors || {})
                            .flat()
                            .join(' ') || 'Jenis belum tersimpan.';
                    return;
                }
                for (const select of [
                    ...items.querySelectorAll('[data-type-select]'),
                    template.querySelector('[data-type-select]'),
                ]) {
                    const option = new Option(payload.category + ' · ' + payload.name, payload.id);
                    option.dataset.valued = form.elements.bernilai_jual.value;
                    select.add(option);
                }
                const select = selectedItem?.isConnected
                    ? selectedItem
                    : items.lastElementChild.querySelector('[data-type-select]');
                select.value = String(payload.id);
                form.reset();
                dialog.close();
                select.focus();
                renderTotal();
            } catch {
                feedback.textContent = 'Permintaan gagal. Coba lagi.';
            } finally {
                submit.disabled = false;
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
        if (event.target.matches('[data-operation-remove]') && items.children.length > 1) {
            event.target.closest('[data-operation-item]').remove();
            reindex();
        }
    });
    reindex();
}
