=== Yaakov AI Affiliate ===
Contributors: yaakovtzedek
Tags: affiliate, banners, popup, courses, hebrew
Requires at least: 5.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.6.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shows promotions for Yaakov Tzedek's Hebrew AI video courses (tzedek.me) on your site, with your personal affiliate code. Simple Hebrew settings page.

== Description ==

התוסף מציג באתר שלכם פרסומות לקורסי הווידאו של יעקב צדק עם קוד השותף האישי שלכם, ויוצר את עמודי הקורסים.

* קוד שותף: כל עוד השדה ריק, לא מוצג כלום באתר.
* כמות: מעט / בינוני / הרבה / מקסימום.
* סוגים: חלון קופץ, סרגל תחתון, באנר בתוך המאמר, באנר צף בצד, קוביות קורסים (או אוטומטי לפי הכמות).
* מתג הפעלה וכיבוי כללי.
* שיעור לדוגמה באמצע הכתבות (1.5.0): שיעור חינמי מהקורס הכי קרוב לנושא הפוסט, וכפתור "המשך ללמוד" לדף הקורס עם קוד השותף. מצבים: אוטומטי (ברירת מחדל), תמיד, כבוי. מיקום: אחרי פסקה 2-6. קורס קבוע או אוטומטי.
* עמוד לכל קורס ולכל שיעור ב-AI TV (1.6.0): בכתובת /ai-tv/ נוצרים עמודים לכל הקורסים והשיעורים של AI TV, לכל שיעור תקציר משלו, מה לומדים בו, תרגול, סכמת VideoObject ומפת אתר משלו (/ai-tv-sitemap.xml). כל עמוד מקשר בקישור follow רגיל עם קוד השותף לשיעור המקורי. לא נוצרים פוסטים במסד הנתונים, והרשימה מתעדכנת פעם ביום.
* כפתור "צור עמודי קורסים": יוצר עמוד אינדקס בכתובת /video-courses/ ועמוד לכל קורס. הרשימה מתעדכנת מ-tzedek.me כל יום, כולל קורסים חדשים וקורסים בהרשמה מוקדמת. יוצר רק עמודים חסרים, לא מוחק ולא משנה שום דבר קיים.

Technical notes:

* The script is bundled. External requests: the public course list https://tzedek.me/api/affiliate/courses (from the visitor's browser, no cookies, cached 30 minutes; the daily page sync reads it server side) and the optional lecturer photo from tzedek.me. It uses Shadow DOM with the `tzp-` prefix, and never runs twice on a page (guard: `data-tzp-loaded` on the html element).
* Affiliate links are normal follow links (rel="noopener") that carry your affiliate code, and each link is labelled "affiliate link" next to it. The plugin never adds noindex or nofollow anywhere.
* Kill switch for one browser: add `?tzp=off` to any URL (`?tzp=on` to undo).
* Lesson pages (1.6.0): once a day (WP-Cron) the plugin reads the public lesson catalog https://tzedek.me/api/affiliate/lessons (fallback copies of the same file: raw.githubusercontent.com/YaakovTzedek/yaakov-ai-affiliate/feed/lessons.json and cdn.jsdelivr.net). It sends nothing but a normal request with the plugin version and site address in the user agent. Pages are virtual (rewrite rules), nothing is written to the posts table. Turn off in the settings, or with define( 'YAA_LESSONS_OFF', true ) in wp-config.php.
* Uninstalling removes the plugin settings only. Created pages are kept.

== Installation ==

1. Plugins > Add New > Upload Plugin > choose the zip > Install Now > Activate.
2. Open "Yaakov AI Affiliate" in the admin menu, enter your affiliate code, choose the amount, Save.
3. Done. The course pages are created automatically on the first save (can be turned off).

If an older WPCode snippet named "Tzedek Affiliate Promo" is still active, the two never show ads together (only one runs). Deactivate the old snippet so the settings of this plugin are the ones used.

Sample lesson card and tzedek.me (external service): on single blog posts, when the card is not turned off, the plugin calls https://tzedek.me/api/sample-lesson (server side, cached 6 hours per post) with the post's title, categories, tags, the first 400 characters of its text, its address path, the site's host name and your affiliate code, to pick a matching free lesson. The visitor's browser loads the lesson poster and, only after pressing play, the video from media.tzedek.me, and sends anonymous counts (card on screen, play, click: no cookies, no personal data) to https://tzedek.me/api/sample-lesson/event. Terms: https://tzedek.me/affiliate/terms. Privacy: https://tzedek.me/privacy.

