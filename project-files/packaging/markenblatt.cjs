/** Render the local SVG masters and shop images together on one brand sheet. */
const { chromium } = require('@playwright/test');
const { sealArtwork } = require('./siegel.cjs');
const { mkdirSync, writeFileSync } = require('node:fs');
const { join, resolve } = require('node:path');
const { pathToFileURL } = require('node:url');
const { colors, frontLabel, logo, photography, typography } = require('../Design-Tokens.json');

const projectFiles = resolve(__dirname, '..');
const previewDir = resolve(projectFiles, '../.local');
const assets = logo.header.slice(0, logo.header.lastIndexOf('/'));
const { product } = photography;
const palette = {
    ink: 'Druckbraun',
    chestnut: 'Kastanienbraun',
    action: 'Honiggold',
    wheat: 'Weizengelb',
    section: 'Naturpapier',
    page: 'Papierweiß',
    photo: 'Steingrau',
};
const swatches = Object.entries(palette).map(([key, title]) => `
    <div>
        <div class="paint ${key}" style="background-color:${colors[key]}"></div>
        <div class="values"><b>${title}</b><span>${colors[key]}</span></div>
    </div>`).join('');
const varieties = ['bluetenhonig', 'kastanienhonig'];
const labels = varieties.map(key => {
    const band = frontLabel.masters[key];
    return `<img src="${band}"><img class="seal" src="${sealArtwork(join(projectFiles, band.replace('Rundum-', 'Siegel-')))}">`;
}).join('');
const photos = [...varieties, 'honigduo', 'geschenkbox'].map(key => `<img src="${product.images[key]}">`).join('');

const html = `<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="UTF-8">
<base href="${pathToFileURL(projectFiles + '/').href}">
<title>Die Maronibiene · Markenblatt</title>
<style>
    @font-face { font-family: Block; src: url(${assets}/fonts/MaronibieneBlock-B-Facetten.woff2); }
    @font-face { font-family: Source; src: url(${assets}/fonts/SourceSans3-Variable.woff2); font-weight: 200 900; }
    * { box-sizing: border-box; }
    body { margin: 0; color: ${colors.ink}; font: 22px/1.45 Source; background: ${colors.page}; }
    header, footer, .paint:not(.photo) {
        background-image: url(${assets}/papier.webp);
        background-blend-mode: multiply;
    }
    header, footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 18px 78px;
        font: 22px/1.3 Block;
        letter-spacing: .08em;
        background-color: ${colors.section};
    }
    img { display: block; width: 100%; }
    header img { width: 242px; }
    main { padding: 50px 78px 60px; }
    section { display: grid; align-items: center; grid-template-columns: 565px 1fr; gap: 84px; }
    .label {
        display: flex;
        align-items: center;
        gap: 13px;
        font: 23px Block;
        letter-spacing: .065em;
        color: ${colors.chestnut};
    }
    .label::before {
        content: "";
        width: 40px;
        height: 12px;
        background: url(${assets}/linie.svg) center/contain no-repeat;
    }
    h1 { font: 76px/1.15 Block; margin: 12px 0 30px -3px; font-feature-settings: "${typography.display.feature}"; }
    h1 span { color: ${colors.chestnut}; }
    p { margin: 13px 0 0; font-size: 23px; max-width: 595px; }
    .palette { display: grid; gap: 22px; grid-template-columns: repeat(${Object.keys(palette).length}, 1fr); margin-top: 48px; }
    .paint { height: 80px; border: 1px solid ${colors.ink}22; }
    .values { display: grid; margin-top: 8px; line-height: 1.3; }
    .values b { font-size: 20px; font-weight: 620; }
    .values span { font-size: 17px; letter-spacing: .02em; color: ${colors.muted}; }
    h2 { margin: 42px 0 22px; }
    h2::after { content: ""; height: 1px; background: ${colors.border}; flex: 1; margin-left: 12px; }
    .print {
        display: grid;
        grid-template-columns: ${frontLabel.width}fr ${frontLabel.height}fr;
        gap: 22px 40px;
    }
    .seal {
        aspect-ratio: 1;
        object-fit: cover;
        object-position: 50% 0;
        clip-path: circle(50%);
    }
    .photos { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; }
    .photos img {
        aspect-ratio: ${product.aspectRatio};
        object-fit: contain;
        background: ${colors[product.background]};
    }
    footer { position: relative; font-size: 20px; padding-block: 21px; }
    footer::before {
        content: "";
        position: absolute;
        inset: -12px 0 auto;
        height: 14px;
        mask: url(${assets}/papierkante.svg) center/800px 15px repeat-x;
        background: ${colors.section};
    }
</style>
</head>
<body>
<header>
    <img src="${logo.header}">
    <span>Markenblatt &nbsp; · &nbsp; Familie Vollmaier</span>
</header>
<main>
    <section>
        <img src="${logo.source}">
        <div>
            <div class="label">${typography.display.family}</div>
            <h1>Honig <span>&amp;</span> Kastanien</h1>
            <div class="label">${typography.body.family}</div>
            <p>In Altenbach wachsen die Edelkastanien gleich neben unserem Bienenstand. Im Sommer besuchen die Bienen die Blüten. Im Herbst kannst du hier selbst Maroni sammeln.</p>
        </div>
    </section>
    <div class="palette">${swatches}</div>
    <h2 class="label">Rundumetiketten auf Naturpapier &nbsp; · &nbsp; Siegel im Bild in Weizengelb</h2>
    <div class="print">${labels}</div>
    <h2 class="label">500-g-Gläser mit satiniertem Golddeckel &nbsp; · &nbsp; Honigduo &amp; Geschenkbox</h2>
    <div class="photos">${photos}</div>
</main>
<footer>
    <span>www.maroni-biene.at</span>
    <span>Entwurf &nbsp; · &nbsp; Etikett 266 × 42 mm &nbsp; · &nbsp; Siegel 42 × 104 mm</span>
</footer>
</body>
</html>`;

async function render() {
    const preview = process.argv.includes('--preview');
    const destination = join(preview ? previewDir : projectFiles, 'Markenblatt.png');
    mkdirSync(previewDir, { recursive: true });
    const documentPath = join(previewDir, 'markenblatt-vorschau.html');
    writeFileSync(documentPath, html);

    const browser = await chromium.launch();
    try {
        const page = await browser.newPage({ viewport: { width: 1440, height: 840 } });
        await page.goto(pathToFileURL(documentPath).href);
        await page.evaluate(async () => {
            await document.fonts.ready;
            await Promise.all(Array.from(document.images, image => image.decode()));
            if (!document.fonts.check('16px Block') || !document.fonts.check('16px Source')) {
                throw new Error('Die lokalen Schriften konnten nicht geladen werden.');
            }
            if (document.body.scrollWidth > window.innerWidth) {
                throw new Error('Das Markenblatt ist breiter als der Bildausschnitt.');
            }
        });
        await page.screenshot({ path: destination, fullPage: true });
        console.log(destination);
    } finally {
        await browser.close();
    }
}

render().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
