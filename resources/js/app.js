const form = document.querySelector('[data-deposit-form]');
if (form) {
    const items = form.querySelector('[data-items]');
    const bankSelect = form.querySelector('[data-bank-select]');
    const customerSelect = form.querySelector('[data-customer-select]');
    const currency = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 2,
    });
    const template = items.querySelector('[data-item-row]').cloneNode(true);
    const updateCustomers = () => {
        for (const option of customerSelect.options) {
            if (!option.value) continue;
            option.hidden = option.dataset.bank !== bankSelect.value;
            option.disabled = option.hidden;
        }
        if (customerSelect.selectedOptions[0]?.disabled) customerSelect.value = '';
    };
    const recalculate = () => {
        let totalCents = 0;
        for (const row of items.querySelectorAll('[data-item-row]')) {
            const option = row.querySelector('[data-type-select]').selectedOptions[0];
            const grams = Math.round(Number(row.querySelector('[data-weight]').value || 0) * 1000);
            const priceCents =
                option?.dataset.category === 'anorganik' ? Math.round(Number(option.dataset.price) * 100) : 0;
            const cents = Math.round((grams * priceCents) / 1000);
            row.querySelector('[data-subtotal]').textContent = currency.format(cents / 100);
            row.querySelector('[data-remove-item]').disabled = items.children.length === 1;
            totalCents += cents;
        }
        form.querySelector('[data-total]').textContent = currency.format(totalCents / 100);
        form.querySelector('[data-add-item]').disabled = items.children.length >= 50;
    };
    const reindex = () => {
        [...items.children].forEach((row, index) => {
            row.querySelector('[data-type-select]').name = `items[${index}][waste_type_id]`;
            row.querySelector('[data-weight]').name = `items[${index}][weight_kg]`;
        });
    };
    form.querySelector('[data-add-item]').addEventListener('click', () => {
        if (items.children.length >= 50) return;
        const row = template.cloneNode(true);
        row.querySelector('[data-type-select]').value = '';
        row.querySelector('[data-weight]').value = '';
        items.append(row);
        reindex();
        recalculate();
        row.querySelector('select').focus();
    });
    items.addEventListener('click', (event) => {
        if (!event.target.matches('[data-remove-item]') || items.children.length <= 1) return;
        event.target.closest('[data-item-row]').remove();
        reindex();
        recalculate();
    });
    form.addEventListener('input', recalculate);
    form.addEventListener('change', recalculate);
    bankSelect.addEventListener('change', updateCustomers);
    updateCustomers();
    recalculate();
}
