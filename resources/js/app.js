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

    const lookup = deposit.querySelector('[data-find-customer]');
    const result = deposit.querySelector('[data-customer-result]');
    const number = deposit.elements.customer_number;
    const phone = deposit.elements.customer_phone;

    function clearLookup() {
        customer.querySelector('[data-external-customer]')?.remove();
        result.textContent = '';
    }

    number.addEventListener('input', clearLookup);
    phone.addEventListener('input', clearLookup);
    lookup.addEventListener('click', async () => {
        clearLookup();
        customer.value = '';
        if (!number.value.trim() || !phone.value.trim() || !bank.value) {
            result.textContent = 'Pilih bank penerima dan lengkapi nomor induk serta nomor HP.';
            return;
        }
        lookup.disabled = true;
        const data = { number: number.value.trim(), phone: phone.value.trim() };
        try {
            const response = await fetch(deposit.dataset.customerUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': deposit.elements._token.value,
                },
                body: JSON.stringify(data),
            });
            if (!response.ok) {
                result.textContent = response.status === 404 ? 'Nasabah tidak ditemukan.' : 'Pencarian gagal. Coba lagi.';
                return;
            }
            const account = await response.json();
            if (data.number !== number.value.trim() || data.phone !== phone.value.trim()) return;
            number.value = account.number;
            const option = new Option(account.name + ' · ' + account.number, account.id);
            option.dataset.externalCustomer = 'true';
            customer.add(option);
            option.selected = true;
            result.textContent = 'Terpilih · ' + account.name;
        } catch {
            result.textContent = 'Pencarian gagal. Periksa koneksi Anda.';
        } finally {
            lookup.disabled = false;
        }
    });
    customer.addEventListener('change', () => {
        if (!customer.selectedOptions[0]?.dataset.externalCustomer) clearLookup();
    });

    function updateCustomers() {
        clearLookup();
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
        let valued = false;
        for (const row of items.children) {
            const category = row.querySelector('[data-category]').value;
            const select = row.querySelector('[data-type-select]');
            for (const option of select.options) {
                if (!option.value) continue;
                option.disabled = option.hidden = option.dataset.categoryCode !== category ||
                    Boolean(option.dataset.typeBank && option.dataset.typeBank !== bank.value);
            }
            if (select.selectedOptions[0]?.disabled) select.value = '';
            select.disabled = !category;
            const type = select.selectedOptions[0];
            valued ||= type?.dataset.valued === '1';
            const grams = Math.round(Number(row.querySelector('[data-weight]').value) * 1000);
            const price = type?.dataset.valued === '1' ? prices[type.value] : 0;
            const subtotal = Math.round((grams * Math.round(Number(price || 0) * 100)) / 1000);
            row.querySelector('[data-subtotal]').textContent =
                price === undefined ? 'Harga belum tersedia' : currency.format(subtotal / 100);
            const caption = row.querySelector('[data-caption]');
            const output = row.querySelector('[data-subtotal]');
            caption.textContent = 'Perkiraan nilai';
            if (category === 'organik' || category === 'residu') {
                caption.textContent = 'Tanpa nilai jual';
                output.textContent = category === 'organik' ? 'Bahan kompos' : 'Residu ke TPA';
            } else if (type?.dataset.valued === '1' && price) {
                caption.textContent = currency.format(price) + '/kg';
            } else if (type?.value && type.dataset.valued !== '1') {
                output.textContent = 'Tanpa nilai jual';
            }
            missingPrice ||= price === undefined;
            total += subtotal;
            row.querySelector('[data-remove-item]').disabled = items.children.length === 1;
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
            row.querySelector('[data-type-select]').name = 'items[' + index + '][waste_type_id]';
            row.querySelector('[data-weight]').name = 'items[' + index + '][weight_kg]';
        });
    }

    function addRow() {
        if (items.children.length >= 50) return;
        const row = template.cloneNode(true);
        row.querySelector('[data-category]').value = '';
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
        if (event.target.matches('[data-type-select], [data-category]')) {
            selectedItem = event.target.closest('[data-item-row]').querySelector('[data-type-select]');
        }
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
        deposit.querySelector('[data-create-type]').addEventListener('click', () => {
            if (!bank.reportValidity()) return;
            form.elements.bank_sampah_id.value = bank.value;
            dialog.showModal();
        });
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
                    option.dataset.typeBank = payload.bank_id;
                    option.dataset.categoryCode = form.elements.kategori_id.selectedOptions[0].dataset.code;
                    option.dataset.valued = form.elements.bernilai_jual.value;
                    select.add(option);
                }
                const select = selectedItem?.isConnected
                    ? selectedItem
                    : items.lastElementChild.querySelector('[data-type-select]');
                select.closest('[data-item-row]').querySelector('[data-category]').value =
                    form.elements.kategori_id.selectedOptions[0].dataset.code;
                select.value = String(payload.id);
                form.reset();
                form.elements.kategori_id.dispatchEvent(new Event('change'));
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