== Changelog ==

= 1.6.2 =
* Lesson pages never disappear because of a partial catalog: a feed with much fewer courses or lessons than the saved list is not stored (the backup copy is tried instead), and after the update a site that saved a partial list gets the full list back. The "refresh now" button still stores any valid feed. Bundled catalog updated (158 courses, 3,353 lessons).

= 1.6.1 =
* Lesson pages under /ai-tv/ now work right after the update: the catalog copy ships inside the plugin, a stale catalog is refreshed in the background, and the /ai-tv/ addresses are recognised even when the saved rewrite rules do not have them yet. Adds a status comment in the page source.

= 1.6.0 =
* A page for every AI TV course and lesson (about 158 courses and 3,300 lessons) under /ai-tv/, each with its own text, VideoObject or LearningResource schema, breadcrumbs, and a follow link with your affiliate code to the original lesson. Own sitemap /ai-tv-sitemap.xml, added to robots.txt and to the Yoast / Rank Math sitemap index.
* The catalog is read once a day with a longer timeout and a browser user agent, with two fallback copies (GitHub, jsDelivr) for hosts that cannot reach tzedek.me.
* Wording differs per site, so the same lesson is not described with the same sentences on every site.

= 1.5.5 =
* Pre-sale courses (Meta Muse) in the course grid link straight to the course page on tzedek.me with your affiliate code, so the visitor never lands on a page your site has not created yet.

= 1.5.4 =
* All courses, always current: the bundled promo script (2.2) reads the public course list from tzedek.me (https://tzedek.me/api/affiliate/courses) instead of a fixed list of 14. Every promo type, the course grid, the /video-courses/ index and the course pages show every live course and pre-sale courses (marked "בהרשמה מוקדמת"). The course count in the index header comes from the list. Free lessons: each course's real number, neutral wording in general headers.
* If tzedek.me does not answer within 3 seconds: the last list from the visit, else the built-in list. Nothing breaks.
* Daily page sync reads the same list (fallback: the JSON-LD on /video-courses), so pre-sale courses get a page too. Pages the plugin added for new courses now render through the script (full course page); the old static block stays inside noscript. Pages edited by hand are never touched.

= 1.5.3 =
* Fix: when the site's server cannot reach tzedek.me for the sample lesson (WordPress error http_request_failed, for example a request that takes longer than the 3 second limit), the visitor's browser asks tzedek.me for the lesson and the card script places it after the same paragraph. Nothing changes when the server gets the lesson itself, and no browser request is made when tzedek.me answered that there is no card.

= 1.5.2 =
* Fix: the fallback sample lesson card (the template placed by the card script) is now printed even if an earlier content rendering in the same request already inserted the card and that output was later dropped by the page builder. The script adds it only when the page has no card, so there is never a duplicate.
* Diagnostics: when no card can be shown, the reason (connection error, HTTP status, or the answer from tzedek.me) is saved, shown on the plugin settings page, and printed as an HTML comment <!-- yaa-sl: none (reason) --> on single posts. The comment never contains the affiliate code.

= 1.5.1 =
* Fix: the sample lesson card now also appears on sites built with a page builder (Elementor single-post templates, block themes, Divi), where the post body is rendered outside the main loop. It is added once per page, never in excerpts or in the page head, and not in builder editor screens.
* If the server still cannot place the card, a small script puts it after the article's third paragraph (the position you chose). The link stays a plain follow link with your affiliate code.

= 1.5.0 =
* New: sample lesson card in the middle of blog posts (after paragraph 3 by default): a free lesson of the closest course and a "המשך ללמוד" follow link to the course page with your affiliate code. Settings: mode (auto / on / off), position, fixed course or automatic. Measured on tzedek.me (impressions, plays, clicks, purchases, commission) and shown in your partner panel.
* The post content in the database is never changed; the card is added when the page is displayed.
* The one-time 1.3.0 link migration now skips pages the site owner edited.


= 1.0.0 =
* First release (based on promo.js v2.1).
