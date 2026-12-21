wp.blocks.registerBlockType('maronibiene/gift-message', {
    edit: function () { return wp.element.createElement('p', wp.blockEditor.useBlockProps(), 'Optionale mehrzeilige Grußkarte: eine Karte pro Bestellung, höchstens 240 Zeichen.'); },
    save: function () { return null; }
});
