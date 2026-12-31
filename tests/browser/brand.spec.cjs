const { test, expect } = require('@playwright/test');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');
const tokens = require('../../project-files/Design-Tokens.json');

test('Shop, flight trail, icon and both printed varieties share the approved paths', async ({ page, request }) => {
    const artwork = name => readFileSync(resolve(__dirname, '../../project-files', name), 'utf8');
    const { logo, frontLabel } = tokens;
    const paths = await page.evaluate(svg => {
        const doc = new DOMParser().parseFromString(svg, 'image/svg+xml');
        return [...doc.querySelectorAll('path[fill-rule="evenodd"]')].map(path => path.getAttribute('d'));
    }, artwork(logo.transparent));
    expect(paths).toHaveLength(2);
    const [bee, chestnut] = paths;
    await page.goto('/');
    const url = await page.locator('.kg-header-logo img').getAttribute('src');
    const header = await request.get(url);
    expect(await header.text()).toEqual(artwork(logo.header));
    for (const asset of ['bienenflug.svg', 'bienenzeichen.svg']) {
        const response = await request.get(new URL(asset, url).href);
        expect(await response.text()).toContain(bee);
    }
    const wraps = Object.values(frontLabel.masters);
    for (const file of [logo.header, logo.source, ...wraps, ...wraps.map(file => file.replace('Rundum-', 'Siegel-'))]) {
        const svg = artwork(file);
        expect(svg, file).toContain(bee);
        expect(svg, file).toContain(chestnut);
    }
});

for (const width of [320, 390, 901, 1440, 2500]) {
    test(`Maronibiene typography, paper edges and two-line title at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 900 });
        await page.goto('/');
        const result = await page.evaluate(async () => {
            await document.fonts.ready;
            const style = (selector, pseudo) => getComputedStyle(document.querySelector(selector), pseudo);
            const title = style('.kg-home-hero h1');
            const face = rule => rule.fontFamily.split(',')[0].replaceAll('"', '');
            const edges = ['.kg-header', '.kg-home-hero', '#maroni', '.kg-footer']
                .map(selector => style(selector, '::after').maskImage);
            const palette = Object.fromEntries(['section', 'action', 'chestnut', 'ink', 'page']
                .map(key => [key, style('body').getPropertyValue('--wp--preset--color--' + key).trim().toUpperCase()]));
            return {
                palette, edges, fonts: [...document.fonts].filter(font => font.status === 'loaded').map(font => font.family.replaceAll('"', '')),
                heading: face(title), copy: face(style('.kg-home-hero .kg-lead')),
                lines: document.querySelector('.kg-home-hero h1').getBoundingClientRect().height / parseFloat(title.lineHeight),
                giftLines: document.querySelector('#geschenke h2').getBoundingClientRect().height / parseFloat(style('#geschenke h2').lineHeight),
                border: style('.kg-header').borderBottomWidth,
                overflow: document.documentElement.scrollWidth > innerWidth
            };
        });
        expect(result.fonts).toEqual(expect.arrayContaining([tokens.typography.body.family, tokens.typography.display.family]));
        expect(result.heading).toBe(tokens.typography.display.family);
        expect(result.copy).toBe(tokens.typography.body.family);
        expect(result.lines).toBeCloseTo(2, 1);
        expect(result.giftLines).toBeCloseTo(2, 1);
        expect(result.overflow).toBe(false);
        expect(result.border).toBe('0px');
        for (const edge of result.edges) expect(edge).toContain('papierkante.svg');
        for (const [key, color] of Object.entries(result.palette)) expect(color).toBe(tokens.colors[key]);
    });
}

for (const width of [390, 1440]) {
    test(`Maronibiene product backdrops and responsive photos at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 900 });
        await page.goto('/');
        const products = page.locator('.kg-product-photo');
        await expect(products).toHaveCount(4);
        const backdrop = await products.first().evaluate(node => {
            const color = getComputedStyle(node).backgroundColor;
            return '#' + color.match(/\d+/g).map(n => Number(n).toString(16).padStart(2, '0')).join('').toUpperCase();
        });
        expect(backdrop).toBe(tokens.colors.photo);
        expect(backdrop).not.toBe(tokens.colors.page);
        const photos = page.locator('.kg-hero-image img, .kg-product-photo img');
        await expect(photos).toHaveCount(5);
        for (const photo of await photos.all()) {
            await photo.scrollIntoViewIfNeeded();
            await photo.evaluate(image => image.decode());
            await expect(photo).toHaveCSS('mix-blend-mode', 'normal');
            const sources = await photo.evaluate(image => [image.src, image.currentSrc, ...image.srcset.split(',').map(s => s.trim().split(' ')[0])]);
            const revisions = sources.map(url => new URL(url).searchParams.get('ver'));
            expect(revisions[0]).toBeTruthy();
            expect(new Set(revisions).size).toBe(1);
        }
    });

    test(`Maronibiene chestnut paper and direct calendar link at ${width}px`, async ({ page }) => {
        await page.setViewportSize({ width, height: 900 });
        await page.goto('/kastanien/');
        for (const selector of ['.kg-chestnut .kg-hero', '#erntetermine']) {
            const panel = page.locator(selector);
            await expect(panel).toHaveCSS('background-image', /papier\.webp/);
            expect(await panel.evaluate(node => getComputedStyle(node, '::after').maskImage)).toContain('papierkante.svg');
        }
        const hero = page.locator('.kg-hero-image img');
        await hero.evaluate(image => image.decode());
        expect(await hero.evaluate(image => image.naturalWidth >= image.clientWidth - 1)).toBe(true);
        await page.locator('.kg-hero a[href="#erntetermine"]').click();
        await expect(page).toHaveURL(/#erntetermine$/);
        await expect(page.locator('#erntetermine h3')).toBeInViewport();
        await expect.poll(() => page.evaluate(() => document.querySelector('#erntetermine h3').getBoundingClientRect().top
            >= document.querySelector('.kg-header').getBoundingClientRect().bottom)).toBe(true);
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
    });
}

