(function () {
    const { createElement: h, useState, useEffect, useRef } = wp.element;
    const { __ } = wp.i18n;
    function GiftMessage({ checkoutExtensionData, extensions }) {
        const gift = wp.data.useSelect(select => select('wc/store/cart').getCartData()?.extensions?.['maronibiene-gift'] || {}, []);
        const fields = wp.data.useSelect(select => select('wc/store/checkout').getAdditionalFields(), []);
        const card = fields?.['maronibiene/card'] ?? gift.card ?? false;
        const mode = fields?.['maronibiene/mode'] || gift.mode || 'self';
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
                'maronibiene/mode': gift.mode || 'self',
                'maronibiene/card': Boolean(gift.card),
                'maronibiene/sender': gift.card ? gift.sender || '' : ''
            });
            setMessage(gift.message || '');
            setInitialized(true);
        }, [gift.has_box, gift.message, gift.mode, gift.card, gift.sender, fields, initialized]);
        useEffect(() => {
            if (!initialized) return;
            if (!card || !gift.has_box) {
                setMessage('');
                if (fields?.['maronibiene/sender']) wp.data.dispatch('wc/store/checkout').setAdditionalFields({ ...fields, 'maronibiene/sender': '' });
            }
        }, [card, gift.has_box, fields, initialized]);
        useEffect(() => {
            setExtensionData('maronibiene-gift', 'message', card && gift.has_box ? message : '');
        }, [message, card, gift.has_box, setExtensionData]);
        const sender = fields?.['maronibiene/sender'] || '';
        useEffect(() => {
            if (!gift.has_box || !initialized || Array.from(message).length > 240) return;
            const value = { mode, card: Boolean(card), message: card ? message : '', sender: card ? sender : '' };
            const timer = setTimeout(() => {
                queue.current = queue.current.catch(() => {}).then(() => wc.blocksCheckout.extensionCartUpdate({ namespace: 'maronibiene-gift', data: value })).then(() => setSaveError('')).catch(error => setSaveError(error.message || __('Speichern fehlgeschlagen. Bitte versuche es erneut.', 'maronibiene-core')));
            }, 350);
            return () => clearTimeout(timer);
        }, [message, card, mode, sender, gift.has_box, initialized]);
        if (!gift.has_box) return null;
        const count = Array.from(message).length;
        return h('section', { className: 'kg-checkout-card' },
            h('p', { className: 'kg-gift-help' }, __('Eine Lieferadresse und höchstens eine Karte pro Bestellung. Für unterschiedliche Empfänger bestelle bitte getrennt.', 'maronibiene-core')),
            saveError ? h('p', { role: 'alert', className: 'kg-gift-error' }, saveError) : null,
            mode === 'friend' ? h('p', { className: 'kg-gift-help' }, __('Die Lieferadresse gehört deinem Freund. Verwende für die Rechnung deine eigenen Daten und deine E-Mail-Adresse. Falls „Gleiche Adresse für die Rechnung“ gewählt ist, entferne die Auswahl und ergänze deine Rechnungsadresse.', 'maronibiene-core')) : null,
            card ? h(wp.element.Fragment, null,
                h('label', { htmlFor: 'kg-checkout-message' }, __('Deine Nachricht (optional)', 'maronibiene-core')),
                h('textarea', { id: 'kg-checkout-message', rows: 4, value: message, autoComplete: 'off', 'aria-describedby': 'kg-checkout-count kg-checkout-error', 'aria-invalid': count > 240, onChange: event => setMessage(event.target.value) }),
                h('p', { id: 'kg-checkout-count', className: 'kg-gift-count' }, count + ' / 240 ' + __('Zeichen', 'maronibiene-core')),
                h('p', { id: 'kg-checkout-error', role: 'alert', className: 'kg-gift-error' }, count > 240 ? __('Deine Nachricht darf höchstens 240 Zeichen enthalten.', 'maronibiene-core') : ''),
                h('div', { className: 'kg-card-preview' },
                    h('p', { className: 'kg-eyebrow' }, __('Deine Grußkarte', 'maronibiene-core')),
                    h('p', { className: 'kg-card-message' }, message || __('Leere Karte zum Selbstbeschriften', 'maronibiene-core')),
                    fields?.['maronibiene/sender'] ? h('p', null, __('Von ', 'maronibiene-core') + fields['maronibiene/sender']) : null
                )
            ) : null
        );
    }
    wc.blocksCheckout.registerCheckoutBlock({ metadata: { name: 'maronibiene/gift-message', parent: ['woocommerce/checkout-fields-block'] }, component: GiftMessage });
}());
