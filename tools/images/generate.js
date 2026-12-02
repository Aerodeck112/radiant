// Generează imaginile statice ale site-ului (favicon, iconițe, imaginea de partajare).
// Rulare (din rădăcina depozitului): node tools/images/generate.js
// Necesită Playwright cu Chromium. Fonturile sunt cele din site/assets/fonts.
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const ROOT = path.resolve(__dirname, '..', '..');
const IMG = path.join(ROOT, 'site', 'assets', 'img');
const FONTS = 'file://' + path.join(ROOT, 'site', 'assets', 'fonts');
const C = { carbon: '#0d0e10', graphite: '#1e2024', silver: '#c3c7ce', silver2: '#9aa0a9', gold: '#c9a45c', gold2: '#e3c584', ivory: '#f6f2e9' };

// Simbolul: aceeași geometrie ca partials/symbol.php
function symbol({ rays = 48, ringW = 1.1, rW = 10, keyW = 1.6, rayW = 0.9 } = {}) {
  const keys = { '-45': 1, '-135': 1, '45': 1, '135': 1 };
  let out = '';
  for (let i = 0; i < rays; i++) {
    const deg = i * (360 / rays) - 180;
    const key = keys[String(Math.round(deg))];
    const rad = deg * Math.PI / 180;
    const r1 = 66, r2 = key ? 99 : (i % 2 === 0 ? 90 : 80);
    const p = (r) => [(100 + Math.cos(rad) * r).toFixed(2), (100 + Math.sin(rad) * r).toFixed(2)];
    const [x1, y1] = p(r1), [x2, y2] = p(r2);
    out += `<line x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}" stroke="${key ? C.gold : C.silver2}" stroke-width="${key ? keyW : rayW}" stroke-linecap="round" opacity="${key ? 0.95 : 0.6}"/>`;
  }
  return `${out}<circle cx="100" cy="100" r="58" fill="none" stroke="${C.silver}" stroke-width="${ringW}" opacity=".85"/>`
    + `<circle cx="100" cy="100" r="52" fill="none" stroke="${C.gold}" stroke-width="${ringW * 0.7}" opacity=".6"/>`
    + `<path d="M84 132V68h21a16.5 16.5 0 0 1 0 33H84m18 0 19 31" fill="none" stroke="${C.ivory}" stroke-width="${rW}"/>`;
}

// Favicon SVG: simplificat ca să fie lizibil la 16 px (12 raze, R mai gros)
const favicon = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200"><rect width="200" height="200" rx="44" fill="${C.carbon}"/>`
  + `<g transform="translate(100 100) scale(1.32) translate(-100 -100)">`
  + `<circle cx="100" cy="100" r="58" fill="none" stroke="${C.gold}" stroke-width="5"/>`
  + `<path d="M84 132V68h21a16.5 16.5 0 0 1 0 33H84m18 0 19 31" fill="none" stroke="${C.ivory}" stroke-width="15"/></g></svg>`;

function page(body, w, h, transparent = false) {
  return `<!DOCTYPE html><html><head><meta charset="utf-8"><style>
  @font-face { font-family: "IS"; src: url("${FONTS}/instrument-serif-400.woff2") format("woff2"); }
  @font-face { font-family: "IA"; src: url("${FONTS}/instrument-sans-var.woff2") format("woff2"); font-weight: 400 650; }
  html, body { margin: 0; width: ${w}px; height: ${h}px; background: ${transparent ? 'transparent' : C.carbon}; overflow: hidden; }
  </style></head><body>${body}</body></html>`;
}

const iconBody = (size, pad) => `<div style="width:${size}px;height:${size}px;display:grid;place-items:center;background:${C.carbon}">
  <svg width="${size - pad * 2}" height="${size - pad * 2}" viewBox="0 0 200 200">${symbol({ ringW: 1.6, rW: 11, keyW: 2.4, rayW: 1.3 })}</svg></div>`;

