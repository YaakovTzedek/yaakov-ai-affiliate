#!/usr/bin/env node
// Static generator: writes /ai-tv/, /ai-tv/<course>/, /ai-tv/<course>/<lesson>/ as real HTML files,
// plus ai-tv-sitemap.xml. For builders/hosts that serve files from a public folder (Vite public/, Next.js public/,
// plain static hosting, Claude-built static sites). Run at build time, and again when new lessons are added.
//
//   node generate-ai-tv-pages.mjs --site https://example.co.il --aff CODE [--out public] [--base ai-tv] [--feed file.json]
//
// Never runs for aibox.co.il (excludeHosts in the feed).
import fs from "node:fs";
import path from "node:path";
import { parseFeed, fetchFeed, makeSite, renderDocument, sitemapXml, allPaths, isExcludedHost } from "./aitv-pages-core.mjs";

const args = {};
for (let i = 2; i < process.argv.length; i++) {
  const a = process.argv[i];
  if (a.startsWith("--")) { const k = a.slice(2); const v = process.argv[i + 1] && !process.argv[i + 1].startsWith("--") ? process.argv[++i] : "1"; args[k] = v; }
}
if (!args.site || !args.aff) {
  console.error("usage: node generate-ai-tv-pages.mjs --site https://example.co.il --aff CODE [--out public] [--base ai-tv] [--feed file.json]");
  process.exit(2);
}
if (isExcludedHost(args.site)) {
  console.error("This site (" + args.site + ") must not get AI TV lesson pages. Nothing written.");
  process.exit(3);
}
const out = path.resolve(args.out || "public");
const feed = args.feed ? parseFeed(fs.readFileSync(args.feed, "utf8")) : await fetchFeed();
if (!feed || feed.courses.length < 3) { console.error("feed unavailable or invalid; nothing written (old pages kept)."); process.exit(4); }
const S = makeSite({ site: args.site, aff: args.aff, base: args.base || "ai-tv", excludeHosts: feed.excludeHosts });
if (S.off) { console.error("Not generated: " + S.off); process.exit(3); }

const footer = '<footer dir="rtl" style="text-align:center;font:14px Heebo,Arial,sans-serif;margin:24px 0"><a href="/">' + "חזרה לדף הבית" + '</a> · <a href="/' + S.base + '/">' + "כל הקורסים והשיעורים של AI TV" + "</a></footer>";
let n = 0;
for (const p of allPaths(feed, S)) {
  const html = renderDocument(feed, S, p, { footerHtml: footer });
  const dir = path.join(out, decodeURIComponent(p));
  fs.mkdirSync(dir, { recursive: true });
  fs.writeFileSync(path.join(dir, "index.html"), html);
  n++;
}
fs.writeFileSync(path.join(out, S.base + "-sitemap.xml"), sitemapXml(feed, S));

// Keep the site's own sitemap pointing at the AI TV sitemap is the builder's job; write a ready sitemap index snippet.
const robotsPath = path.join(out, "robots.txt");
const line = "Sitemap: " + S.origin + "/" + S.base + "-sitemap.xml";
if (fs.existsSync(robotsPath)) {
  const r = fs.readFileSync(robotsPath, "utf8");
  if (!r.includes(line)) fs.writeFileSync(robotsPath, r.replace(/\s*$/, "\n") + line + "\n");
} else {
  fs.writeFileSync(robotsPath, "User-agent: *\nAllow: /\n\n" + line + "\n");
}
console.log("wrote " + n + " pages under " + path.join(out, S.base) + " and " + S.base + "-sitemap.xml for " + S.host);
