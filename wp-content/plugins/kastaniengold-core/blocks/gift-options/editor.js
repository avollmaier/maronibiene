wp.blocks.registerBlockType('kastaniengold/gift-options', {
    edit: function () { return wp.element.createElement('p', wp.blockEditor.useBlockProps(), 'Geschenkoptionen erscheinen bei einer Geschenkbox im Warenkorb.'); },
    save: function () { return null; }
});
