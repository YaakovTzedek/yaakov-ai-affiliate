// AI TV lesson pages for AI-built sites (Base44, Lovable, Bolt, Claude, v0, plain HTML). 1.1.2027.
// Same pages as the WordPress plugin "Yaakov AI Affiliate" 1.6.0: /ai-tv/, /ai-tv/<course>/, /ai-tv/<course>/<lesson>/,
// each with its own text (worded differently per site, same phrase choice as the plugin for the same host),
// VideoObject / LearningResource / Course + BreadcrumbList JSON-LD, and a normal follow link ?aff=<code>
// to the original lesson (https://tzedek.me/course/<course>/<lesson>).
// Pure: no imports, no DOM. Runs in Node 18+, Deno, Bun, browsers, and builder backend functions.
// Data: GET https://tzedek.me/api/affiliate/lessons (whole catalog) or ?course=<slug> (one course).

export const FEED_URL = "https://tzedek.me/api/affiliate/lessons";
export const FEED_MIRRORS = [
  "https://raw.githubusercontent.com/YaakovTzedek/yaakov-ai-affiliate/feed/lessons.json",
  "https://cdn.jsdelivr.net/gh/YaakovTzedek/yaakov-ai-affiliate@feed/lessons.json",
];
export const DEFAULT_EXCLUDE_HOSTS = ["aibox.co.il"];
export const AUTHOR_TAG = "מאת מומחה AI יעקב צדק";

