// Tests for docs/ai-builders. Run: node docs/ai-builders/test-ai-builders.mjs [feed.json]
// Without a file it uses the local feed copy if present, else downloads the feed.
import fs from "node:fs";
import path from "node:path";
import os from "node:os";
import { execFileSync } from "node:child_process";
import { fileURLToPath } from "node:url";
import * as C from "./aitv-pages-core.mjs";
import { handleAitv } from "./aitv-pages-server.mjs";

const here = path.dirname(fileURLToPath(import.meta.url));
let pass = 0, fail = 0;
const ok = (cond, name) => { if (cond) { pass++; console.log("ok   " + name); } else { fail++; console.log("FAIL " + name); } };

let raw;
const arg = process.argv[2];
if (arg) raw = fs.readFileSync(arg, "utf8");
else {
  try { raw = await (await fetch(C.FEED_URL)).text(); JSON.parse(raw); } catch { raw = null; }
  if (!raw || !raw.includes('"courses"')) { console.log("feed not available, skipping"); process.exit(0); }
}
const feed = C.parseFeed(raw);
ok(feed && feed.courses.length >= 3 && feed.total >= 30, "feed parses: " + feed.courses.length + " courses, " + feed.total + " lessons");
ok(C.crc32("abc") === 891568578 && C.crc32("example.com|about|claude-code-video-course/what-is-claude-code") === 2814730685, "crc32 equals PHP crc32");

const A = C.makeSite({ site: "https://www.site-a.co.il", aff: "CODEA", excludeHosts: feed.excludeHosts });
const B = C.makeSite({ site: "https://site-b.co.il", aff: "https://tzedek.me/?aff=CODEB", excludeHosts: feed.excludeHosts });
ok(A.host === "site-a.co.il" && B.code === "CODEB", "host without www, code read from a pasted link");

const c0 = feed.courses.find((c) => c.kind === "video") || feed.courses[0];
const l0 = c0.lessons[0];
const p = "/ai-tv/" + c0.slug + "/" + l0.slug + "/";
const ra = C.renderPage(feed, A, p), rb = C.renderPage(feed, B, p);
ok(ra && ra.status === 200 && ra.type === "lesson", "lesson page renders");
ok(ra.bodyHtml !== rb.bodyHtml, "two sites word the same lesson differently");
ok(ra.bodyHtml.includes(l0.url + "?aff=CODEA"), "follow link to the original lesson with ?aff=CODE");
ok(!/rel="[^"]*(nofollow|sponsored|ugc)/.test(ra.bodyHtml), "no nofollow / sponsored / ugc");
const types = ra.jsonLd["@graph"].map((n) => n["@type"]);
ok(types.includes("BreadcrumbList") && (l0.video ? types.includes("VideoObject") || types.includes("LearningResource") : types.includes("LearningResource")), "JSON-LD BreadcrumbList + " + types.join(","));
ok(ra.canonical === "https://www.site-a.co.il" + p, "self canonical");
const rc = C.renderPage(feed, A, "/ai-tv/" + c0.slug + "/");
ok(rc.type === "course" && rc.bodyHtml.includes((c0.site || c0.tv) + "?aff=CODEA"), "course page links to the main course page with ?aff=");
ok(C.renderPage(feed, A, "/ai-tv/no-such-course/") === null, "unknown page is null (404)");
ok(C.renderPage(feed, A, "/ai-tv") .type === "index", "index without trailing slash");
const X = C.makeSite({ site: "https://aibox.co.il", aff: "CODE", excludeHosts: feed.excludeHosts });
ok(X.off === "excluded host" && C.renderPage(feed, X, "/ai-tv/").off, "aibox.co.il gets no pages");
ok(C.makeSite({ site: "https://site-a.co.il", aff: "" }).off === "missing affiliate code", "no code, no pages");
const all = [];
for (const c of feed.courses) { all.push(C.renderDocument(feed, A, "/ai-tv/" + c.slug + "/")); for (const l of c.lessons) all.push(C.renderDocument(feed, A, "/ai-tv/" + c.slug + "/" + l.slug + "/")); }
ok(all.length === feed.courses.length + feed.total && all.every(Boolean), "every course and lesson renders (" + all.length + ")");
ok(!all.some((h) => /[\u2013\u2014]/.test(h)), "no en dash or em dash in any page");
ok(!all.some((h) => /nofollow/.test(h)), "no nofollow in any page");
const sm = C.sitemapXml(feed, A);
ok((sm.match(/<loc>/g) || []).length === 1 + feed.courses.length + feed.total, "sitemap lists every page");

// static generator
const tmp = fs.mkdtempSync(path.join(os.tmpdir(), "aitv-"));
const feedFile = path.join(tmp, "feed.json"); fs.writeFileSync(feedFile, raw);
const out = path.join(tmp, "public");
execFileSync(process.execPath, [path.join(here, "generate-ai-tv-pages.mjs"), "--site", "https://site-a.co.il", "--aff", "CODEA", "--out", out, "--feed", feedFile]);
const count = (d) => fs.readdirSync(d, { withFileTypes: true }).reduce((n, e) => n + (e.isDirectory() ? count(path.join(d, e.name)) : e.name === "index.html" ? 1 : 0), 0);
ok(count(path.join(out, "ai-tv")) === 1 + feed.courses.length + feed.total, "generator writes every page");
ok(fs.readFileSync(path.join(out, "robots.txt"), "utf8").includes("Sitemap: https://site-a.co.il/ai-tv-sitemap.xml"), "robots.txt points to the sitemap");
let refused = false;
try { execFileSync(process.execPath, [path.join(here, "generate-ai-tv-pages.mjs"), "--site", "https://aibox.co.il", "--aff", "CODEA", "--out", path.join(tmp, "x"), "--feed", feedFile], { stdio: "pipe" }); } catch (e) { refused = e.status === 3; }
ok(refused && !fs.existsSync(path.join(tmp, "x")), "generator refuses aibox.co.il");

// server handler
const s1 = await handleAitv(new Request("https://site-a.co.il" + p.slice(0, -1)), { aff: "CODEA", feed });
ok(s1 && s1.status === 200 && (await s1.text()).includes("application/ld+json"), "server handler returns full HTML");
const s2 = await handleAitv(new Request("https://site-a.co.il/ai-tv/no-such/"), { aff: "CODEA", feed });
ok(s2 && s2.status === 404, "server handler 404 for unknown page");
const s3 = await handleAitv(new Request("https://site-a.co.il/about"), { aff: "CODEA", feed });
ok(s3 === null, "server handler ignores other paths");
const s4 = await handleAitv(new Request("https://aibox.co.il/ai-tv/"), { aff: "CODEA", feed });
ok(s4 && s4.status === 404, "server handler refuses aibox.co.il");
fs.rmSync(tmp, { recursive: true, force: true });
console.log(pass + " passed, " + fail + " failed");
process.exit(fail ? 1 : 0);
