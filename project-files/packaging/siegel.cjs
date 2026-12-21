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

// The measured anchors on each jar correspond to the same folds on the
// uncoated stock sample. Keep them aligned even for the low-angle box shot.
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

    // Work in the texture's pixel coordinates. The contact shadow grows
    // softer where the paper spans the gap below the rolled metal edge.
    const u = width / 390;
    const y = source => rim + (source - 117) * (lip - rim) / (494 - 117);
    const strip = new Path2D();
    // With no visible top surface the fold follows the curve of the cap.
    const curve = rim === back ? 3.2 * u : 0;
    strip.moveTo(-width / 2, rim + curve);
    strip.bezierCurveTo(-195*u, y(126), -201*u, y(137), -193*u, y(162));
    strip.lineTo(-193*u, y(464));
    strip.bezierCurveTo(-193*u, lip - 6*u, -186*u, lip + 6*u, -186*u, neck);
    strip.bezierCurveTo(-186*u, shoulder - 20*u, -193*u, shoulder - 16*u, -193*u, shoulder + 18*u);
    strip.lineTo(-193*u, bottom);
    strip.lineTo(193*u, bottom);
    strip.lineTo(193*u, shoulder + 18*u);
    strip.bezierCurveTo(193*u, shoulder - 24*u, 186*u, shoulder - 24*u, 186*u, neck);
    strip.bezierCurveTo(186*u, lip + 6*u, 193*u, lip - 6*u, 193*u, y(464));
    strip.lineTo(193*u, y(166));
    strip.bezierCurveTo(199*u, y(144), 196*u, y(126), width/2, rim + curve);
    strip.quadraticCurveTo(0, rim - curve, -width/2, rim + curve);
    strip.closePath();
    ctx.save();
    const shade = ctx.createLinearGradient(0, rim, 0, bottom);
    for (const [anchor, alpha] of [[rim,0], [rim+16*u,.27], [lip-8*u,.37], [lip+10*u,.87],
        [neck,.75], [shoulder,.40], [bottom,.18]]) {
        shade.addColorStop((anchor-rim)/(bottom-rim), 'rgba(77,40,9,'+alpha+')');
    }
    ctx.fillStyle = shade;
    ctx.shadowColor = '#401d00ab';
    ctx.shadowBlur = 21*u;
    ctx.shadowOffsetX = 5*u;
    ctx.shadowOffsetY = 2*u;
    ctx.fill(strip);
    ctx.shadowBlur = 3*u;
    ctx.shadowOffsetX = 1.5*u;
    ctx.fill(strip);
    ctx.restore();

    ctx.clip(strip);
    if (jar.variety === 'kastanienhonig') ctx.scale(-1, 1);
    // Preserve the actual fibre detail and asymmetric tucks at both edges.
    // Fractional overlap prevents a seam where two parts of the paper meet.
    const anchors = [[121,rim-.6],[494,lip],[615,neck],[741,shoulder],[1030,bottom]];
    for (let i=1; i<anchors.length; i++) {
        const [sy, dy] = anchors[i-1];
        const [end, target] = anchors[i];
        const extra = i === anchors.length - 1 ? 0 : .8;
        ctx.drawImage(paper, 474, sy, 402, end-sy+extra*(end-sy)/(target-dy),
            -201*u, dy, 402*u, target-dy+extra);
    }
    // The upper fold joins the die-cut head without a dark cut across it.
    if (rim > back) {
        const join = ctx.createLinearGradient(0, rim, 0, rim + 20*u);
        join.addColorStop(0, spec.stock);
        join.addColorStop(1, spec.stock + '00');
        ctx.fillStyle = join;
        ctx.fillRect(-width / 2, rim, width, 20*u);
    }
    ctx.restore();
}
module.exports = { printSeal, sealArtwork };
