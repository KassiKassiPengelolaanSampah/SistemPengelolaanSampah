function isTypo(word, reference) {
    if (word.length < 4 || reference.length < 4 || word === reference) return false;
    const collapsed = word.replace(/([a-z])\1+/g, '$1');
    if (collapsed === reference) return true;
    if (reference.length === collapsed.length + 1 && reference.length >= 5) {
        for (let i = 1; i < reference.length - 1; i++) {
            if ('aiueo'.includes(reference[i]) && reference.slice(0, i) + reference.slice(i + 1) === collapsed) return true;
        }
    }
    if (word.length !== reference.length) return false;
    for (let i = 0; i < word.length - 1; i++) {
        if (word[i] === reference[i]) continue;
        return word[i] === reference[i + 1] && word[i + 1] === reference[i]
            && word.slice(i + 2) === reference.slice(i + 2);
    }
    return false;
}

export function suggestItemName(input, common, history) {
    const words = input.trim().split(/\s+/);
    const typed = words.map(word => word.toLowerCase());
    const candidates = new Set();

    // A previously saved typo must not override a known spelling such as "Botol".
    const matches = common.filter(word => isTypo(typed[0], word));
    if (matches.length > 1) return '';
    if (matches.length === 1) {
        words[0] = matches[0];
        return words.map(word => word[0].toUpperCase() + word.slice(1)).join(' ');
    }

    for (const name of history) {
        const parts = name.trim().split(/\s+/);
        if (parts.length !== words.length) continue;
        const target = parts.map(word => word.toLowerCase());
        const index = target.findIndex((word, i) => word !== typed[i]);
        if (index === -1) return '';
        if (index === 0 && common.includes(typed[0])) continue;
        if (!isTypo(typed[index], target[index])) continue;
        if (target.some((word, i) => i !== index && word !== typed[i])) continue;

        const corrected = [...words];
        corrected[index] = parts[index];
        const label = corrected.map(word => word[0].toUpperCase() + word.slice(1)).join(' ');
        candidates.add(label);
    }
    return candidates.size === 1 ? [...candidates][0] : '';
}

export function setupItemSuggestions(items) {
    const names = JSON.parse(items.dataset.itemNames);
    const common = JSON.parse(items.dataset.commonNames);

    function update(row) {
        const category = row.querySelector('[data-item-category]').selectedOptions[0]?.dataset.code;
        const input = row.querySelector('[data-item-name]');
        const hint = row.querySelector('[data-item-suggestion]');
        const suggestion = suggestItemName(input.value, common[category] ?? [], names[category] ?? []);
        hint.hidden = !suggestion || suggestion.length > input.maxLength;
        hint.querySelector('[data-suggested-name]').textContent = suggestion;
    }

    items.addEventListener('input', event => {
        if (event.target.matches('[data-item-name], [data-item-category]')) update(event.target.closest('[data-item-row]'));
    });
    items.addEventListener('click', event => {
        const button = event.target.closest('[data-accept-name], [data-keep-name]');
        if (!button) return;
        const row = button.closest('[data-item-row]');
        const input = row.querySelector('[data-item-name]');
        if (button.hasAttribute('data-accept-name')) {
            input.value = row.querySelector('[data-suggested-name]').textContent;
        }
        row.querySelector('[data-item-suggestion]').hidden = true;
        input.focus();
    });
    for (const row of items.children) update(row);
}
