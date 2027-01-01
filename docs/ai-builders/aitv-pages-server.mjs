// Server-side handler for builders that can run server code: Next.js route handlers, TanStack Start server routes
// (newer Lovable apps), Base44 backend functions, Cloudflare Pages Functions, Netlify/Vercel functions, Deno, Bun.
// Returns a full HTML document for /ai-tv/... so crawlers get the content without running JavaScript.
//
//   import { handleAitv } from "./aitv-pages-server.mjs";
//   const res = await handleAitv(request, { site: "https://example.co.il", aff: "CODE" });
//   if (res) return res;            // it was an AI TV page (or its sitemap)
//
// The catalog is kept in memory for a day per server instance, so tzedek.me is asked at most about once a day.
import { fetchFeed, makeSite, renderDocument, sitemapXml, pageUrl } from "./aitv-pages-core.mjs";

let cache = { at: 0, feed: null, pending: null };
const DAY = 86400000;

export async function getFeed(opts = {}) {
  if (opts.feed) return opts.feed;
  if (cache.feed && Date.now() - cache.at < DAY) return cache.feed;
  if (!cache.pending) {
    cache.pending = fetchFeed({ fetchImpl: opts.fetchImpl })
      .then((f) => { cache = { at: Date.now(), feed: f, pending: null }; return f; })
      .catch((e) => { cache.pending = null; if (cache.feed) return cache.feed; throw e; });
  }
  return cache.pending;
}

const htmlHeaders = (extra = {}) => ({ "content-type": "text/html; charset=utf-8", "cache-control": "public, max-age=300, s-maxage=86400, stale-while-revalidate=604800", ...extra });

/** request: Request or { url }. Returns a Response, or null when the path is not an AI TV page. */
export async function handleAitv(request, opts) {
  const url = new URL(typeof request === "string" ? request : request.url);
  let feed;
  try { feed = await getFeed(opts); } catch { return null; }
  const S = makeSite({ site: opts.site || url.origin, aff: opts.aff, base: opts.base || "ai-tv", excludeHosts: feed.excludeHosts });
  const p = url.pathname;
  const isSitemap = p === "/" + S.base + "-sitemap.xml";
  const isPage = p === "/" + S.base || p.startsWith("/" + S.base + "/");
  if (!isSitemap && !isPage) return null;
  if (S.off) return new Response("Not found", { status: 404, headers: { "content-type": "text/plain; charset=utf-8", "x-robots-tag": "noindex" } });
  if (isSitemap) return new Response(sitemapXml(feed, S), { headers: { "content-type": "application/xml; charset=utf-8", "cache-control": "public, max-age=3600, s-maxage=86400" } });
  const withSlash = p.endsWith("/") ? p : p + "/";
  const doc = renderDocument(feed, S, withSlash);
  if (!doc) return new Response('<!DOCTYPE html><html lang="he" dir="rtl"><head><meta charset="utf-8"><meta name="robots" content="noindex"><title>העמוד לא נמצא</title></head><body><p>העמוד לא נמצא. <a href="' + pageUrl(S) + '">כל הקורסים והשיעורים של AI TV</a></p></body></html>', { status: 404, headers: htmlHeaders({ "cache-control": "no-store" }) });
  return new Response(doc, { headers: htmlHeaders() });
}