const ruler = Array.from({ length: 121 }, (_, i) => `<span style="position:absolute;left:${i * 10}px;bottom:0;width:1px;height:${i % 10 === 0 ? 18 : (i % 5 === 0 ? 11 : 6)}px;background:${i % 10 === 0 ? C.gold : 'rgba(195,199,206,.45)'}"></span>`).join('');
const og = `<div style="position:relative;width:1200px;height:630px;background:radial-gradient(900px 600px at 85% 30%, rgba(201,164,92,.16), transparent 60%), ${C.carbon};color:${C.ivory};font-family:IA">
  <svg style="position:absolute;right:-40px;top:55px;width:520px;height:520px" viewBox="0 0 200 200">${symbol({ ringW: 1, rW: 9, keyW: 1.8, rayW: .9 })}</svg>
  <div style="position:absolute;left:84px;top:92px;width:640px">
    <div style="display:flex;align-items:center;gap:16px;color:${C.gold};font-weight:600;font-size:26px"><span style="display:inline-block;width:56px;height:1px;background:${C.gold}"></span>Radiant Advanced Consulting</div>
    <div style="font-family:IS;font-size:86px;line-height:.98;margin-top:34px;letter-spacing:-.005em">Business coaching,<br>organizare și vânzări<br>pentru firme</div>
    <div style="font-size:27px;color:${C.silver};margin-top:34px;line-height:1.4">Angelo Daniel Mitache</div>
  </div>
  <div style="position:absolute;left:0;right:0;bottom:0;height:24px;border-top:1px solid rgba(201,164,92,.6)">${ruler}</div>
</div>`;

(async () => {
  fs.writeFileSync(path.join(IMG, 'favicon.svg'), favicon);
  const b = await chromium.launch();
  const shot = async (html, w, h, file, transparent = false) => {
    const p = await b.newPage({ viewport: { width: w, height: h }, deviceScaleFactor: 1 });
    const tmp = path.join(require('os').tmpdir(), 'radiant-img-' + process.pid + '.html');
    fs.writeFileSync(tmp, page(html, w, h, transparent));
    await p.goto('file://' + tmp);
    await p.evaluate(() => document.fonts.ready);
    await p.waitForTimeout(150);
    await p.screenshot({ path: path.join(IMG, file), omitBackground: transparent });
    await p.close();
  };
  await shot(og, 1200, 630, 'og-default.png');
  await shot(iconBody(180, 14), 180, 180, 'apple-touch-icon.png');
  await shot(iconBody(192, 14), 192, 192, 'icon-192.png');
  await shot(iconBody(512, 36), 512, 512, 'icon-512.png');
  await shot(iconBody(512, 36), 512, 512, 'logo-512.png');
  // Favicon PNG 32 și 16 din SVG-ul simplificat (pentru favicon.ico)
  for (const s of [16, 32, 48]) {
    const p = await b.newPage({ viewport: { width: s, height: s } });
    await p.setContent(`<html><body style="margin:0;background:transparent">${favicon.replace('<svg ', `<svg width="${s}" height="${s}" `)}</body></html>`);
    await p.screenshot({ path: path.join(IMG, `favicon-${s}.png`), omitBackground: true });
    await p.close();
  }
  await b.close();
  // Comprimare: paletă de 128 de culori (imaginile sunt plate, diferența nu se vede)
  require('child_process').execFileSync('python3', ['-c', `
from PIL import Image
for f in ['og-default.png','icon-512.png','logo-512.png','icon-192.png','apple-touch-icon.png']:
    p='${IMG}/'+f
    Image.open(p).convert('RGB').quantize(colors=128, method=Image.Quantize.MEDIANCUT).save(p, optimize=True)
imgs=[Image.open('${IMG}/favicon-%d.png' % s).convert('RGBA') for s in (16,32,48)]
imgs[2].save('${path.join(ROOT, 'site', 'favicon.ico')}', sizes=[(16,16),(32,32),(48,48)], append_images=imgs[:2])
`]);
  fs.writeFileSync(path.join(IMG, 'site.webmanifest'), JSON.stringify({
    name: 'Radiant Advanced Consulting', short_name: 'Radiant', lang: 'ro', start_url: '/', display: 'browser',
    background_color: C.carbon, theme_color: C.carbon,
    icons: [{ src: 'icon-192.png', sizes: '192x192', type: 'image/png' }, { src: 'icon-512.png', sizes: '512x512', type: 'image/png' }],
  }, null, 2) + '\n');
  console.log('imagini generate în', IMG);
})();
