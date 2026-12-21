/**
 * Set the approved wraparound artwork on the unprinted jar proofs.
 * Coordinates are measured in pixels on the full-resolution photo templates.
 * Run from the project root with node project-files/packaging/produktansichten.cjs
 */
const { chromium } = require('@playwright/test');
const { readFileSync, mkdirSync, writeFileSync } = require('node:fs');
const { resolve, basename } = require('node:path');
const { frontLabel, photography, colors } = require('../Design-Tokens.json');

const { printSeal, sealArtwork } = require('./siegel.cjs');
const project = resolve(__dirname, '..');
const destination = process.argv.includes('--preview') ? resolve(project, '../.local/produktansichten') : resolve(project, 'assets');
const blossom = 'bluetenhonig';
const chestnut = 'kastanienhonig';
const single = { lid: [177,186,302,348,386], x: 294, end: 962, top: 477, bottom: 831, upperCurve: 3, lowerCurve: -21 };
const templates = [
    [photography.hero, [
        { variety: blossom, sample: 0, lid: [128,158,236,254,284], x: 576, end: 1090, top: 363, bottom: 595, upperCurve: -10, lowerCurve: -23 }
    ]],
    [photography.product.images.bluetenhonig, [{ variety: blossom, sample: 1, ...single }]],
    [photography.product.images.kastanienhonig, [{ variety: chestnut, sample: 2, ...single }]],
    [photography.product.images.honigduo, [
        { variety: chestnut, sample: 3, lid: [274,312,397,416,447], x: 656, end: 1121, top: 525, bottom: 784, upperCurve: -13, lowerCurve: -22, visibleFrom: 675 },
        { variety: blossom, sample: 4, lid: [296,342,443,457,496], x: 149, end: 675, top: 574, bottom: 863, upperCurve: -15, lowerCurve: -29 }
    ]],
    [photography.product.images.geschenkbox, [
        { variety: blossom, sample: 5, lid: [406,406,485,514,542], x: 209, end: 612, top: 592, bottom: 807, upperCurve: 8, lowerCurve: -6 },
        { variety: chestnut, sample: 6, lid: [405,405,484,515,542], x: 625, end: 1027, top: 591, bottom: 807, upperCurve: 9, lowerCurve: -5 }
    ]]
];

// The photograph already supplies the paper colour, highlights and shadows.
// The SVG supplies its own grain, fibres, outlines, flags and every glyph.
function printingPlate(file) {
    const svg = readFileSync(resolve(project, file), 'utf8');
    const paper = `<rect width="${frontLabel.width}" height="${frontLabel.height}" fill="${colors[frontLabel.paper]}"/>`;
    if (!svg.includes(paper)) throw new Error('Check the paper layer in ' + file);
    const clear = svg.replace(paper, '').replace('width="266mm" height="42mm"', 'width="3325" height="525"');
    return 'data:image/svg+xml;base64,' + Buffer.from(clear).toString('base64');
}

// Take the exact paths and ink treatment from the wrap. Unprinted wings
// and the gaps in the print reveal the fibres of the actual greeting card.
function cardStamp() {
    const svg = readFileSync(resolve(project, frontLabel.masters[blossom]), 'utf8');
    const start = svg.indexOf('<g transform="translate(600 27)');
    const end = svg.indexOf('<g transform="translate(600 280)', start);
    if (start < 0 || end < 0) throw Error('Bienenzeichen im Rundumetikett fehlt.');
    const filter = svg.match(/<filter id="druck"[\s\S]*?<\/filter>/)[0];
    const stamp = '<svg xmlns="http://www.w3.org/2000/svg" width="600" height="510" viewBox="500 23 200 170">' +
        '<defs>' + filter + '</defs><g filter="url(#druck)">' + svg.slice(start, end) + '</g></svg>';
    return 'data:image/svg+xml;base64,' + Buffer.from(stamp).toString('base64');
}

