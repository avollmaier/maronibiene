(function (wp) {
    wp.blocks.registerBlockType('maronibiene/product-grid', {
        edit: function () {
            return wp.element.createElement('div', wp.blockEditor.useBlockProps(),
                wp.element.createElement(wp.serverSideRender, { block: 'maronibiene/product-grid' }));
        },
        save: function () { return null; }
    });
})(window.wp);
