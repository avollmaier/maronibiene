(() => {
    'use strict';
    const root = document.getElementById('mb-choice');
    if (!root) return;
    const panel = root.querySelector('.mb-consent');
    const preference = root.querySelector('.mb-preference');
    const links = document.querySelector('.kg-footer-bottom p:nth-of-type(2)');
    if (links) links.append(' · ', preference);
    const page = root.dataset.page;
    const read = name => document.cookie.split('; ').find(part => part.startsWith(name + '='))?.split('=')[1];
    const allowed = () => read('mb_stats') === 'yes-v1';

    function cookie(name, value, seconds) {
        const secure = location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = name + '=' + value + '; Path=/; SameSite=Lax; Max-Age=' + seconds + secure;
    }

    function request(data) {
        return fetch(root.dataset.url, {
            method: 'POST', credentials: 'same-origin', mode: 'same-origin', keepalive: true,
            referrerPolicy: 'no-referrer', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        }).catch(() => undefined);
    }

    function tag(params, name, size) {
        const value = (params.get(name) || '').toLowerCase();
        return value.length <= size && /^[a-z][a-z0-9_-]*$/.test(value) && !/\d{6}/.test(value) ? value : '';
    }

    function referral() {
        if (!document.referrer) return '';
        const url = new URL(document.referrer);
        if (url.hostname === location.hostname || !['http:', 'https:'].includes(url.protocol)) return '';
        const parts = url.hostname.split('.');
        const doubleSuffix = /\.(co|com|org|net|ac)\.[a-z]{2}$/.test(url.hostname);
        return parts.slice(doubleSuffix ? -3 : -2).join('.');
    }

    function entry() {
        const params = new URLSearchParams(location.search);
        return {
            source: tag(params, 'utm_source', 40), medium: tag(params, 'utm_medium', 40),
            campaign: tag(params, 'utm_campaign', 48), creative: tag(params, 'utm_content', 48), referrer: referral(),
            device: innerWidth < 640 ? 'phone' : innerWidth < 1024 ? 'tablet' : 'desktop',
            lang: document.documentElement.lang.startsWith('en') ? 'en' : 'de'
        };
    }

    let starting;
    function send(kind) {
        if (!allowed()) return;
        let token = read('mb_visit');
        const fresh = !/^[a-f0-9]{32}$/.test(token || '');
        if (fresh) {
            if (kind === 'pulse') return;
            token = Array.from(crypto.getRandomValues(new Uint8Array(16)), byte => byte.toString(16).padStart(2, '0')).join('');
        }
        cookie('mb_visit', token, 1800);
        if (read('mb_visit') !== token) return;
        if (fresh || kind === page) {
            const view = { kind: page, product: Number(root.dataset.product) };
            if (fresh) {
                starting = request({ ...view, ...entry() }).finally(() => { starting = null; });
            } else {
                request(view);
            }
        }
        if (kind !== page) {
            // The first visible section may be reported before the first page reaches the server.
            if (starting) starting.then(() => {
                if (allowed() && read('mb_visit') === token) request({ kind });
            });
            else request({ kind });
        }
    }

    function updateChoice() {
        const chosen = read('mb_stats');
        panel.hidden = chosen === 'yes-v1' || chosen === 'no-v1';
        const label = allowed() ? preference.dataset.revoke : preference.dataset.open;
        if (preference.textContent !== label) preference.textContent = label;
        root.hidden = false;
    }

    function choose(yes) {
        const token = read('mb_visit');
        cookie('mb_stats', yes ? 'yes-v1' : 'no-v1', 180 * 86400);
        if (!yes) {
            sectionObserver?.disconnect();
            sectionObserver = null;
            lastArea = '';
            cookie('mb_visit', '', 0);
            if (token) request({ kind: 'withdraw', token });
        }
        updateChoice();
        panel.hidden = true;
        if (yes) {
            lastActivity = Date.now();
            send(page);
            watchSections();
        }
    }

    preference.addEventListener('click', () => {
        if (allowed()) {
            choose(false);
        } else {
            panel.hidden = false;
            panel.querySelector('button').focus({ preventScroll: true });
        }
    });
    panel.querySelectorAll('button').forEach(button => {
        button.addEventListener('click', () => choose(button.dataset.choice === 'yes'));
    });

    // Reserve room to scroll all footer links above the fixed consent panel.
    if ('ResizeObserver' in window) {
        new ResizeObserver(() => {
            const space = panel.hidden ? '0px' : (panel.offsetHeight + 24) + 'px';
            root.style.minHeight = space;
            document.documentElement.style.setProperty('--mb-consent-height', space);
        }).observe(panel);
    }

    let lastActivity = Date.now();
    updateChoice();
    if (allowed() && document.visibilityState === 'visible') send(page);
    let lastArea = '';
    function action(kind) {
        if (!allowed() || kind === lastArea) return;
        lastArea = kind;
        lastActivity = Date.now();
        send(kind);
    }

    // Only named sections and controls are observed. Never read field values or text.
    const areas = {
        '#contact-fields, .wp-block-woocommerce-checkout-contact-information-block': 'contact',
        '#shipping-fields, #billing-fields, .wc-block-components-address-form': 'address',
        '#shipping-option, .wp-block-woocommerce-checkout-shipping-methods-block': 'delivery',
        '#payment-method, .wp-block-woocommerce-checkout-payment-block': 'payment',
        '#kg-harvest-registration': 'registration'
    };
    document.addEventListener('focusin', event => {
        if (!allowed()) return;
        for (const [selector, name] of Object.entries(areas)) {
            if (event.target.closest(selector)) { action(name); break; }
        }
    });
    document.addEventListener('click', event => {
        if (!allowed()) return;
        const el = event.target;
        if (el.closest('a[href^="mailto:"]')) action('email');
        if (el.closest('a[href^="tel:"]')) action('call');
        if (el.closest('main details:not([open]) > summary')) action('faq');
        if (el.closest('.wc-block-components-checkout-place-order-button')) action('submit');
        if (el.closest('.kg-harvest-select')) action('date_selected');
        if (el.closest('[data-kg-filter="sets"]')) action('filter_sets');
        if (el.closest('[data-kg-filter="einzelglaeser"]')) action('filter_jars');
    }, true);
    document.addEventListener('change', event => {
        if (event.target.matches('.kg-gift-choice input[type=checkbox]:checked, .kg-checkout-card input[type=checkbox]:checked')) action('card');
        if (event.target.id === 'kg-harvest-slot') action('date_selected');
    });

    if (page === 'checkout') {
        const checkout = document.querySelector('.wp-block-woocommerce-checkout');
        if (checkout) new MutationObserver(records => {
            if (!allowed() || lastArea !== 'submit') return;
            const selector = '.wc-block-components-validation-error, .wc-block-components-notice-banner.is-error';
            if (records.some(record => Array.from(record.addedNodes).some(node =>
                node.nodeType === 1 && (node.matches(selector) || node.querySelector(selector))
            ))) action('validation');
        }).observe(checkout, { childList: true, subtree: true });
    }

    let sectionObserver;
    function watchSections() {
        if (sectionObserver || !('IntersectionObserver' in window) || !allowed()) return;
        const sections = { produkte: 'catalog', geschenke: 'sets', erntetermine: 'dates' };
        sectionObserver = new IntersectionObserver(records => {
            for (const item of records) {
                if (item.isIntersecting && allowed() && !document.hidden) {
                    action(sections[item.target.id]);
                    sectionObserver?.unobserve(item.target);
                }
            }
        }, { rootMargin: '0px 0px -15% 0px' });
        for (const id of Object.keys(sections)) {
            const section = document.getElementById(id);
            if (section) sectionObserver.observe(section);
        }
    }
    watchSections();

    // An unattended tab cannot keep extending the visit.
    for (const event of ['pointerdown', 'scroll']) {
        document.addEventListener(event, () => {
            if (!allowed()) return;
            if (Date.now() - lastActivity > 1800000) send(page);
            lastActivity = Date.now();
        }, { passive: true });
    }
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) return;
        updateChoice();
        lastActivity = Date.now();
        if (allowed()) send(page);
        watchSections();
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted) updateChoice();
    });
    setInterval(() => {
        if (!document.hidden && Date.now() - lastActivity < 90000 && allowed()) send('pulse');
    }, 45000);
})();
