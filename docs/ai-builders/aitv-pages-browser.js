// Browser helper for AI TV lesson pages on single-page apps (Base44, Lovable, Bolt, v0...).
// Loads the shared core from the same folder, renders the page for the current path, sets title, description,
// canonical and JSON-LD, and re-renders on client-side navigation.
//
//   <div id="aitv-pages"></div>
//   <script type="module" src="/aitv-pages-browser.js" data-aff="CODE"></script>
//
// Visitor fallback only: crawlers that do not run JavaScript see nothing here. Prefer static files or server routes.
import { fetchFeed, makeSite, renderPage, pageUrl } from "./aitv-pages-core.mjs";

const script = document.currentScript || document.querySelector('script[src*="aitv-pages-browser"]');
const cfg = {
  aff: script?.dataset.aff || "",
  site: script?.dataset.site || location.origin,
  base: script?.dataset.base || "ai-tv",
  target: script?.dataset.target || "#aitv-pages",
};

let feedPromise = null;
function loadFeed() {
  if (feedPromise) return feedPromise;
  feedPromise = (async () => {
    const f = await fetchFeed();
    return f;
  })();
  return feedPromise;
}

function setHead(r) {
  document.title = r.title;
  const put = (sel, create, attr, value) => { let el = document.head.querySelector(sel); if (!el) { el = create(); document.head.appendChild(el); } el.setAttribute(attr, value); };
  put('meta[name="description"]', () => Object.assign(document.createElement("meta"), { name: "description" }), "content", r.description);
  put('link[rel="canonical"]', () => Object.assign(document.createElement("link"), { rel: "canonical" }), "href", r.canonical);
  put('meta[name="robots"]', () => Object.assign(document.createElement("meta"), { name: "robots" }), "content", "index,follow");
  document.head.querySelectorAll('script[data-aitv-ld]').forEach((e) => e.remove());
  const ld = document.createElement("script");
  ld.type = "application/ld+json";
  ld.dataset.aitvLd = "1";
  ld.textContent = JSON.stringify(r.jsonLd);
  document.head.appendChild(ld);
}

export async function renderAitv(pathname = location.pathname) {
  const el = document.querySelector(cfg.target);
  if (!el) return false;
  const feed = await loadFeed();
  const S = makeSite({ site: cfg.site, aff: cfg.aff, base: cfg.base, excludeHosts: feed.excludeHosts });
  const r = renderPage(feed, S, pathname.endsWith("/") ? pathname : pathname + "/");
  if (!r || r.off) { el.innerHTML = '<p dir="rtl">העמוד לא נמצא. <a href="' + pageUrl(S) + '">כל הקורסים והשיעורים של AI TV</a></p>'; return false; }
  el.innerHTML = r.bodyHtml;
  setHead(r);
  return true;
}

function isAitvPath(p) { return p === "/" + cfg.base || p.startsWith("/" + cfg.base + "/"); }
function maybe() { if (isAitvPath(location.pathname)) renderAitv().catch((e) => console.warn("AI TV pages:", e)); }

for (const m of ["pushState", "replaceState"]) {
  const orig = history[m];
  history[m] = function () { const ret = orig.apply(this, arguments); queueMicrotask(maybe); return ret; };
}
window.addEventListener("popstate", maybe);
if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", maybe); else maybe();
