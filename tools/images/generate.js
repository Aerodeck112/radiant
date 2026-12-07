// Generează imaginea de partajare (Open Graph) și manifestul site-ului, cu logoul oficial.
// Rulare (din rădăcina depozitului): python3 tools/images/logo.py, apoi node tools/images/generate.js
// logo.py produce variantele logoului și iconițele; acest script le folosește pentru og-default.jpg.
// Regula clientului: fără numele unei persoane în imagine (vezi CLAUDE.md).
// Necesită Playwright cu Chromium. Fonturile sunt cele din site/assets/fonts.
const { chromium } = require('playwright');
const fs = require('fs');
const os = require('os');
const path = require('path');
const ROOT = path.resolve(__dirname, '..', '..');
const IMG = path.join(ROOT, 'site', 'assets', 'img');
const FONTS = 'file://' + path.join(ROOT, 'site', 'assets', 'fonts');
const C = { carbon: '#0d0e10', silver: '#c3c7ce', gold: '#c9a45c', ivory: '#f6f2e9', blue: '#5ea8e6' };

const ruler = Array.from({ length: 121 }, (_, i) => `<span style="position:absolute;left:${i * 10}px;bottom:0;width:1px;height:${i % 10 === 0 ? 18 : (i % 5 === 0 ? 11 : 6)}px;background:${i % 10 === 0 ? C.gold : 'rgba(195,199,206,.45)'}"></span>`).join('');
const og = `<div style="position:relative;width:1200px;height:630px;overflow:hidden;background:radial-gradient(700px 520px at 88% 46%, rgba(94,168,230,.16), transparent 62%), radial-gradient(900px 600px at 10% 0%, rgba(201,164,92,.10), transparent 60%), ${C.carbon};color:${C.ivory};font-family:IA">
  <img src="file://${IMG}/marca-radiant-880.webp" style="position:absolute;right:-70px;top:65px;width:500px;height:500px">
  <div style="position:absolute;left:84px;top:78px;width:660px">
    <img src="file://${IMG}/logo-radiant-negativ.webp" style="height:84px;width:auto;display:block">
    <div style="font-family:IS;font-size:76px;line-height:1.02;margin-top:46px;letter-spacing:-.005em">We Shape Systems.<br>People Shape<br><span style="color:${C.gold}">the Future.</span></div>
    <div style="font-size:26px;color:${C.silver};margin-top:30px;line-height:1.4">Consultanță strategică, sistematizare și transformare organizațională</div>
  </div>
  <div style="position:absolute;left:0;right:0;bottom:0;height:24px;border-top:1px solid rgba(201,164,92,.6)">${ruler}</div>
</div>`;
const page = (body, w, h) => `<!DOCTYPE html><html><head><meta charset="utf-8"><style>
  @font-face { font-family: "IS"; src: url("${FONTS}/instrument-serif-400.woff2") format("woff2"); }
  @font-face { font-family: "IA"; src: url("${FONTS}/instrument-sans-var.woff2") format("woff2"); font-weight: 400 650; }
  html, body { margin: 0; width: ${w}px; height: ${h}px; background: ${C.carbon}; overflow: hidden; }
  </style></head><body>${body}</body></html>`;

(async () => {
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: 1200, height: 630 }, deviceScaleFactor: 1 });
  const tmp = path.join(os.tmpdir(), 'radiant-og-' + process.pid + '.html');
  fs.writeFileSync(tmp, page(og, 1200, 630));
  await p.goto('file://' + tmp);
  await p.evaluate(() => Promise.all([document.fonts.ready, ...[...document.images].map(i => i.decode())]));
  await p.screenshot({ path: path.join(IMG, 'og-default.jpg'), type: 'jpeg', quality: 86 });
  await b.close();
  fs.unlinkSync(tmp);
  fs.writeFileSync(path.join(IMG, 'site.webmanifest'), JSON.stringify({
    name: 'Radiant Consulting', short_name: 'Radiant', lang: 'ro', start_url: '/', display: 'browser',
    background_color: C.ivory, theme_color: C.carbon,
    icons: [{ src: 'icon-192.png', sizes: '192x192', type: 'image/png' }, { src: 'icon-512.png', sizes: '512x512', type: 'image/png' }],
  }, null, 2) + '\n');
  console.log('og-default.jpg și site.webmanifest generate în', IMG);
})();