/* ---------- small helpers ---------- */
export function hostOf(site) {
  let h = String(site || "").trim().toLowerCase();
  try { if (/^https?:\/\//.test(h)) h = new URL(h).hostname; } catch {}
  h = h.replace(/^https?:\/\//, "").replace(/\/.*$/, "").replace(/:\d+$/, "");
  return h.replace(/^www\./, "");
}
export function originOf(site) {
  const s = String(site || "").trim().replace(/\/+$/, "");
  return /^https?:\/\//.test(s) ? s : "https://" + s;
}
const CRC = (() => { const t = new Uint32Array(256); for (let n = 0; n < 256; n++) { let c = n; for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1; t[n] = c >>> 0; } return t; })();
/** Same value as PHP crc32() on the UTF-8 bytes. */
export function crc32(str) {
  const bytes = new TextEncoder().encode(String(str));
  let c = 0xffffffff;
  for (let i = 0; i < bytes.length; i++) c = CRC[(c ^ bytes[i]) & 0xff] ^ (c >>> 8);
  return (c ^ 0xffffffff) >>> 0;
}
export function esc(s) {
  return String(s ?? "").replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}
const clean = (s, max = 600) => {
  let t = String(s ?? "").replace(/<[^>]*>/g, " ").replace(/[\u2013\u2014]/g, ",").replace(/\s+/g, " ").trim();
  return max && t.length > max ? t.slice(0, max) : t;
};
const https = (u, re) => { const s = String(u || "").trim(); return re.test(s) ? s : ""; };
const list = (a, max, len = 200) => (Array.isArray(a) ? a : []).map((x) => clean(x, len)).filter(Boolean).slice(0, max);
const clip = (s, n = 158) => {
  s = clean(s, 2000);
  if ([...s].length <= n) return s;
  const cut = [...s].slice(0, n - 1).join("");
  const sp = cut.lastIndexOf(" ");
  return (sp > 0 ? cut.slice(0, sp) : cut).replace(/[ ,.:;]+$/, "") + "…";
};
const courseName = (c) => c.title.replace(/^קורס\s+/u, "");
const toolOf = (c) => (c.tool ? c.tool : courseName(c));

/* ---------- feed validation (same rules as the plugin) ---------- */
export function parseFeed(input) {
  const d = typeof input === "string" ? JSON.parse(input) : input;
  if (!d || !Array.isArray(d.courses)) return null;
  const courses = [];
  const seenC = new Set();
  let total = 0;
  for (const c of d.courses) {
    if (!c || typeof c !== "object" || !/^[a-z0-9][a-z0-9-]{0,80}$/.test(String(c.slug || "")) || seenC.has(c.slug)) continue;
    const lessons = [];
    const seen = new Set();
    for (const l of Array.isArray(c.lessons) ? c.lessons : []) {
      const ls = l && typeof l === "object" ? String(l.slug || "") : "";
      if (!ls || ls.length > 200 || /[\/\\?\#<>"\s]/.test(ls) || seen.has(ls)) continue;
      const url = https(l.url, /^https:\/\/tzedek\.me\//i);
      const title = clean(l.title, 200);
      if (!url || !title) continue;
      seen.add(ls);
      const date = typeof l.uploadDate === "string" && /^\d{4}-\d{2}-\d{2}(T[0-9:]+([+-]\d{2}:\d{2}|Z))?$/.test(l.uploadDate) ? l.uploadDate : "";
      lessons.push({
        slug: ls, n: lessons.length + 1, title,
        summary: clean(l.summary, 500), learn: list(l.learn, 12), practice: list(l.practice, 3, 700), checklist: list(l.checklist, 8),
        minutes: Math.max(0, Math.min(600, parseInt(l.minutes, 10) || 0)), free: !!l.free, video: !!l.video,
        poster: https(l.poster, /^https:\/\/([a-z0-9-]+\.)*tzedek\.me\//i), date, url,
        tv: https(l.tvUrl, /^https:\/\/tv\.tzedek\.me\//i),
      });
    }
    if (!lessons.length) continue;
    seenC.add(c.slug);
    total += lessons.length;
    courses.push({
      slug: c.slug, kind: c.kind === "video" ? "video" : "interactive", title: clean(c.title || c.slug, 200), tool: clean(c.tool, 60),
      description: clean(c.description, 900), cover: https(c.cover, /^https:\/\/([a-z0-9-]+\.)*tzedek\.me\//i), minutes: parseInt(c.minutes, 10) || 0,
      tv: https(c.tvUrl, /^https:\/\/tv\.tzedek\.me\//i), site: https(c.siteUrl, /^https:\/\/tzedek\.me\//i), lessons,
    });
  }
  const exclude = (Array.isArray(d.excludeHosts) ? d.excludeHosts : DEFAULT_EXCLUDE_HOSTS).map((h) => hostOf(h)).filter(Boolean);
  return { courses, total, excludeHosts: exclude, builtAt: typeof d.builtAt === "string" ? d.builtAt : "" };
}

/** Fetch the catalog: tzedek.me first, then the daily mirrors. course = one course only (small). */
export async function fetchFeed({ course = "", fetchImpl = globalThis.fetch, urls } = {}) {
  const base = urls || [FEED_URL, ...FEED_MIRRORS];
  let lastErr = null;
  for (const u of base) {
    try {
      const url = course && u === FEED_URL ? u + "?course=" + encodeURIComponent(course) : u;
      const r = await fetchImpl(url, { headers: { accept: "application/json" } });
      if (!r.ok) { lastErr = new Error("HTTP " + r.status + " " + u); continue; }
      const feed = parseFeed(await r.text());
      if (feed && (course ? feed.courses.length >= 1 : feed.courses.length >= 3 && feed.total >= 30)) return feed;
      lastErr = new Error("bad feed " + u);
    } catch (e) { lastErr = e; }
  }
  throw lastErr || new Error("feed unavailable");
}

/* ---------- wording: same phrase sets and same choice as the plugin ---------- */
const WORDS = {
  sub: ["שיעור {n} מתוך {total} בקורס {tool} של AI TV{min}", "שיעור {n} בקורס {tool}{min}, מתוך {total} שיעורים", "מתוך הקורס {tool} ב-AI TV: שיעור {n} מתוך {total}{min}", "קורס {tool}, שיעור {n} מתוך {total}{min}"],
  about: ["על מה השיעור", "השיעור בקצרה", "מה מחכה לכם בשיעור", "במה עוסק השיעור"],
  learn: ["מה לומדים בשיעור", "הנושאים בשיעור", "מה נראה בשיעור", "מה עוברים בשיעור, לפי הסדר"],
  practice: ["תרגול אחרי הצפייה", "עכשיו תורכם", "תרגיל קצר לעסק שלכם", "מה לתרגל אחרי השיעור"],
  check: ["רשימת בדיקה", "לפני שממשיכים, בודקים", "צ'קליסט קצר", "מה לוודא בסוף"],
  who_c: [
    "הקורס מתאים למי שרוצה ללמוד {tool} בעברית, צעד אחרי צעד, גם בלי רקע טכני.",
    "מתאים לבעלי עסקים, עובדים ומשווקים שרוצים לעבוד עם {tool} בעצמם, בקצב שלהם.",
    "אם אתם רוצים להבין את {tool} ולהשתמש בו בעבודה, כאן מתחילים.",
    "הקורס נבנה לאנשים שרוצים תוצאה מעשית עם {tool}, בלי להסתבך במונחים.",
  ],
  who: [
    "השיעור מתאים למי שרוצה ללמוד {tool} בעברית, צעד אחרי צעד, גם בלי רקע טכני.",
    "מתאים לבעלי עסקים, עובדים ומשווקים שרוצים לעבוד עם {tool} בעצמם, בעברית ובקצב שלהם.",
    "אם אתם רוצים להבין את {tool} ולהשתמש בו בעבודה, זה שיעור טוב להתחיל ממנו או להמשיך איתו.",
    "נבנה לאנשים שרוצים תוצאה מעשית עם {tool}, בלי להסתבך במונחים.",
  ],
  free: ["השיעור פתוח לצפייה בחינם.", "אפשר לצפות בשיעור הזה בחינם.", "זה אחד השיעורים החינמיים בקורס.", "השיעור הזה פתוח לכולם, בלי תשלום."],
  paid: ["השיעור זמין במלואו במנוי AI TV ובקורס המלא.", "הצפייה המלאה בשיעור פתוחה למנויי AI TV ולמי שרכש את הקורס.", "את השיעור המלא רואים ב-AI TV או בקורס עצמו.", "השיעור המלא זמין ב-AI TV ובקורס של יעקב צדק."],
  cta: ["לצפייה בשיעור ב-AI TV", "לשיעור המלא אצל יעקב צדק", "צפו בשיעור באתר המקורי", "לשיעור באתר של AI TV"],
  source: ["השיעור המקורי: {link}, בקורס של יעקב צדק ב-AI TV.", "מקור השיעור: {link} ב-AI TV של יעקב צדק.", "הדף הזה מסכם את השיעור {link}. השיעור עצמו נמצא ב-AI TV.", "את השיעור {link} מלמד יעקב צדק ב-AI TV."],
  course: ["על הקורס", "הקורס שהשיעור שייך אליו", "עוד על הקורס {tool}", "הקורס המלא"],
  lessons: ["כל השיעורים בקורס", "רשימת השיעורים", "השיעורים בקורס, לפי הסדר", "מה יש בקורס"],
  cta_c: ["לעמוד הקורס המלא", "לכל פרטי הקורס", "לקורס המלא באתר של יעקב צדק", "לעמוד הקורס והרשמה"],
  author: [
    "את הקורס בנה ומלמד {yaakov}, מומחה AI שמלמד בעברית על מסכים אמיתיים, צעד אחרי צעד, ועבד עם מעל 200 ארגונים בהטמעת AI.",
    "{yaakov}, מומחה AI ומרצה, בנה את הקורס. השיעורים מצולמים על מסכים אמיתיים ובעברית פשוטה.",
    "מאחורי הקורס עומד {yaakov}, מומחה AI שמלווה עסקים וארגונים בהטמעת AI מאז 2021.",
    "המרצה הוא {yaakov}, מומחה AI שהרצה וליווה מעל 200 ארגונים. הכול מוסבר בעברית, על הכלי עצמו.",
  ],
};
const fill = (tpl, vars) => Object.entries(vars || {}).reduce((t, [k, v]) => t.split("{" + k + "}").join(String(v)), tpl);
const pick = (host, key, options) => options[crc32(host + "|" + key) % options.length];

/* ---------- site config ---------- */
export function makeSite({ site, aff, base = "ai-tv", excludeHosts } = {}) {
  const host = hostOf(site);
  let code = String(aff || "").trim();
  const m = code.match(/[?&]aff=([A-Za-z0-9_\-]+)/);
  if (m) code = m[1];
  if (!/^[A-Za-z0-9_\-]+$/.test(code)) code = "";
  const b = String(base || "ai-tv").replace(/^\/+|\/+$/g, "") || "ai-tv";
  const excluded = (excludeHosts || DEFAULT_EXCLUDE_HOSTS).map(hostOf);
  const off = !host ? "missing site" : excluded.includes(host) || excluded.some((h) => host.endsWith("." + h)) ? "excluded host" : !code ? "missing affiliate code" : "";
  return { host, origin: originOf(site), code, base: b, off };
}
export const isExcludedHost = (site, excludeHosts) => {
  const host = hostOf(site);
  return (excludeHosts || DEFAULT_EXCLUDE_HOSTS).map(hostOf).some((h) => host === h || host.endsWith("." + h));
};

const enc = (s) => encodeURIComponent(s).replace(/[!'()*]/g, (c) => "%" + c.charCodeAt(0).toString(16).toUpperCase());
export function pageUrl(S, course = "", lesson = "") {
  let p = "/" + S.base + "/";
  if (course) { p += course + "/"; if (lesson) p += enc(lesson) + "/"; }
  return S.origin + p;
}
/** Original URL + ?aff=<code>, exactly like the plugin (yaa_ls_aff). */
export function affUrl(S, url) {
  if (!url) return "";
  return url + (url.includes("?") ? "&" : "?") + "aff=" + enc(S.code);
}

/* ---------- resolve a path ---------- */
export function resolvePath(feed, S, pathname) {
  let p = String(pathname || "/");
  try { p = decodeURIComponent(p); } catch {}
  p = p.replace(/[?#].*$/, "").replace(/\/index\.html$/, "/");
  const parts = p.split("/").filter(Boolean);
  if (parts[0] !== S.base) return null;
  if (parts.length === 1) return { type: "index" };
  const c = feed.courses.find((x) => x.slug === parts[1]);
  if (!c) return null;
  if (parts.length === 2) return { type: "course", course: c };
  if (parts.length === 3) {
    const i = c.lessons.findIndex((l) => l.slug === parts[2]);
    if (i < 0) return null;
    return { type: "lesson", course: c, lesson: c.lessons[i], i };
  }
  return null;
}

/* ---------- text ---------- */
function w(S, k, key, vars) { return fill(pick(S.host, k + "|" + key, WORDS[k]), vars); }
function crumbs(S, p) {
  const items = [["דף הבית", S.origin + "/"], ["AI TV", p.type === "index" ? "" : pageUrl(S)]];
  if (p.type !== "index") items.push([courseName(p.course), p.type === "course" ? "" : pageUrl(S, p.course.slug)]);
  if (p.type === "lesson") items.push([p.lesson.title, ""]);
  return items;
}
const crumbsHtml = (items) => '<nav class="yaa-ls-crumbs" aria-label="breadcrumbs" style="font-size:14px;margin:0 0 12px">' + items.map(([n, u]) => (u ? '<a href="' + esc(u) + '">' + esc(n) + "</a>" : "<span>" + esc(n) + "</span>")).join(" › ") + "</nav>";
const button = (url, text, primary = true) => '<a class="yaa-ls-btn" href="' + esc(url) + '" style="' + (primary
  ? "display:inline-block;margin:6px 0 6px 10px;padding:12px 22px;border-radius:10px;background:#1d4ed8;color:#fff;font-weight:700;text-decoration:none"
  : "display:inline-block;margin:6px 0 6px 10px;padding:11px 20px;border-radius:10px;border:2px solid #1d4ed8;color:#1d4ed8;font-weight:700;text-decoration:none") + '">' + esc(text) + "</a>";
const YA = '<a href="https://tzedek.me/about">יעקב צדק</a>';
const img = (src, alt, href) => '<p><a href="' + esc(href) + '"><img src="' + esc(src) + '" alt="' + esc(alt) + '" width="1280" height="720" loading="lazy" style="width:100%;height:auto;border-radius:12px"></a></p>';
const authorLine = (S, key) => '<p style="color:#475569">' + fill(esc(w(S, "author", key)), { yaakov: YA }) + "</p>";

function lessonHtml(S, p) {
  const c = p.course, l = p.lesson, i = p.i;
  const key = c.slug + "/" + l.slug, tool = toolOf(c), total = c.lessons.length;
  const min = l.minutes > 0 ? ", " + l.minutes + " דקות" : "";
  const orig = affUrl(S, l.url);
  let h = crumbsHtml(crumbs(S, p));
  h += '<p class="yaa-ls-sub" style="color:#475569;margin:0 0 14px">' + esc(w(S, "sub", key, { n: l.n, total, tool, min })) + "</p>";
  const pic = l.poster || c.cover;
  if (pic) h += img(pic, l.title, orig);
  if (l.summary) h += "<h2>" + esc(w(S, "about", key)) + "</h2><p>" + esc(l.summary) + "</p>";
  h += "<p>" + esc(w(S, "who", key, { tool })) + " " + esc(w(S, l.free ? "free" : "paid", key)) + "</p>";
  h += "<p>" + button(orig, w(S, "cta", key)) + "</p>";
  if (l.learn.length) h += "<h2>" + esc(w(S, "learn", key)) + "</h2><ul>" + l.learn.map((x) => "<li>" + esc(x) + "</li>").join("") + "</ul>";
  if (l.practice.length) h += "<h2>" + esc(w(S, "practice", key)) + "</h2>" + l.practice.map((x) => "<p>" + esc(x) + "</p>").join("");
  if (l.checklist.length) h += "<h3>" + esc(w(S, "check", key)) + "</h3><ul>" + l.checklist.map((x) => "<li>" + esc(x) + "</li>").join("") + "</ul>";
  const link = '<a href="' + esc(orig) + '">' + esc(l.title) + "</a>";
  h += "<p>" + fill(esc(w(S, "source", key)), { link }) + "</p>";
  h += "<h2>" + esc(w(S, "course", key, { tool })) + "</h2>";
  h += "<p>" + esc("זה שיעור " + l.n + " מתוך " + total + " בקורס " + courseName(c) + ".") + (c.description ? " " + esc(clip(c.description, 320)) : "") + "</p>";
  h += '<p><a href="' + esc(pageUrl(S, c.slug)) + '">' + esc("כל השיעורים בקורס " + courseName(c)) + "</a></p>";
  const prev = i > 0 ? c.lessons[i - 1] : null, next = i + 1 < total ? c.lessons[i + 1] : null;
  if (prev || next) {
    h += '<p class="yaa-ls-nav">';
    if (prev) h += '‹ השיעור הקודם: <a href="' + esc(pageUrl(S, c.slug, prev.slug)) + '">' + esc(prev.title) + "</a>";
    if (prev && next) h += "<br>";
    if (next) h += 'השיעור הבא: <a href="' + esc(pageUrl(S, c.slug, next.slug)) + '">' + esc(next.title) + "</a> ›";
    h += "</p>";
  }
  return h + authorLine(S, key);
}

function hoursText(c) {
  if (c.minutes >= 60) {
    const v = Math.round((c.minutes / 60) * 10) / 10;
    const s = c.minutes % 60 ? v.toFixed(1) : String(Math.round(v));
    return ", כ-" + s + (c.kind === "video" ? " שעות צפייה" : " שעות למידה");
  }
  return c.minutes > 0 ? ", " + c.minutes + " דקות" : "";
}

function courseHtml(S, p) {
  const c = p.course, key = c.slug, tool = toolOf(c);
  let h = crumbsHtml(crumbs(S, p));
  h += '<p class="yaa-ls-sub" style="color:#475569">' + esc((c.kind === "video" ? "קורס וידאו" : "קורס אינטראקטיבי") + " ב-AI TV: " + c.lessons.length + " שיעורים" + hoursText(c)) + "</p>";
  const main = c.site || c.tv;
  if (c.cover) h += img(c.cover, c.title, affUrl(S, main));
  if (c.description) h += "<p>" + esc(c.description) + "</p>";
  h += "<p>" + esc(w(S, "who_c", key, { tool })) + "</p><p>";
  if (main) h += button(affUrl(S, main), w(S, "cta_c", key));
  h += "</p><h2>" + esc(w(S, "lessons", key)) + "</h2><ol>";
  for (const l of c.lessons) h += '<li><a href="' + esc(pageUrl(S, c.slug, l.slug)) + '">' + esc(l.title) + "</a>" + (l.minutes > 0 ? esc(" (" + l.minutes + " דק׳)") : "") + (l.free ? " <small>חינם</small>" : "") + "</li>";
  h += "</ol>";
  return h + authorLine(S, key);
}

function indexHtml(S, feed) {
  let h = crumbsHtml(crumbs(S, { type: "index" }));
  h += "<p>" + esc("כאן תמצאו את כל " + feed.courses.length + " הקורסים ואת כל " + feed.total + " השיעורים של AI TV, מרכז הלמידה של מומחה AI יעקב צדק. לכל שיעור יש עמוד עם תקציר, מה לומדים בו וקישור לשיעור המקורי.") + "</p>";
  for (const [kind, label] of [["video", "קורסי וידאו"], ["interactive", "קורסים אינטראקטיביים"]]) {
    const rows = feed.courses.filter((c) => c.kind === kind).map((c) => '<li><a href="' + esc(pageUrl(S, c.slug)) + '">' + esc(courseName(c)) + "</a> " + esc("(" + c.lessons.length + " שיעורים)") + "</li>").join("");
    if (rows) h += "<h2>" + label + "</h2><ul>" + rows + "</ul>";
  }
  return h + "<p>" + button(affUrl(S, "https://tv.tzedek.me/"), "ל-AI TV") + "</p>";
}

/* ---------- titles, descriptions, schema ---------- */
export function pageTitle(p) {
  if (p.type === "index") return "כל הקורסים והשיעורים של AI TV | " + AUTHOR_TAG;
  if (p.type === "course") return "קורס " + courseName(p.course) + " | " + AUTHOR_TAG;
  return p.lesson.title + " | שיעור " + p.lesson.n + " בקורס " + toolOf(p.course);
}
export function pageDesc(p) {
  if (p.type === "index") return "כל הקורסים והשיעורים של AI TV, מרכז הלמידה של מומחה AI יעקב צדק: קורסי וידאו וקורסים אינטראקטיביים בעברית, עם תקציר לכל שיעור.";
  if (p.type === "course") return clip((p.course.description ? p.course.description + " " : "") + p.course.lessons.length + " שיעורים.");
  const l = p.lesson;
  return clip(l.summary || (l.learn.length ? l.learn.slice(0, 4).join(", ") + "." : l.title));
}
const selfUrl = (S, p) => (p.type === "index" ? pageUrl(S) : p.type === "course" ? pageUrl(S, p.course.slug) : pageUrl(S, p.course.slug, p.lesson.slug));
const isoDur = (m) => { m = parseInt(m, 10) || 0; return m > 0 ? "PT" + (m >= 60 ? Math.floor(m / 60) + "H" : "") + (m % 60 ? (m % 60) + "M" : "") : ""; };

export function schema(S, feed, p) {
  const self = selfUrl(S, p);
  const person = { "@type": "Person", "@id": "https://tzedek.me/#person", name: "יעקב צדק", url: "https://tzedek.me/about" };
  const org = { "@type": "Organization", "@id": "https://tzedek.me/#organization", name: "AI TV, יעקב צדק", url: "https://tzedek.me" };
  const cr = crumbs(S, p).map(([n, u], k) => ({ "@type": "ListItem", position: k + 1, name: n, item: u || self }));
  const graph = [
    { "@type": "WebPage", "@id": self + "#webpage", url: self, name: pageTitle(p), description: pageDesc(p), inLanguage: "he", breadcrumb: { "@id": self + "#breadcrumb" } },
    { "@type": "BreadcrumbList", "@id": self + "#breadcrumb", itemListElement: cr },
  ];
  if (p.type !== "index") {
    const c = p.course;
    const course = { "@type": "Course", "@id": pageUrl(S, c.slug) + "#course", name: "קורס " + courseName(c), description: clip(c.description || c.title, 480), url: c.site || c.tv, inLanguage: "he", provider: org, author: person };
    if (c.cover) course.image = c.cover;
    if (p.type === "course") {
      course.numberOfLessons = c.lessons.length;
      course.hasCourseInstance = { "@type": "CourseInstance", courseMode: "online", inLanguage: "he", courseWorkload: isoDur(c.minutes) || "PT1H" };
      graph[0].mainEntity = { "@id": course["@id"] };
      graph.push(course);
    } else {
      const l = p.lesson;
      const thumb = l.poster || c.cover;
      const date = l.date || (feed.builtAt ? feed.builtAt.slice(0, 10) : new Date().toISOString().slice(0, 10));
      const desc = clip(pageDesc(p), 480);
      let node;
      if (l.video && thumb) {
        node = { "@type": "VideoObject", "@id": self + "#video", name: l.title, description: desc, thumbnailUrl: [thumb], uploadDate: date, inLanguage: "he", isAccessibleForFree: !!l.free, url: l.url, author: person, publisher: org, isPartOf: { "@type": "Course", "@id": course["@id"], name: course.name, url: course.url } };
        if (isoDur(l.minutes)) node.duration = isoDur(l.minutes);
        if (l.learn.length) node.keywords = l.learn.slice(0, 8).join(", ");
      } else {
        node = { "@type": "LearningResource", "@id": self + "#lesson", name: l.title, description: desc, learningResourceType: "lesson", inLanguage: "he", isAccessibleForFree: !!l.free, url: l.url, author: person, isPartOf: { "@type": "Course", "@id": course["@id"], name: course.name, url: course.url } };
        if (thumb) node.image = thumb;
        if (isoDur(l.minutes)) node.timeRequired = isoDur(l.minutes);
        if (l.learn.length) node.teaches = l.learn.slice(0, 8);
      }
      graph[0].mainEntity = { "@id": node["@id"] };
      graph.push(node);
    }
  } else {
    graph.push({ "@type": "ItemList", "@id": self + "#list", itemListElement: feed.courses.map((c, k) => ({ "@type": "ListItem", position: k + 1, url: pageUrl(S, c.slug), name: courseName(c) })) });
  }
  return { "@context": "https://schema.org", "@graph": graph };
}

/* ---------- public API ---------- */
/**
 * Build one page. Returns null when the path is not an AI TV page, or { off } when the site must not show them.
 * Result: { type, status, title, description, canonical, h1, jsonLd, bodyHtml, headHtml, html }
 */
export function renderPage(feed, S, pathname) {
  if (S.off) return { off: S.off, status: 404 };
  const p = resolvePath(feed, S, pathname);
  if (!p) return null;
  const canonical = selfUrl(S, p);
  const h1 = p.type === "index" ? "כל הקורסים והשיעורים של AI TV" : p.type === "course" ? "קורס " + courseName(p.course) : p.lesson.title;
  const inner = p.type === "lesson" ? lessonHtml(S, p) : p.type === "course" ? courseHtml(S, p) : indexHtml(S, feed);
  const bodyHtml = '<div class="yaa-ls" dir="rtl" style="max-width:860px;margin:0 auto;direction:rtl;text-align:right;line-height:1.7"><h1>' + esc(h1) + "</h1>" + inner + "</div>";
  const jsonLd = schema(S, feed, p);
  const title = pageTitle(p), description = pageDesc(p);
  const image = p.type === "lesson" ? p.lesson.poster || p.course.cover : p.type === "course" ? p.course.cover : "";
  const headHtml = [
    "<title>" + esc(title) + "</title>",
    '<meta name="description" content="' + esc(description) + '">',
    '<meta name="robots" content="index,follow,max-image-preview:large">',
    '<link rel="canonical" href="' + esc(canonical) + '">',
    '<meta property="og:type" content="' + (p.type === "lesson" ? "article" : "website") + '">',
    '<meta property="og:title" content="' + esc(title) + '">',
    '<meta property="og:description" content="' + esc(description) + '">',
    '<meta property="og:url" content="' + esc(canonical) + '">',
    '<meta property="og:locale" content="he_IL">',
    image ? '<meta property="og:image" content="' + esc(image) + '">' : "",
    '<script type="application/ld+json">' + JSON.stringify(jsonLd).replace(/</g, "\\u003c") + "<\/script>",
  ].filter(Boolean).join("\n");
  return { type: p.type, status: 200, title, description, canonical, h1, jsonLd, bodyHtml, headHtml };
}

/** Full standalone HTML document (static hosting, server routes, backend functions). */
export function renderDocument(feed, S, pathname, { footerHtml = "" } = {}) {
  const r = renderPage(feed, S, pathname);
  if (!r || r.off) return null;
  return '<!DOCTYPE html>\n<html lang="he" dir="rtl">\n<head>\n<meta charset="utf-8">\n<meta name="viewport" content="width=device-width,initial-scale=1">\n' + r.headHtml +
    "\n<style>body{margin:0;font-family:Heebo,Arial,sans-serif;color:#0f172a;background:#fff}.yaa-ls{padding:24px 16px}.yaa-ls a{color:#1d4ed8}.yaa-ls li{margin:4px 0}</style>\n</head>\n<body>\n" +
    r.bodyHtml + footerHtml + "\n</body>\n</html>\n";
}

/** Every page URL of the site (index, courses, lessons). */
export function allPaths(feed, S) {
  const out = ["/" + S.base + "/"];
  for (const c of feed.courses) { out.push("/" + S.base + "/" + c.slug + "/"); for (const l of c.lessons) out.push("/" + S.base + "/" + c.slug + "/" + enc(l.slug) + "/"); }
  return out;
}

export function sitemapXml(feed, S) {
  if (S.off) return "";
  const day = (feed.builtAt || new Date().toISOString()).slice(0, 10);
  const rows = [[pageUrl(S), day]];
  for (const c of feed.courses) {
    rows.push([pageUrl(S, c.slug), day]);
    for (const l of c.lessons) rows.push([pageUrl(S, c.slug, l.slug), l.date ? l.date.slice(0, 10) : day]);
  }
  return '<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n' + rows.map(([u, d]) => "<url><loc>" + esc(u) + "</loc><lastmod>" + esc(d) + "</lastmod></url>").join("\n") + "\n</urlset>\n";
}