async function exportProofs() {
    const samples = templates.flatMap(([, jars]) => jars.map(jar => jar.sample));
    if (new Set(samples).size !== samples.length) throw Error('Choose a different paper sample for each jar');
    const browser = await chromium.launch();
    try {
        const page = await browser.newPage();
        const plates = Object.fromEntries(Object.entries(frontLabel.masters).map(([name, file]) => [name, printingPlate(file)]));
        plates.stamp = cardStamp();
        for (const [name, file] of Object.entries(frontLabel.masters)) {
            plates['seal-' + name] = sealArtwork(resolve(project, file.replace('Rundum-', 'Siegel-')));
        }
        plates.paper = 'data:image/png;base64,' + readFileSync(resolve(project, photography.jarLid.texture)).toString('base64');
        await page.addScriptTag({ content: printSeal.toString() });
        await page.evaluate(async sources => {
            window.plates = {};
            for (const [variety, src] of Object.entries(sources)) {
                const img = new Image();
                img.src = src;
                await img.decode();
                if (variety === 'paper') {
                    if (img.naturalWidth !== img.naturalHeight || img.naturalWidth < 1000) throw Error('Expected square paper texture');
                    window.plates.paper = img;
                    continue;
                }
                const plate = document.createElement('canvas');
                plate.width = 2 * img.naturalWidth;
                plate.height = 2 * img.naturalHeight;
                plate.getContext('2d').drawImage(img, 0, 0, plate.width, plate.height);
                window.plates[variety] = plate;
            }
        }, plates);
        mkdirSync(destination, { recursive: true });
        for (const [file, jars] of templates) {
            const name = basename(file);
            const src = readFileSync(resolve(__dirname, 'Fotomuster', name)).toString('base64');
            const output = await page.evaluate(async ({ src, jars, hero, gift, overlap, circumference, spec }) => {
                const photo = new Image();
                photo.src = 'data:image/png;base64,' + src;
                await photo.decode();
                if (photo.naturalWidth !== (hero ? 1536 : 1254) || photo.naturalHeight !== (hero ? 1024 : 1254)) {
                    throw new Error('Photo dimensions changed. Verify the paper positions.');
                }
                const canvas = document.createElement('canvas');
                canvas.width = photo.naturalWidth;
                canvas.height = photo.naturalHeight;
                const print = canvas.getContext('2d', { alpha: false });
                print.drawImage(photo, 0, 0);
                print.imageSmoothingQuality = 'high';
                // Project the curved surface onto the photograph. Sample multiple
                // columns per pixel so the honeycomb hairlines stay continuous.
                const scale = 4;
                for (const jar of jars) {
                    const plate = window.plates[jar.variety];
                    printSeal(print, window.plates['seal-' + jar.variety], jar, circumference, window.plates.paper, spec);
                    const width = jar.end - jar.x;
                    const height = jar.bottom - jar.top + 2 * 36;
                    const ink = document.createElement('canvas');
                    ink.width = width * scale;
                    ink.height = height * scale;
                    const ctx = ink.getContext('2d');
                    // The logo is positioned one quarter turn from the overlap.
                    const u = x => (.25 + Math.asin(2 * x / ink.width - 1) / (2 * Math.PI)) *
                        circumference / (circumference + overlap);
                    const start = ((jar.visibleFrom || jar.x) - jar.x) * scale;
                    for (let i = start; i < ink.width; i++) {
                        const t = 2 * (i + .5) / ink.width - 1;
                        const relief = 1 - Math.sqrt(1 - t * t);
                        const y = 36 + jar.upperCurve * relief;
                        const h = jar.bottom - jar.top + (jar.lowerCurve - jar.upperCurve) * relief;
                        ctx.drawImage(plate, u(i) * plate.width, 0, (u(i + 1) - u(i)) * plate.width, plate.height,
                            i, y * scale, 1, h * scale);
                    }
                    print.drawImage(ink, jar.x, jar.top - 36, width, height);
                }
                if (gift) {
                    // Align the centre and axes of the stamp with the slanted card.
                    print.save();
                    print.translate(598, 951);
                    print.rotate(-Math.atan2(59,365));
                    print.globalCompositeOperation = 'multiply';
                    print.globalAlpha = .975;
                    print.drawImage(window.plates.stamp, -68, -57, 136, 114);
                    print.restore();
                }
                return canvas.toDataURL('image/png').split(',')[1];
            }, { src, jars, hero: file === photography.hero, gift: file === photography.product.images.geschenkbox,
                spec: { ...photography.jarLid, stock: colors[photography.jarLid.sealColor] }, overlap: frontLabel.overlap, circumference: frontLabel.circumference });
            writeFileSync(resolve(destination, name), Buffer.from(output, 'base64'));
            console.log(name, jars.map(jar => jar.variety).join(' + '));
        }
    } finally { await browser.close(); }
}

exportProofs().catch(error => { console.error(error); process.exitCode = 1; });
