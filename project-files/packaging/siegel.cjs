/**
 * Render the printed head in the lighting of the paper sample. Preserve the
 * source SVG and its ink colours for the printer and for every other asset.
 */
const { colors, photography: {jarLid} } = require('../Design-Tokens.json');
const { readFileSync } = require('node:fs');
function sealArtwork(file) {
    const source = readFileSync(file, 'utf8');
    const stock = 'fill="' + colors[jarLid.sealPrintColor] + '"';
    if (!source.includes(stock)) throw Error('Siegelfarbe überprüfen');
    const svg = source.replace(stock, 'fill="' + colors[jarLid.sealColor] + '"')
        .replace('width="42mm" height="104mm"', 'width="525" height="1300"');
    return 'data:image/svg+xml;base64,' + Buffer.from(svg).toString('base64');
}

// Each jar has a separate piece of paper. The light on it follows the actual lid and neck.
function printSeal(ctx, artwork, jar, circumference, paper, spec) {
    const [back, rim, lip, neck, shoulder] = jar.lid;
    const pxPerMm = (jar.end - jar.x) * Math.PI / circumference;
    const x = (jar.x + jar.end) / 2;
    const width = spec.sealWidthMm * pxPerMm;
    const head = spec.sealHeadDiameterMm * pxPerMm;
    const bottom = jar.top + .8;
    ctx.save();
    ctx.translate(x, 0);
    if (rim > back) {
        const height = rim - back;
        const center = (back + rim) / 2;
        const visible = height * spec.sealHeadDiameterMm / 82;
        ctx.save();
        ctx.beginPath();
        ctx.rect(-head / 2, back, head, height + 1);
        ctx.clip();
        ctx.shadowColor = '#4d2c154a';
        ctx.shadowBlur = width * .014;
        ctx.shadowOffsetY = .7;
        ctx.drawImage(artwork, 0, 0, artwork.width, artwork.width * 1.55,
            -head / 2, center - visible / 2, head, visible * 1.55);
        ctx.restore();
    }

    // The sample number identifies both a cut from the sheet and its lighting.
    // The angle of the key light, softness of the shadow and paper clearance
    // vary between the still life, individual jars, duo, gift box and proofs.
    const setup = [
        // light direction, shadow depth, falloff, gap at the neck (mm)
        [-.87, .085, .135, .30],
        [-.44, .066, .175, .18],
        [ .31, .092, .118, .33],
        [ .79, .058, .168, .17],
        [-.70, .091, .105, .29],
        [-.24, .056, .182, .23],
        [ .58, .080, .128, .15],
        [-.52, .072, .165, .20],
        [ .74, .065, .130, .25],
    ][jar.sample];
    if (!setup) throw Error('Unknown seal sample');
    const [light, depth, softness, clearance] = setup;
    const inset = clearance * pxPerMm;
    const r = width / 2;
    const h = bottom - rim;
    const roll = width * .09;
    const curve = back === rim ? width * .009 : 0;
    const strip = new Path2D();
    strip.moveTo(-r, rim + curve);
    strip.quadraticCurveTo(0, rim - curve, r, rim + curve);
    strip.lineTo(r, lip - roll);
    strip.bezierCurveTo(r, lip + roll, r-inset, lip + roll, r-inset, neck);
    strip.bezierCurveTo(r-inset, shoulder, r, shoulder - roll, r, shoulder + roll);
    strip.lineTo(r, bottom);
    strip.lineTo(-r, bottom);
    strip.lineTo(-r, shoulder + roll);
    strip.bezierCurveTo(-r, shoulder - roll, -r+inset, shoulder, -r+inset, neck);
    strip.bezierCurveTo(-r+inset, lip + roll, -r, lip + roll, -r, lip - roll);
    strip.closePath();

    // Keep a narrow contact shadow, slightly wider under the overhanging lid.
    ctx.save();
    const shade = ctx.createLinearGradient(0, rim, 0, bottom);
    for (const [anchor, alpha] of [[rim,0], [rim+roll,.28], [lip-roll,.34], [lip+roll,.84],
        [neck,.72], [shoulder,.37], [bottom,.18]]) {
        shade.addColorStop((anchor-rim)/h, 'rgba(77,40,9,'+alpha+')');
    }
    ctx.fillStyle = shade;
    ctx.shadowColor = '#401d00ab';
    ctx.shadowBlur = width * .05;
    ctx.shadowOffsetX = -width * light * .025;
    ctx.shadowOffsetY = width * .006;
    ctx.fill(strip);
    ctx.shadowBlur = width * .008;
    ctx.shadowOffsetX *= .32;
    ctx.fill(strip);
    ctx.restore();

    // Cut one continuous strip from a 5 × 2 sheet. No seams, repeated texture,
    // built-in highlights or mirrored folds. Use the same stock colour on all.
    const surface = document.createElement('canvas');
    const w = surface.width = Math.ceil(width * 2);
    const rows = surface.height = Math.ceil(h * 2);
    const paperCtx = surface.getContext('2d');
    const cell = paper.naturalWidth / 5;
    const sourceHeight = paper.naturalHeight / 2;
    paperCtx.drawImage(paper, jar.sample % 5 * cell, Math.floor(jar.sample / 5) * sourceHeight,
        cell, sourceHeight, 0, 0, w, rows);
    const pixels = paperCtx.getImageData(0, 0, w, rows);
    const data = pixels.data;
    let mean = 0;
    for (let i=0; i<data.length; i+=4) mean += data[i+1];
    mean /= w * rows;
    const base = spec.stock.slice(1).match(/../g).map(v => parseInt(v, 16));
    const bell = t => Math.exp(-.5 * t * t);
    for (let i=0; i<w; i++) {
        const across = (i + .5) / w - .5;
        const bend = lip + width * (.087 + across * light * .046 + across * across * .054);
        const falloff = width * softness * (1 + light * across * .38);
        const side = .042 * light * across - .054 * across * across;
        for (let j=0; j<rows; j++) {
            const y = rim + (j + .5) * h / rows;
            const p = 4 * (j * w + i);
            const fibre = (data[p+1] - mean) * .81;
            // Diffuse reflections from the rounded metal and the glass shoulder.
            const shine = .064 * bell((y - rim - .068*width) / (.063*width));
            const underLid = depth * (1 - light*across*.42) * bell((y - bend) / falloff);
            const bounce = .027 * bell((y - shoulder) / (.17 * width));
            const gain = 1 + side + shine - underLid + bounce;
            for (let channel=0; channel<3; channel++) data[p+channel] = base[channel]*gain + fibre;
        }
    }
    paperCtx.putImageData(pixels, 0, 0);
    ctx.clip(strip);
    ctx.drawImage(surface, -r, rim-.3, width, h+.4);
    if (rim > back) {
        // Ease the printed disc into the strip around the rounded top edge.
        const join = ctx.createLinearGradient(0, rim, 0, rim + width * .065);
        join.addColorStop(0, spec.stock);
        join.addColorStop(1, spec.stock + '00');
        ctx.fillStyle = join;
        ctx.fillRect(-r, rim, width, width * .065);
    }
    ctx.restore();
}
module.exports = { printSeal, sealArtwork };