test('All seven jars have gold lids and a centered muted wheat-yellow seal in the storefront WebPs', async ({ page }) => {
    await page.goto('/');
    // Pixel coordinates on the original photographs: bee axis, flat part of lid and jar diameter.
    const expected = {
        ernte: [[833, 197, 514]],
        'bluetenhonig-produkt': [[628, 243, 668]],
        'kastanienhonig-produkt': [[628, 243, 668]],
        'honigduo-produkt': [[412, 387, 526], [888, 352, 465]],
        'geschenkbox-produkt': [[410, 448, 403], [826, 448, 402]],
    };
    const seal = tokens.photography.jarLid;
    const target = tokens.colors[seal.sealColor].slice(1).match(/../g).map(hex => parseInt(hex, 16));
    for (const [file, jars] of Object.entries(expected)) {
        const image = page.locator('.kg-hero-image img, .kg-product-photo img').and(page.locator('img[src*="/' + file + '"]'));
        await image.scrollIntoViewIfNeeded();
        const samples = await image.evaluate(async (photo, { file, jars, proportion }) => {
            await photo.decode();
            const canvas = document.createElement('canvas');
            canvas.width = file === 'ernte' ? 1536 : 1254;
            canvas.height = file === 'ernte' ? 1024 : 1254;
            const ctx = canvas.getContext('2d', { willReadFrequently: true });
            ctx.drawImage(photo, 0, 0, canvas.width, canvas.height);
            return jars.map(([x, y, width]) => {
                const pixel = offset => Array.from(ctx.getImageData(x + offset * width, y, 1, 1).data).slice(0, 3);
                return { strip: [-.28, 0, .28].map(point => pixel(point * proportion)), lid: [pixel(-.27), pixel(.27)] };
            });
        }, { file, jars, proportion: Math.PI * seal.sealWidthMm / tokens.frontLabel.circumference });
        for (const { strip, lid } of samples) {
            for (const rgb of strip) {
                for (const [i, channel] of rgb.entries()) expect(Math.abs(channel - target[i]), file).toBeLessThan(28);
            }
            for (const [red, green, blue] of lid) {
                expect(red, file).toBeGreaterThan(150);
                expect(green, file).toBeGreaterThan(110);
                expect(red - blue, file).toBeGreaterThan(24);
            }
        }
    }
});
