/* Only our own form DOM is handled here. WooCommerce updates its cart via extensionCartUpdate. */
(function () {
    const { __ } = wp.i18n;
    document.querySelectorAll('[data-kg-gift]').forEach(function (root) {
        const message = root.querySelector('textarea');
        const sender = root.querySelector('[name="kg_gift[sender]"]');
        const card = root.querySelector('[name="kg_gift[card]"]');
        const error = root.querySelector('.kg-gift-error');
        const status = root.querySelector('.kg-gift-status');
        const save = root.querySelector('.kg-gift-save');
        let timer, dirty = false, pending = Promise.resolve();
        const data = () => ({ mode: root.querySelector('[name="kg_gift[mode]"]:checked').value, card: card.checked, message: message.value, sender: sender.value });
        function draw() {
            if (!card.checked) { message.value = ''; sender.value = ''; }
            root.querySelector('.kg-gift-text').hidden = !card.checked;
            root.querySelector('.kg-gift-friend').hidden = data().mode !== 'friend';
            const count = Array.from(message.value).length;
            root.querySelector('.kg-gift-count').textContent = count + ' / 240 ' + __('Zeichen', 'kastaniengold-core');
            message.setAttribute('aria-invalid', count > 240 ? 'true' : 'false');
            error.textContent = count > 240 ? __('Deine Nachricht darf höchstens 240 Zeichen enthalten.', 'kastaniengold-core') : '';
            root.querySelector('.kg-card-message').textContent = message.value || __('Leere Karte zum Selbstbeschriften', 'kastaniengold-core');
            root.querySelector('.kg-card-sender').textContent = sender.value ? __('Von ', 'kastaniengold-core') + sender.value : '';
            return count <= 240;
        }
        function persist() {
            clearTimeout(timer);
            if (!save || !dirty || !draw()) return;
            const value = data();
            status.textContent = __('Wird gespeichert …', 'kastaniengold-core');
            pending = pending.catch(() => {}).then(() => wc.blocksCheckout.extensionCartUpdate({ namespace: 'kastaniengold-gift', data: value })).then(() => {
                if (JSON.stringify(value) === JSON.stringify(data())) { dirty = false; status.textContent = __('Geschenkangaben gespeichert.', 'kastaniengold-core'); }
            }).catch(e => { error.textContent = e.message || __('Speichern fehlgeschlagen. Bitte versuche es erneut.', 'kastaniengold-core'); });
        }
        root.addEventListener('input', () => { dirty = true; draw(); if (save) { clearTimeout(timer); timer = setTimeout(persist, 350); } });
        root.addEventListener('change', () => { dirty = true; draw(); if (save) persist(); });
        if (save) {
            save.addEventListener('click', persist);
            wp.data.subscribe(() => {
                const cart = wp.data.select('wc/store/cart')?.getCartData();
                if (cart?.extensions?.['kastaniengold-gift']) root.hidden = !cart.extensions['kastaniengold-gift'].has_box;
            });
            window.addEventListener('beforeunload', event => { if (dirty) { event.preventDefault(); event.returnValue = ''; } });
        } else {
            root.closest('form').addEventListener('submit', event => { if (!draw()) { event.preventDefault(); message.focus(); } });
        }
        draw();
    });
}());
