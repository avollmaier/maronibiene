(function (wp) {
    wp.blocks.registerBlockType('kastaniengold/product-grid', {
        edit: function () {
            return wp.element.createElement('div', wp.blockEditor.useBlockProps(),
                wp.element.createElement(wp.serverSideRender, { block: 'kastaniengold/product-grid' }));
        },
        save: function () { return null; }
    });
})(window.wp);
