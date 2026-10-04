(function () {
    const { createElement: h, useState, useEffect, useRef } = wp.element;
    const { __ } = wp.i18n;
    function GiftMessage({ checkoutExtensionData, extensions }) {
        const gift = wp.data.useSelect(select => select('wc/store/cart').getCartData()?.extensions?.['kastaniengold-gift'] || {}, []);
        const fields = wp.data.useSelect(select => select('wc/store/checkout').getAdditionalFields(), []);
        const card = fields?.['kastaniengold/card'] ?? gift.card ?? false;
        const mode = fields?.['kastaniengold/mode'] || gift.mode || 'self';
        const [message, setMessage] = useState(gift.message || '');
        const [saveError, setSaveError] = useState('');
        const [initialized, setInitialized] = useState(false);
        const queue = useRef(Promise.resolve());
        const { setExtensionData } = checkoutExtensionData;
        useEffect(() => {
            if (!gift.has_box || initialized) return;
            // Native conditional order fields may initially default to an empty
            // sender. Hydrate once from the authoritative cart session before
            // autosaving, then respect all subsequent edits (including clearing).
            wp.data.dispatch('wc/store/checkout').setAdditionalFields({
                ...fields,
                'kastaniengold/mode': gift.mode || 'self',
                'kastaniengold/card': Boolean(gift.card),
                'kastaniengold/sender': gift.card ? gift.sender || '' : ''
            });
            setMessage(gift.message || '');
            setInitialized(true);
        }, [gift.has_box, gift.message, gift.mode, gift.card, gift.sender, fields, initialized]);
        useEffect(() => {
            if (!initialized) return;
            if (!card || !gift.has_box) {
                setMessage('');
                if (fields?.['kastaniengold/sender']) wp.data.dispatch('wc/store/checkout').setAdditionalFields({ ...fields, 'kastaniengold/sender': '' });
            }
        }, [card, gift.has_box, fields, initialized]);
        useEffect(() => {
            setExtensionData('kastaniengold-gift', 'message', card && gift.has_box ? message : '');
        }, [message, card, gift.has_box, setExtensionData]);
        const sender = fields?.['kastaniengold/sender'] || '';
        useEffect(() => {
            if (!gift.has_box || !initialized || Array.from(message).length > 240) return;
            const value = { mode, card: Boolean(card), message: card ? message : '', sender: card ? sender : '' };
            const timer = setTimeout(() => {
                queue.current = queue.current.catch(() => {}).then(() => wc.blocksCheckout.extensionCartUpdate({ namespace: 'kastaniengold-gift', data: value })).then(() => setSaveError('')).catch(error => setSaveError(error.message || __('Speichern fehlgeschlagen. Bitte versuche es erneut.', 'kastaniengold-core')));
            }, 350);
            return () => clearTimeout(timer);
        }, [message, card, mode, sender, gift.has_box, initialized]);
        if (!gift.has_box) return null;
        const count = Array.from(message).length;
        return h('section', { className: 'kg-checkout-card' },
            h('p', { className: 'kg-gift-help' }, __('Eine Lieferadresse und höchstens eine Karte pro Bestellung. Für unterschiedliche Empfänger bestelle bitte getrennt.', 'kastaniengold-core')),
            saveError ? h('p', { role: 'alert', className: 'kg-gift-error' }, saveError) : null,
            mode === 'friend' ? h('p', { className: 'kg-gift-help' }, __('Die Lieferadresse gehört deinem Freund. Verwende für die Rechnung deine eigenen Daten und deine E-Mail-Adresse. Falls „Gleiche Adresse für die Rechnung“ gewählt ist, entferne die Auswahl und ergänze deine Rechnungsadresse.', 'kastaniengold-core')) : null,
            card ? h(wp.element.Fragment, null,
                h('label', { htmlFor: 'kg-checkout-message' }, __('Deine Nachricht (optional)', 'kastaniengold-core')),
                h('textarea', { id: 'kg-checkout-message', rows: 4, value: message, autoComplete: 'off', 'aria-describedby': 'kg-checkout-count kg-checkout-error', 'aria-invalid': count > 240, onChange: event => setMessage(event.target.value) }),
                h('p', { id: 'kg-checkout-count', className: 'kg-gift-count' }, count + ' / 240 ' + __('Zeichen', 'kastaniengold-core')),
                h('p', { id: 'kg-checkout-error', role: 'alert', className: 'kg-gift-error' }, count > 240 ? __('Deine Nachricht darf höchstens 240 Zeichen enthalten.', 'kastaniengold-core') : ''),
                h('div', { className: 'kg-card-preview' },
                    h('p', { className: 'kg-eyebrow' }, __('Deine Grußkarte', 'kastaniengold-core')),
                    h('p', { className: 'kg-card-message' }, message || __('Leere Karte zum Selbstbeschriften', 'kastaniengold-core')),
                    fields?.['kastaniengold/sender'] ? h('p', null, __('Von ', 'kastaniengold-core') + fields['kastaniengold/sender']) : null
                )
            ) : null
        );
    }
    wc.blocksCheckout.registerCheckoutBlock({ metadata: { name: 'kastaniengold/gift-message', parent: ['woocommerce/checkout-fields-block'] }, component: GiftMessage });
}());
