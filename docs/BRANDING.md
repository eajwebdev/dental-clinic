# Branding

Source files: `branding/source/Alipan-Dental-Clinic-Branding/`, unpacked from the clinic's zip.
They are never redrawn or recolored. The zip's README says the artwork is a recreation from a
low-resolution photo and that the SVGs are approximate traces, so replace them if the original
artwork turns up.

## Inventory

| Files | Format, size | Background | Colors |
|---|---|---|---|
| `logos/logo-stacked-*` | PNG 1200x1200 | Transparent | Green, metallic gold, flat gold, black, white |
| `logos/logo-stacked-flat-gold.svg` | Vector | Transparent | Flat gold |
| `logos/logo-horizontal-*` | PNG 1500x450 | Transparent | Green, metallic gold, flat gold, black, white |
| `web/logo-horizontal-*.webp` | WebP 1500x450 | Transparent | Green, metallic gold, flat gold, black, white |
| `web/logo-horizontal-{green,gold}.svg` | Vector | Transparent | Green, flat gold |
| `icons/tooth-{transparent,metallic-gold}.png` | PNG 512x512 | Transparent | Flat gold, metallic gold |
| `icons/tooth-flat-gold.svg` | Vector | Transparent | Flat gold |
| `icons/icon-*.png` | PNG 16, 32, 48, 64, 128, 180, 192, 256, 512 | Solid green | Light gold tooth |
| `icons/favicon.ico`, `web/favicon.ico` | ICO, 16 to 256 | Solid green | Light gold tooth |
| `web/app-icon-{192,512}.png`, `web/apple-touch-icon.png` | PNG 192, 512, 180 | Solid green | Light gold tooth |
| `reports/report-header-*.png` | PNG 1500x450 | Transparent | Black, dark gold, green |
| `reports/report-header-*.jpg` | JPG 1500x450 | White | Black, dark gold, green |
| `reports/report-watermark.png` | PNG 1000x1000 | Transparent | Very faint |
| `source/generated-*.png` | PNG 1254x1254 | Transparent | Working files, not used |
| `source/original-reference.png` | PNG 288x287 | Photo | Wall sign, not used |
| `web/site.webmanifest`, `README.txt` | Text | n/a | Starter manifest, palette notes |

## Role mapping

Targets are written to `public/images/brand/` by `scripts/build-brand-assets` (task 2.1).

| Role | Source | Target |
|---|---|---|
| Primary | `logos/logo-stacked-green.png` | `logo.png` |
| Horizontal | `web/logo-horizontal-green.svg` | `logo-horizontal.svg` |
| Mark | `icons/tooth-flat-gold.svg` | `logo-mark.svg` |
| White | `logos/logo-horizontal-white.png` | `logo-white.png` |
| White, stacked | `logos/logo-stacked-white.png` | `logo-white-stacked.png` |
| Mono | `logos/logo-horizontal-black.png` | `logo-mono.png` |
| Favicons | `web/favicon.ico`, `icons/icon-16.png`, `icons/icon-32.png`, `icons/tooth-flat-gold.svg` | `favicon.*` |
| Apple touch icon | `web/apple-touch-icon.png` | `apple-touch-icon.png` |
| App icons | `web/app-icon-192.png`, `web/app-icon-512.png` | `icon-192.png`, `icon-512.png` |
| Maskable icon | `web/app-icon-512.png`, scaled down on its own green | `icon-maskable-512.png` |
| Link preview | `logos/logo-stacked-green.png` on cream with text | `og-image.png` |
| Email | `logos/logo-horizontal-green.png`, resized to 400px | `logo-email.png` |
| Report and PDF header | `reports/report-header-green.png` | `report-header.png` |

**No matching file:** a green or white tooth on its own, and a cream logo. The collapsed sidebar
uses the gold tooth and the footer uses the white logo.

## Colors

The green SVG's fill is `#4F6348`. The zip's palette overrides the master prompt.

| Token | Value | Change from the master prompt |
|---|---|---|
| `sage-900` | `#33422F` | Darkened to stay distinct from the new `sage-700` |
| `sage-700` | `#4F6348` | Official logo green, was `#5E7B5B` |
| `sage-500` | `#73896B` | Adjusted to match |
| `sage-300`, `sage-100`, `cream`, `paper`, `ink` | unchanged | |
| `muted` | `#6A6A63` | Darkened for AA contrast on cream |
| `gold` | `#C69A39` | Official gold, was `#D9B84A` |

`sage-700` on cream is 5.7:1. Status colors are too light for small text, so labels use dark text
with a colored icon or background. Shades may be tuned in task 2.1.
