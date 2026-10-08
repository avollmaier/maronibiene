// WooCommerce 11.1's contact autocomplete and country union need a DOM adapter.
// Preserve React's option nodes, all billing countries, and native address data.
(function () {
    const root = document.querySelector('.wp-block-woocommerce-checkout');
    const countries = window.kastaniengoldCheckout?.shippingCountries;
    if (!root || !Array.isArray(countries)) return;
    const allowed = new Set(countries);
    const namedControls = new WeakSet();
    const namedLabels = new WeakSet();
    function update() {
        const email = root.querySelector('#email');
        if (email && email.getAttribute('autocomplete') !== 'email') email.setAttribute('autocomplete', 'email');
        const shipping = root.querySelector('#shipping-country');
        if (shipping) {
            for (const option of shipping.options) {
                if (!option.value) continue;
                const excluded = !allowed.has(option.value);
                if (option.hidden !== excluded) option.hidden = excluded;
                if (option.disabled !== excluded) option.disabled = excluded;
            }
        }
        // Payment controls can become interactive before their native HTML
        // label is populated. Use the provider's registered name in that gap.
        const paypal = root.querySelector('#radio-control-wc-payment-method-options-ppcp-gateway');
        if (paypal && !namedControls.has(paypal)) {
            const name = window.wc?.wcBlocksRegistry?.getPaymentMethods?.()['ppcp-gateway']?.ariaLabel || 'PayPal';
            if (paypal.getAttribute('aria-label') !== name) paypal.setAttribute('aria-label', name);
            namedControls.add(paypal);
            const label = root.querySelector('#radio-control-wc-payment-method-options-ppcp-gateway__label > span');
            if (label && !label.textContent.trim() && !namedLabels.has(label)) {
                label.textContent = name;
                namedLabels.add(label);
            }
        }
        for (const wallet of root.querySelectorAll('button.gpay-button')) {
            if (!wallet.getAttribute('aria-label') && !namedControls.has(wallet)) {
                wallet.setAttribute('aria-label', 'Google Pay');
                namedControls.add(wallet);
            }
        }
        // Discard our own attribute mutations; react to subsequent native renders.
        observer.takeRecords();
    }
    const observer = new MutationObserver(update);
    observer.observe(root, { childList: true, subtree: true, attributes: true, attributeFilter: ['autocomplete', 'hidden', 'disabled', 'aria-label'] });
    update();

    // A configured wallet can become the initial active method before regular
    // PayPal is ready. Native checkout hides its radio control in express mode.
    // Select an eligible regular method once, while the checkout is still idle.
    const data = window.wp?.data;
    if (!data) return;
    let pending = false;
    let finished = false;
    function chooseInitialMethod() {
        pending = false;
        if (finished) return;
        const payment = data.select('wc/store/payment');
        if (!payment.paymentMethodsInitialized() || !payment.expressPaymentMethodsInitialized()) return;
        if (payment.isExpressPaymentStarted() || !payment.isPaymentIdle() || payment.getActiveSavedToken()) {
            finished = true;
            unsubscribe();
            return;
        }
        const methods = Object.keys(payment.getAvailablePaymentMethods());
        if (!methods.length) return;
        finished = true;
        unsubscribe();
        if (payment.isExpressPaymentMethodActive() || !payment.getActivePaymentMethod()) {
            data.dispatch('wc/store/payment').__internalSetActivePaymentMethod(methods[0]);
        }
    }
    function schedule() {
        if (!finished && !pending) {
            pending = true;
            requestAnimationFrame(chooseInitialMethod);
        }
    }
    const unsubscribe = data.subscribe(schedule, 'wc/store/payment');
    schedule();
}());
