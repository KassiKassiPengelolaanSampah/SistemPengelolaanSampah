import './landing.js';
import './workspace.js';
import { setupCustomerPicker } from './deposit-customer.js';
import { setupItemSuggestions } from './deposit-item-names.js';

document.querySelector('[data-print-receipt]')?.addEventListener('click', () => window.print());

const currency = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 2,
});
const deposit = document.querySelector('[data-deposit-form]');

if (deposit) {
    const items = deposit.querySelector('[data-items]');
    const add = deposit.querySelector('[data-add-item]');
    const template = items.firstElementChild.cloneNode(true);
    const payment = deposit.elements.metode_pembayaran;
    setupCustomerPicker(deposit);
    setupItemSuggestions(items);

    function renderTotal() {
        let cents = 0;
        for (const row of items.children) {
            const grams = Math.round(Number(row.querySelector('[data-weight]').value) * 1000);
            const price = Math.round(Number(row.querySelector('[data-price]').value) * 100);
            if (grams > 0 && price > 0) cents += Math.round(grams * price / 1000);
        }
        deposit.querySelector('[data-total]').textContent = currency.format(cents / 100);
        deposit.querySelector('[data-payment]').hidden = cents === 0;
        payment.required = cents > 0;
        payment.disabled = cents === 0;
    }

    function updateRows() {
        add.disabled = items.children.length >= 50;
        [...items.children].forEach((row, index) => {
            for (const field of row.querySelectorAll('[name]')) {
                field.name = field.name.replace(/^items\[[^\]]+\]/, 'items[' + index + ']');
            }
            const remove = row.querySelector('[data-remove-item]');
            remove.disabled = items.children.length === 1;
            remove.title = remove.disabled ? 'Setoran harus memiliki minimal satu item' : 'Hapus item ini';
        });
        renderTotal();
    }

    add.addEventListener('click', () => {
        const row = template.cloneNode(true);
        for (const field of row.querySelectorAll('[name]')) field.value = '';
        items.append(row);
        updateRows();
        row.querySelector('select').focus();
    });
    items.addEventListener('click', event => {
        if (!event.target.closest('[data-remove-item]') || items.children.length === 1) return;
        const row = event.target.closest('[data-item-row]');
        const next = row.nextElementSibling ?? row.previousElementSibling;
        row.remove();
        updateRows();
        next.querySelector('select').focus();
    });
    items.addEventListener('input', renderTotal);
    updateRows();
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

const bookSearch = document.querySelector('[data-book-search]');
if (bookSearch) {
    const results = document.querySelector('#book-results');
    const download = document.querySelector('[data-book-export]');
    let timer;
    let pending;

    bookSearch.addEventListener('input', () => {
        clearTimeout(timer);
        pending?.abort();
        results.setAttribute('aria-busy', 'true');
        download.removeAttribute('href');
        timer = setTimeout(async () => {
            const url = new URL(location.href);
            url.search = new URLSearchParams(new FormData(bookSearch.form));
            const controller = new AbortController();
            pending = controller;
            try {
                const response = await fetch(url, { signal: controller.signal });
                if (!response.ok || response.redirected) throw new Error();
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                if (controller.signal.aborted) return;
                results.replaceChildren(...page.querySelector('#book-results').childNodes);
                download.href = page.querySelector('[data-book-export]').href;
                history.replaceState(null, '', url);
            } catch {
                if (!controller.signal.aborted) {
                    results.textContent = 'Pencarian gagal. Klik Tampilkan untuk mencoba lagi.';
                }
            } finally {
                if (!controller.signal.aborted) results.removeAttribute('aria-busy');
            }
        }, 300);
    });
}
