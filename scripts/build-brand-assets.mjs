/*
 * Exports the official logo files to public/images/brand/. Run: npm run brand
 * It only crops empty margins, resizes, or places a logo on a plain background.
 */
import { copyFile, mkdir } from 'node:fs/promises';
import { Buffer } from 'node:buffer';
import { join } from 'node:path';
import sharp from 'sharp';

const SRC = 'branding/source/Alipan-Dental-Clinic-Branding';
const OUT = 'public/images/brand';
const CREAM = '#F2F0E8';
const GREEN = '#4F6348';
const INK = '#33422F';

const src = (file) => join(SRC, file);
const out = (file) => join(OUT, file);
const cropped = (file) => sharp(src(file)).trim();

await mkdir(OUT, { recursive: true });

await copyFile(src('web/logo-horizontal-green.svg'), out('logo-horizontal.svg'));
await copyFile(src('icons/tooth-flat-gold.svg'), out('logo-mark.svg'));
await copyFile(src('icons/tooth-flat-gold.svg'), out('favicon.svg'));
await copyFile(src('web/favicon.ico'), out('favicon.ico'));
await copyFile(src('web/favicon.ico'), 'public/favicon.ico');
await copyFile(src('icons/icon-16.png'), out('favicon-16x16.png'));
await copyFile(src('icons/icon-32.png'), out('favicon-32x32.png'));
await copyFile(src('web/apple-touch-icon.png'), out('apple-touch-icon.png'));
await copyFile(src('web/app-icon-192.png'), out('icon-192.png'));
await copyFile(src('web/app-icon-512.png'), out('icon-512.png'));

const png = { compressionLevel: 9, palette: true };
await cropped('logos/logo-stacked-green.png').resize({ width: 480 }).png(png).toFile(out('logo.png'));
await cropped('logos/logo-horizontal-white.png').resize({ width: 480 }).png(png).toFile(out('logo-white.png'));
await cropped('logos/logo-stacked-white.png').resize({ width: 480 }).png(png).toFile(out('logo-white-stacked.png'));
await cropped('logos/logo-horizontal-black.png').resize({ width: 800 }).png(png).toFile(out('logo-mono.png'));
await cropped('logos/logo-horizontal-green.png').resize({ width: 400 }).png(png).toFile(out('logo-email.png'));
await cropped('reports/report-header-green.png').resize({ width: 800 }).png(png).toFile(out('report-header.png'));

// Maskable icons may be cut to a circle, so the mark has to sit inside the centre 80%.
const safeMark = await sharp(src('web/app-icon-512.png')).resize(368).toBuffer();
await sharp({ create: { width: 512, height: 512, channels: 3, background: GREEN } })
    .composite([{ input: safeMark, gravity: 'centre' }])
    .png()
    .toFile(out('icon-maskable-512.png'));

const ogLogo = await cropped('logos/logo-stacked-green.png').resize({ height: 350 }).toBuffer();
const ogText = Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="630">
    <rect x="24" y="24" width="1152" height="582" fill="none" stroke="#C5CFB6" stroke-width="4"/>
    <text x="600" y="505" text-anchor="middle" font-family="Georgia, serif" font-size="46" fill="${INK}">Book your appointment online</text>
    <text x="600" y="562" text-anchor="middle" font-family="Georgia, serif" font-size="34" fill="${GREEN}">0955 664 7968</text>
</svg>`);
await sharp({ create: { width: 1200, height: 630, channels: 3, background: CREAM } })
    .composite([{ input: ogText }, { input: ogLogo, top: 70, left: Math.round((1200 - (await sharp(ogLogo).metadata()).width) / 2) }])
    .png()
    .toFile(out('og-image.png'));

console.log(`Brand files written to ${OUT}`);
