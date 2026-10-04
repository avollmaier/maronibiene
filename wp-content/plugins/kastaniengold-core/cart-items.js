/* Documented filter: no manipulation of WooCommerce's internal block DOM. */
(function () {
    if (!window.wc?.blocksCheckout) return;
    window.wc.blocksCheckout.registerCheckoutFilters('kastaniengold', {
        totalLabel: function () {
            return window.wp.i18n.__('Total', 'woocommerce');
        },
        cartItemClass: function (value, extensions, args) {
            return args?.cartItem?.extensions?.kastaniengold?.component ? value + ' kg-stock-component' : value;
        },
        showRemoveItemLink: function (value, extensions, args) {
            return args?.cartItem?.extensions?.kastaniengold?.component ? false : value;
        }
    });
}());
