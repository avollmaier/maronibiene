// Native navigation owns dialog, keyboard and focus behavior. Close after selection.
// Subscribe to WooCommerce's cart, not a separate cart or parallel polling endpoint.
(function () {
    const store = window.wc?.wcBlocksData?.cartStore;
    const data = window.wp?.data;
    const badge = document.querySelector('.kg-cart-count');
    const status = document.querySelector('.kg-cart-count-status');
    if (!store || !data || !badge || !status) return;
    let previous;
    const update = function () {
        const cart = data.select(store).getCartData();
        if (!data.select(store).hasFinishedResolution('getCartData', [])) return;
        const count = Math.max(0, Number(cart.itemsCount) || 0);
        if (count === previous) return;
        previous = count;
        badge.textContent = String(count);
        badge.hidden = count === 0;
        status.textContent = count ? window.wp.i18n.sprintf(window.wp.i18n._n('%d Artikel', '%d Artikel', count, 'kastaniengold'), count) : window.wp.i18n.__('leer', 'kastaniengold');
    };
    data.subscribe(update, store);
    update();
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) data.dispatch(store).invalidateResolution('getCartData', []);
    });
}());

// A quiet scroll-away header: keep native navigation and keyboard access intact.
(function () {
    const header = document.querySelector('header.wp-block-template-part');
    if (!header) return;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    let lastY = window.scrollY, distance = 0, pending = false;
    const show = () => { header.classList.remove('kg-header-away'); distance = 0; };
    function update() {
        pending = false;
        const y = Math.max(0, window.scrollY), delta = y - lastY;
        lastY = y;
        if (reduced.matches || y <= header.offsetHeight + 32 || header.contains(document.activeElement) || header.querySelector('.is-menu-open')) { show(); return; }
        distance = Math.sign(delta) === Math.sign(distance) ? distance + delta : delta;
        if (distance < -12) show();
        else if (distance > 32) { header.classList.add('kg-header-away'); distance = 0; }
    }
    window.addEventListener('scroll', () => {
        if (!pending) { pending = true; requestAnimationFrame(update); }
    }, { passive: true });
    header.addEventListener('focusin', show);
    reduced.addEventListener('change', show);
    window.addEventListener('pageshow', show);
}());

document.addEventListener('click', function (event) {
    const link = event.target.closest('.kg-navigation a');
    if (!link) return;
    const menu = link.closest('.wp-block-navigation__responsive-container.is-menu-open');
    if (menu) {
        const close = menu.querySelector('.wp-block-navigation__responsive-container-close');
        if (close) close.click();
    }
});

// Our own date cards select the native registration field, including keyboard focus.
document.addEventListener('click', function (event) {
    const link = event.target.closest('.kg-harvest-select');
    if (!link) return;
    const field = document.querySelector('#kg-harvest-registration select[name="slot_id"]');
    if (!field) return;
    field.value = link.dataset.kgSlot;
    field.dispatchEvent(new Event('change', { bubbles: true }));
    field.focus({ preventScroll: true });
});
