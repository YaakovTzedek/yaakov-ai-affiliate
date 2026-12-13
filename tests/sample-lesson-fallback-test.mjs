// Needs playwright-core and Chrome: PW=/path/to/playwright-core/index.mjs CHROME=/usr/bin/google-chrome node tests/sample-lesson-fallback-test.mjs
const { chromium } = await import( process.env.PW || 'playwright-core' );
import fs from 'fs';
const dir = process.env.FIXDIR || '/tmp/yaa-sl-fixtures'; // written by tests/gen-fallback-fixtures.php
const tpl = fs.readFileSync(dir + '/fallback.html', 'utf8');
const card = fs.readFileSync(dir + '/card.html', 'utf8');
const js = fs.readFileSync(new URL('../yaakov-ai-affiliate/assets/sample-lesson.js', import.meta.url), 'utf8');
const paras = n => Array.from({ length: n }, (_, i) => '<p>פסקה ' + (i + 1) + ' עם תוכן אמיתי של מאמר</p>').join('\n');
const page = (body, extra = '') => '<!doctype html><html lang="he" dir="rtl"><head><meta charset="utf-8"><title>t</title></head><body>' + body + extra + '<script>' + js + '</script></body></html>';
const elementor = (inner) => '<header><p>תפריט</p></header><div class="elementor-element elementor-widget elementor-widget-theme-post-content" data-widget_type="theme-post-content.default"><div dir="rtl">' + inner + '</div></div><footer><p>פוטר</p></footer>';
const content = '<p>פסקה 1</p><h2>כותרת</h2><p>פסקה 2</p><blockquote><p>ציטוט א</p><p>ציטוט ב</p></blockquote><p>פסקה 3</p><p>פסקה 4</p><p>פסקה 5</p><p>פסקה 6</p>';
const cases = {
  fallback_elementor: { html: page(elementor(content) + tpl), expect: { cards: 1, afterText: 'פסקה 3' } },
  server_inserted_no_template: { html: page(elementor(content.replace('<p>פסקה 3</p>', '<p>פסקה 3</p>' + card))), expect: { cards: 1, afterText: 'פסקה 3' } },
  card_in_dom_and_template: { html: page(elementor(content.replace('<p>פסקה 3</p>', '<p>פסקה 3</p>' + card)) + tpl), expect: { cards: 1, afterText: 'פסקה 3' } },
  too_few_paragraphs: { html: page(elementor('<p>אחת</p><p>שתיים</p><p>שלוש</p>') + tpl), expect: { cards: 0 } },
  no_article_host: { html: page('<div class="sidebar"><p>a</p><p>b</p><p>c</p><p>d</p></div>' + tpl), expect: { cards: 0 } },
  entry_content_theme: { html: page('<article><div class="entry-content">' + paras(6) + '</div></article>' + tpl), expect: { cards: 1, afterText: 'פסקה 3' } },
  kill_switch: { html: page(elementor(content) + tpl), url: '?tzp=off', expect: { cards: 1, hidden: true, imp: 0 } },
};
const b = await chromium.launch({ headless: true, executablePath: process.env.CHROME || '/usr/bin/google-chrome', args: ['--no-sandbox', '--disable-gpu'] });
let fail = 0;
for (const [name, c] of Object.entries(cases)) {
  const f = dir + '/' + name + '.html';
  fs.writeFileSync(f, c.html);
  const ctx = await b.newContext({ viewport: { width: 1000, height: 700 } });
  await ctx.route(/^(?!file:)/, r => r.abort()); // nothing may leave this machine
  await ctx.addInitScript(() => { window.__b = []; Object.defineProperty(navigator, 'sendBeacon', { value: (u, d) => { window.__b.push(u); return true; } }); });
  const p = await ctx.newPage();
  await p.goto('file://' + f + (c.url || ''));
  await p.waitForTimeout(300);
  const r = await p.evaluate(() => {
    const cs = [...document.querySelectorAll('.yaa-sl')];
    const prev = cs[0] && cs[0].previousElementSibling;
    const a = cs[0] && cs[0].querySelector('a.yaa-sl-cta');
    return { cards: cs.length, afterText: prev ? prev.textContent.slice(0, 12) : null, hidden: cs[0] ? getComputedStyle(cs[0]).display === 'none' : null, rel: a ? a.getAttribute('rel') : null, href: a ? a.getAttribute('href') : null, beacons: window.__b.length };
  });
  let ok = r.cards === c.expect.cards;
  if (c.expect.afterText) ok = ok && r.afterText && r.afterText.startsWith(c.expect.afterText);
  if (c.expect.hidden) ok = ok && r.hidden === true;
  if (r.cards) ok = ok && r.rel === null && /aff=TESTX/.test(r.href || '');
  console.log((ok ? 'PASS ' : 'FAIL ') + name + ' ' + JSON.stringify(r));
  if (!ok) fail++;
  await ctx.close();
}
await b.close();
console.log(fail ? 'JS FAILED ' + fail : 'ALL JS PASS');
process.exit(fail ? 1 : 0);
