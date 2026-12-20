/*!
 * Tzedek Affiliate Promo v2.2.1
 * קידום קורסי הווידאו של יעקב צדק (https://tzedek.me/video-courses) עם קישור השותפים שלכם.
 * קובץ אחד, בלי תלויות, בלי jQuery. קריאת רשת אחת: רשימת הקורסים העדכנית מ-https://tzedek.me/api/affiliate/courses
 * (נשמרת ל-30 דקות בדפדפן; אם אין תשובה תוך 3 שניות משתמשים ברשימה המובנית למטה), ותמונת המרצה (אופציונלי).
 * כל העיצוב בתוך Shadow DOM עם קידומת tzp-, אין משתנים גלובליים.
 * עוצמה (INTENSITY) וסוגי פרסומות נבחרים ב-CONFIG, ראו README. מחולל הגדרות: configurator.html
 * כיבוי מיידי: הוסיפו ?tzp=off לכתובת כלשהי באתר (מכבה בדפדפן הזה), או DISABLED: true למטה.
 */
(function () {
  'use strict';
  try {

    /* =====================================================================
     * הגדרות (CONFIG): כאן עורכים. רק AFF_CODE חובה.
     * ===================================================================== */
    var CONFIG = {
      // *** חובה: קוד השותף שלכם (הערך של ?aff= בקישור האישי). לדוגמה: 'ofir'
      // אם לא משנים, הסקריפט לא מציג כלום (בטיחות).
      AFF_CODE: 'YOUR_CODE',

      // אפשר במקום קוד להדביק את הקישור האישי המלא, למשל
      // 'https://tzedek.me/video-courses?aff=ofir'. הקוד נקרא ממנו.
      AFF_LINK: '',

      // שם הפרמטר בקישור. לפי עמוד התוכנית (tzedek.me/affiliate) זה aff.
      AFF_PARAM: 'aff',

      // מתג כיבוי כללי
      DISABLED: false,

      // ===== עוצמה: 'low' | 'medium' | 'high' | 'max' =====
      // קובעת ברירות מחדל לכל ההגדרות למטה. 'medium' = ההתנהגות של גרסה 1.0 (בלי שינוי).
      // כל הגדרה שמוגדרת כאן במפורש (ולא null) גוברת על העוצמה. null = לפי העוצמה.
      INTENSITY: 'medium',

      // ===== פופאפ (תזמון + כוונת יציאה) =====
      POPUP: null,                  // פופאפ מתוזמן (true/false)
      POPUP_DELAY_SEC: null,        // הצגה אחרי X שניות באתר
      EXIT_INTENT: null,            // במחשב: פופאפ גם כשהעכבר יוצא מהחלון למעלה
      POPUP_EXIT_INTENT: null,      // שם ישן של EXIT_INTENT (עדיין נתמך)
      POPUP_EXIT_MIN_SEC: 10,       // כוונת יציאה פעילה רק אחרי X שניות
      POPUP_EVERY_DAYS: null,       // פופאפ מופיע בביקור (session) חדש לכל היותר פעם ב-N ימים לכל מבקר
      MAX_POPUPS_PER_SESSION: null, // תקרה: פופאפים בביקור אחד (נחתך ל-2 לכל היותר, בכל העוצמות ברירת המחדל 1)
      CTA_COOLDOWN_DAYS: 30,        // אחרי לחיצה על הקישור: לא מציגים שוב N ימים

      // ===== באנר דביק (צף בתחתית המסך, לא דוחף תוכן) =====
      STICKY_BAR: null,
      BAR_POSITION: 'bottom',       // 'bottom' או 'top'
      BAR_DELAY_SEC: null,
      BAR_EVERY_DAYS: null,         // אחרי סגירה: חוזר רק אחרי N ימים (לפחות חצי יום)
      BAR_BOTTOM_OFFSET_PX: null,   // הרמה בסיסית מתחתית המסך (פיקסלים). null = אוטומטי: הבאנר הדביק והכרטיס הצף מתרוממים לבד מעל כפתורים צפים (וואטסאפ, נגישות, באק-טו-טופ). מספר = הרמה קבועה (ועדיין מתרוממים אם יש חפיפה)
      AVOID_FLOATING_WIDGETS: true, // false = לא לבדוק חפיפה עם כפתורים צפים של האתר

      // ===== באנרים בתוך מאמרים =====
      INLINE_AFTER_ARTICLE: null,   // באנר בסוף המאמר (שם ישן: AUTO_INLINE)
      AUTO_INLINE: null,
      INLINE_AFTER_PARAGRAPH: 0,    // 0 = בסוף התוכן. מספר = אחרי הפסקה ה-N
      INLINE_MID_ARTICLE: null,     // באנרים באמצע המאמר (אחרי פסקה N)
      INLINE_MID_COUNT: null,       // כמה באנרים באמצע המאמר (עד 3)
      INLINE_MID_AFTER_PARAGRAPH: null, // אחרי איזו פסקה הראשון (מינימום 2)
      INLINE_MID_EVERY_PARAGRAPHS: 4,   // מרווח בפסקאות בין באנרים באמצע (מינימום 3)
      GRID_AUTO_INSERT: null,       // להוסיף אוטומטית בסוף מאמרים את כל הקורסים (כמו data-tzedek-promo="grid")
      INLINE_MARGIN_PX: 28,         // מרווח חיצוני מעל ומתחת לכל באנר/רשת בתוך הדף (20-80). בנוסף יש ריפוד של 4px ובדיקה שהבאנר לא נוגע בפוטר/בקטע שאחריו
      INLINE_SELECTORS: [           // איפה מחפשים את גוף המאמר (לפי הסדר)
        '.entry-content', '.post-content', '.elementor-widget-theme-post-content',
        '.single-content', '.td-post-content', 'article .content', 'main article', 'article'
      ],

      // ===== כרטיס צף בפינה (slide-in), במחשב בלבד =====
      SIDE_FLOAT: null,
      SIDE_FLOAT_POSITION: 'right', // 'right' או 'left'
      SIDE_FLOAT_DELAY_SEC: null,
      SIDE_FLOAT_EVERY_DAYS: null,  // אחרי סגירה: חוזר אחרי N ימים (לפחות יום)

      // ===== איזה קורס מוצג =====
      BANNER_MODE: 'auto',          // 'auto' = לפי הקשר הדף ואז מסתובב | 'rotate' = תמיד מסתובב | 'course' = קורס קבוע (FIXED_COURSE)
      FIXED_COURSE: '',             // מזהה קורס, למשל 'claude-code' (עם BANNER_MODE: 'course')
      ROTATE_COURSES: [],           // רשימת מזהי קורסים לסיבוב. ריק = הקורסים הפופולריים

      // ===== תקרה כללית =====
      MAX_BANNERS_PER_PAGE: null,   // סה"כ באנרים אוטומטיים בעמוד אחד (עד 6). לא כולל מיכלים שהוספתם ידנית

      // ===== עמודי קורסים באתר שלכם =====
      COURSE_PAGES: true,           // עמוד לכל קורס + עמוד אינדקס, על הדומיין שלכם
      COURSES_BASE: '/courses',     // נתיב בסיס: /courses = אינדקס, /courses/claude-code = עמוד קורס
      COURSE_PAGES_VIRTUAL: true,   // אם הכתובת לא קיימת (404) ותואמת לנתיב: מציג את העמוד בלי ליצור כלום בוורדפרס
      VIRTUAL_SELECTORS: ['#primary', 'main', '#content', '.site-main', '.content-area', '[role="main"]'],

      // קישור לקורס ספציפי או לקטלוג: 'course' (עמוד הקורס המומלץ) או 'catalog'
      LINK_TARGET: 'course',
      LINK_NEW_TAB: true,

      // תמונת המרצה (קובץ קטן מ-tzedek.me). false = בלי תמונות חיצוניות בכלל
      SHOW_IMAGE: true,

      // דפים לדלג עליהם בנוסף לברירת המחדל (חלקי כתובת, באותיות קטנות)
      SKIP_PATHS: [],
      HIDE_FOR_LOGGED_IN: false,    // true = לא להציג למחוברים לוורדפרס (body.logged-in)

      // רשימת הקורסים העדכנית מ-tzedek.me (כל הקורסים החיים + קורסים בהרשמה מוקדמת). false = רק הרשימה המובנית
      COURSES_FEED: true,

      // true או ?tzp=debug: הדפסות לקונסול
      DEBUG: false
    };

    /* =====================================================================
     * נתונים. המקור: https://tzedek.me/api/affiliate/courses (אותם מוצרים, שיעורים, שיעורי חינם ומחירים של /video-courses).
     * הרשימה למטה היא גיבוי בלבד, למקרה שהרשימה מהשרת לא הגיעה (נבדק 20.12.2026).
     * ===================================================================== */
    var FEED_URL = 'https://tzedek.me/api/affiliate/courses';
    var ORIGIN = 'https://tzedek.me';
    var PRICE = '297 \u20AA + \u05DE\u05E2\u05F4\u05DE';   // 297 ₪ + מע״מ (כל קורס, תשלום חד פעמי)
    var AVATAR = ORIGIN + '/course/yaakov-tzedek.webp';
    // [0 מזהה, 1 שם, 2 כותרת משנה, 3 שיעורים, 4 נתיב בעמוד האתר, 5 מילות מפתח להתאמה להקשר, 6 תיאור, 7 למי מתאים, 8 שעות צפייה,
    //  9 סטטוס ('live' | 'presale'), 10 שיעורי חינם (null = לא ידוע), 11 שורת מחיר, 12 כתובת הקורס ב-tzedek.me, 13 שורה נוספת (בונוס)]
    // הרשימה המובנית (גיבוי) לא קובעת מספר שיעורי חינם: הטקסטים אז ניטרליים ("שיעורים ראשונים בחינם").
    var COURSES = [
      ['claude', 'קלוד (Claude)', 'מהשיחה הראשונה ועד עבודה אמיתית', 50, 'claude-video-course', /claude|קלוד/i, "קורס וידאו בעברית על קלוד (Claude): 50 שיעורים על מסכים אמיתיים, מהשיחה הראשונה ועד פרויקטים, ארטיפקטים, חיבורים, סקילים וקאוורק, וקלוד לכל מחלקה בעסק. שלושת השיעורים הראשונים בחינם.", "לבעלי עסקים, מנהלים ועובדים שרוצים שקלוד (Claude) יעשה עבודה אמיתית ולא רק יענה על שאלות.", 3],
      ['chatgpt', 'ChatGPT לעבודה', 'מצ\'אט לעובד דיגיטלי', 50, 'chatgpt-video-course', /chatgpt|צ'אט\s?ג'י|צאט\s?ג'י/i, "קורס וידאו בעברית על ChatGPT: 50 שיעורים על מסכים אמיתיים, מבקשה נכונה ועד Work, משימות מתוזמנות, Plugins ו-ChatGPT לכל מחלקה בעסק. שלושת השיעורים הראשונים בחינם.", "לבעלי עסקים, מנהלים ועובדים שמשתמשים בצ'אט ג'י פי טי (ChatGPT) כמו במנוע חיפוש ורוצים שיעשה בשבילם עבודה אמיתית.", 3],
      ['claude-code', 'קלוד קוד (Claude Code)', 'מההתקנה ועד מערכת שעובדת', 50, 'claude-code-video-course', /claude\s?code|קלוד\s?קוד/i, "קורס וידאו בעברית על קלוד קוד (Claude Code): 50 שיעורים על מסכים אמיתיים, מההתקנה ועד מערכות שלמות לעסק: אתר, טופס לידים, זימון תורים, בוט וואטסאפ ודוחות. שלושת השיעורים הראשונים בחינם.", "למי שרוצה לבנות כלים ומערכות לעסק בלי ללמוד לתכנת.", 3],
      ['ai-agents', 'סוכני AI לעסק', 'מהמשימה הראשונה ועד צוות סוכנים', 50, 'ai-agents-video-course', /סוכני|סוכן\s?ai|ai\s?agents?|אוטומציה|automation|n8n|zapier/i, "קורס וידאו בעברית על סוכני AI לעסק: 50 שיעורים, מהמשימה הראשונה ועד צוות סוכנים. כתב מינוי, הרשאות ושער אישור, כלים כמו קלוד, גרוק בוט, n8n ו-Make, וסוכנים לכל מחלקה. שלושת השיעורים הראשונים בחינם.", "לבעלי עסקים, מנהלים ואנשי תפעול שרוצים להעביר עבודה חוזרת לסוכני AI בבטחה, ולמטמיעים שבונים סוכנים ללקוחות.", 3],
      ['lovable', 'לאבבל (Lovable)', "מרעיון לאפליקציה ואתר שעובדים, בלי לכתוב קוד", 50, 'lovable-video-course', /lovable|לאבבל|אפליקציה|no-?code|בלי קוד/i, "קורס וידאו בעברית על Lovable: 50 שיעורים על מסכים אמיתיים, מהבקשה הראשונה ועד בסיס נתונים, התחברות, AI, תשלום בדיקה, דומיין, SEO, אבטחה וגיטהאב. שלושת השיעורים הראשונים בחינם.", "לבעלי עסקים, פרילנסרים, משווקים ומנהלי מוצר שלא מתכנתים ורוצים לבנות אפליקציה או אתר מתיאור במילים.", 3],
      ['claude-design', 'Claude Design', 'עיצוב אתרים ו-UI/UX מתיאור במילים', 60, 'claude-design-video-course', /claude\s?design|קלוד\s?(דיזיין|דזיין)|ui\s?\/?\s?ux|עיצוב אתר|עיצוב גרפי/i, "הקורס המקיף בעברית ל-Claude Design: 60 שיעורי וידאו על עיצוב אתרים ו-UI/UX, מבריף ומערכת עיצוב ועד 11 תוצרים עסקיים ואתר חי עם Claude Code. שלושת השיעורים הראשונים בחינם.", "לבעלי עסקים, משווקים, פרילנסרים ואנשי מוצר שרוצים לעצב אתרים ומסכים בלי לדעת לעצב ובלי לדעת לתכנת.", 4],
      ['grok-bot', 'גרוק בוט (Grok Bot)', 'מסוכן לעובד דיגיטלי', 52, 'grok-bot-video-course', /grok|גרוק/i, "קורס וידאו בעברית על גרוק בוט (Grok Bot): שיעורים קצרים על מסכים אמיתיים, מכתב מינוי לבוט ועד בוטים שלמים לעסק. שלושת השיעורים הראשונים בחינם.", "למנהלים, בעלי עסקים ואנשי תפעול שרוצים להעביר לבוט עבודה שחוזרת כל שבוע, בלי לכתוב קוד.", 3],
      ['mcp', 'MCP', 'לחבר את ה-AI למערכות של העסק', 50, 'mcp-video-course', /\bmcp\b|קונקטור|connector/i, "קורס וידאו בעברית על MCP: 50 שיעורים, מקונקטורים מוכנים ב-Claude וב-ChatGPT ועד חיבור CRM, Slack, Notion ו-Stripe, אוטומציות עם n8n ושרת MCP ראשון עם Claude Code. שלושת השיעורים הראשונים בחינם.", "למי שרוצה שה-AI יעבוד עם המערכות של העסק ולא רק יענה על שאלות.", 3],
      ['claude-skills', 'סקילים לקלוד (Claude Skills)', 'מומחיות שנטענת לבד', 50, 'claude-skills-video-course', /skills?\b|סקיל/i, "קורס וידאו בעברית על סקילים לקלוד (Claude Skills): 50 שיעורים על מסכים אמיתיים, מהסקיל הראשון ועד ספריית סקילים לעסק ופלאגין לצוות. שלושת השיעורים הראשונים בחינם.", "למי שמסביר לקלוד את אותם דברים שוב ושוב ורוצה ללמד אותו פעם אחת.", 3],
      ['base44', 'בייס44 (Base44)', 'אפליקציה לעסק בלי קוד', 50, 'base44-video-course', /base\s?44|בייס\s?44/i, "קורס וידאו בעברית על Base44: 50 שיעורים על מסכים אמיתיים, מהאפליקציה הראשונה ועד CRM, תורים, פורטל לקוחות, הרשאות, AI, Workflows, דומיין וסריקת אבטחה. שלושת השיעורים הראשונים בחינם.", "לבעלי עסקים, פרילנסרים ומנהלים שרוצים אפליקציה, כלי פנימי או פורטל לקוחות בלי להעסיק מפתח.", 3],
      ['chatgpt-ads', 'פרסום ממומן ב-ChatGPT', 'מהחשבון ועד ההמרה', 50, 'chatgpt-ads-video-course', /chatgpt\s?ads|פרסום ממומן|קמפיין|ppc|פיקסל|pixel/i, "קורס וידאו בעברית על פרסום ממומן ב-ChatGPT (ChatGPT Ads): מסכים אמיתיים מקמפיין ישראלי, מפתיחת החשבון ועד הפיקסל, רמזי ההקשר וההמרות. שלושת השיעורים הראשונים בחינם.", "לבעלי עסקים, משווקים ואנשי סוכנויות שרוצים לפרסם ב-ChatGPT נכון מהיום הראשון.", 3],
      ['facebook-assistant', 'קלוד קוד כעוזר לפייסבוק', "אוטומציות מותרות ולוח ניהול", 56, 'facebook-assistant-video-course', /פייסבוק|facebook|אינסטגרם|instagram|סושיאל|social/i, "קורס וידאו בעברית: קלוד קוד (Claude Code) כעוזר לפייסבוק. 56 שיעורים על פרסום ותזמון לעמוד העסקי ולאינסטגרם דרך הממשק הרשמי של Meta, טיוטות לתגובות ולהודעות, שיטה לענות בקבוצות כשאתם מפרסמים בעצמכם, ולוח ניהול אחד. בלי עקיפות ובלי פרסום אוטומטי בפרופיל. 3 שיעורים ראשונים בחינם.", "לבעלי עסקים, יועצים ומנהלי סושיאל שמקבלים לקוחות מפייסבוק ורוצים לחסוך זמן בעבודה החוזרת.", 4],
      ['game-dev-ai', 'עיצוב ופיתוח משחקים עם AI', 'קלוד קוד ו-ChatGPT', 60, 'game-dev-ai-video-course', /משחק|game|phaser|itch/i, "קורס וידאו בעברית: 60 שיעורים שבהם בונים משחקים אמיתיים לדפדפן ולטלפון עם Claude Code ו-ChatGPT. עיצוב משחק, Phaser 4, גרפיקה עם ChatGPT, פלטפורמר, פאזל, סאונד, בדיקות ופרסום ב-itch.io. שלושת השיעורים הראשונים בחינם.", "למתחילים בלי רקע בתכנות שרוצים לבנות משחק משלהם, ליוצרי תוכן, למורים שרוצים משחקי לימוד בעברית ולסטודיו קטן שרוצה אב טיפוס מהר.", 4],
      ['ai-implementation', 'הטמעת AI בארגון', 'מהמדיניות ועד צוות שעובד', 52, 'ai-implementation-video-course', /הטמעת|בארגון|organi[sz]ation|מדיניות/i, "קורס וידאו בעברית למנהלים: הטמעת AI בארגון מהמדיניות ועד צוות שעובד. 52 שיעורים: אפיון ובחירת תהליך ראשון, מדיניות AI, תיקון 13 וחוק ה-AI האירופי בשפה פשוטה, הרשאות וספר פרומפטים, הדרכה אגף אחרי אגף, פיילוט ומדידת ROI. שלושת השיעורים הראשונים בחינם.", "למנכ\"לים, סמנכ\"לי תפעול, מנהלי משאבי אנוש והדרכה ומנהלי מערכות מידע, ולכל מי שקיבל את המשימה להוביל את ה-AI בארגון.", 3],
      ['meta-muse', 'Meta Muse (מיוז)', 'הסוכן של מטא לפייסבוק ואינסטגרם', 74, 'meta-muse-video-course', /\bmuse\b|מיוז|meta\s?ai/i, "קורס וידאו בעברית על Muse, הסוכן של מטא: חשבונות אינסטגרם, קבוצות ועמודי פייסבוק, Threads, דוחות מודעות, חשבון חסום ופרודוקטיביות. הקורס עולה בקרוב: נרשמים מראש ומקבלים 3 שיעורי ניסיון בחינם.", "בעלי עסקים, מנהלי סושיאל ומשווקים שעובדים עם פייסבוק ואינסטגרם", 0, 'presale', 3, PRICE, '', 'למי שקונה את הקורס לבד: קורס הווידאו של SocialFlow (50 שיעורים) במתנה']
    ];
    // התאמה להקשר: מהספציפי לכללי. קורסים שמגיעים רק מהשרת נבדקים אחרי אלה
    var CTX_ORDER = ['claude-code', 'claude-design', 'claude-skills', 'chatgpt-ads', 'grok-bot', 'base44', 'lovable', 'mcp', 'ai-agents', 'meta-muse', 'facebook-assistant', 'game-dev-ai', 'ai-implementation', 'chatgpt', 'claude'];
    var KNOWN_RE = {};
    for (var q0 = 0; q0 < COURSES.length; q0++) { KNOWN_RE[COURSES[q0][0]] = COURSES[q0][5]; }
    // כשאין התאמה להקשר של הדף, מסובבים בין אלה
    var POPULAR = ['claude', 'chatgpt', 'claude-code', 'ai-agents', 'lovable'];

    // וריאציות טקסט (מתחלפות בין ביקורים). {c} = שם הקורס, {n} = מספר שיעורים
    var VARIANTS = [
      { h: 'רוצים ללמוד AI בעברית, על מסכים אמיתיים?',
        s: '{c}: {n} שיעורי וידאו קצרים. {F}, בלי הרשמה.',
        b: 'לצפייה בשיעורי החינם' },
      { h: 'קורס וידאו אחד, גישה לכל החיים',
        s: 'תשלום חד פעמי, בלי מנוי. {c}, {n} שיעורים, {p}.',
        b: 'לפרטים על הקורס' },
      { h: 'מה אפשר לבנות עם AI כבר השבוע?',
        s: 'ב"{c}" עוברים משיעור ראשון למשהו שעובד, ובסוף אפשר לבקש תעודת סיום.',
        b: 'בואו לראות' },
      { h: 'לפני שקונים, תראו מה בפנים',
        s: 'בכל קורס יש שיעורים פתוחים לכולם. אפשר להתחיל מ"{c}".',
        b: 'צפו בחינם' }
    ];
    var BAR_LINES = [
      'קורס AI בווידאו בעברית: {c}. {F}.',
      '{n} שיעורי וידאו על {c}, גישה לכל החיים.',
      'ללמוד {c} על מסכים אמיתיים. התחילו בחינם.',
      'קורסי AI בעברית של יעקב צדק. {c}: צפו בשיעורי החינם.'
    ];
    // קורס בהרשמה מוקדמת (עוד לא במכירה): טקסט משלו, הקישור לעמוד ההרשמה עם קוד השותף
    var PRESALE_VARIANT = { h: 'קורס חדש בדרך: {c}',
      s: '{n} שיעורי וידאו בעברית. נרשמים מראש בחינם ומקבלים {F}.',
      b: 'להרשמה מוקדמת' };
    var PRESALE_BAR = 'קורס חדש בהרשמה מוקדמת: {c}. נרשמים בחינם ומקבלים {F}.';

    /* =====================================================================
     * כלים פנימיים
     * ===================================================================== */
    var doc = document, win = window, loc = location;
    var LS = 'tzp:';
    var debug = !!CONFIG.DEBUG;

    function log() {
      if (!debug) { return; }
      try { win.console && console.log.apply(console, ['[tzp]'].concat([].slice.call(arguments))); } catch (e) {}
    }
    function safe(fn, name) {
      return function () {
        try { return fn.apply(this, arguments); } catch (e) { log('error in ' + (name || 'fn'), e); }
      };
    }
    function store(k, v) {            // localStorage עם הגנה (מצב פרטי, חסימות)
      try {
        if (v === undefined) { return win.localStorage.getItem(LS + k); }
        if (v === null) { win.localStorage.removeItem(LS + k); } else { win.localStorage.setItem(LS + k, String(v)); }
      } catch (e) { return null; }
      return null;
    }
    function esc(s) {
      return String(s).replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
      });
    }
    function daysAgo(ts) { return (Date.now() - Number(ts)) / 86400000; }
    function cooled(key, days) {      // true אם עבר מספיק זמן (או שלא הוצג מעולם)
      var t = store(key);
      if (!t) { return true; }
      return !(daysAgo(t) < days);
    }
    function qs(name) {
      try { return new URLSearchParams(loc.search).get(name); } catch (e) { return null; }
    }
    function isPre(c) { return !!c && c[9] === 'presale'; }
    function priceOf(c) { return (c && c[11]) || PRICE; }
    function freeTxt(c) {             // "3 השיעורים הראשונים חינם" לפי הנתון של הקורס, או ניסוח ניטרלי כשהמספר לא ידוע
      var f = c && c[10];
      if (isPre(c)) { return f ? f + ' שיעורי ניסיון בחינם' : 'שיעורי ניסיון בחינם'; }
      return f ? f + ' השיעורים הראשונים חינם' : 'השיעורים הראשונים חינם';
    }
    function freeTag(c) {
      if (isPre(c)) { return 'בהרשמה מוקדמת'; }
      return c && c[10] ? c[10] + ' שיעורים ראשונים חינם' : 'שיעורים ראשונים בחינם';
    }
    function fill(t, c) {
      return t.replace(/\{c\}/g, c[1]).replace(/\{n\}/g, c[3]).replace(/\{p\}/g, priceOf(c)).replace(/\{F\}/g, freeTxt(c));
    }
    function liveCount() { var n = 0; for (var j = 0; j < COURSES.length; j++) { if (!isPre(COURSES[j])) { n++; } } return n; }
    function liveCourses() { return COURSES.filter(function (c) { return !isPre(c); }); }
    function preCourses() { return COURSES.filter(isPre); }
    function samePrice() {           // שורת מחיר אחת כשכל הקורסים החיים באותו מחיר
      var seen = {}, list = [];
      liveCourses().forEach(function (c) { var p = priceOf(c); if (!seen[p]) { seen[p] = 1; list.push(p); } });
      return list.length === 1 ? list[0] : '';
    }

    /* =====================================================================
     * רשימת הקורסים מהשרת (sessionStorage ל-30 דקות, 3 שניות לכל היותר, גיבוי = הרשימה המובנית)
     * ===================================================================== */
    var FEED_KEY = 'tzp:feed2', FEED_TTL = 30 * 60000, FEED_TIMEOUT = 3000;
    function reEsc(x) { return String(x).replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }
    function kwRe(o) {                // מילות מפתח לקורס שהרשימה המובנית לא מכירה: שם הכלי + חלקי השם (עברית / אנגלית בסוגריים)
      var parts = [o.tool].concat(String(o.title || '').split(/[()]/));
      var out = [];
      for (var j = 0; j < parts.length; j++) {
        var w = String(parts[j] || '').trim();
        if (w.length >= 3 && out.indexOf(w) < 0) { out.push(reEsc(w).replace(/\s+/g, '\\s?')); }
      }
      try { return out.length ? new RegExp(out.join('|'), 'i') : /(?!)/; } catch (e) { return /(?!)/; }
    }
    function feedRow(o, old) {
      var id = String(o.id || '');
      return [id, String(o.title || ''), String(o.subtitle || (old && old[2]) || ''), Number(o.lessons) || 0, String(o.slug || id + '-video-course'),
        KNOWN_RE[id] || kwRe(o), String(o.pitch || (old && old[6]) || ''), String(o.forWho || (old && old[7]) || ''), Number(o.hours) || 0,
        o.status === 'presale' ? 'presale' : 'live', Number(o.freeLessons) || null, String(o.priceLine || PRICE), String(o.url || ''), String(o.note || '')];
    }
    function validFeed(d) {
      if (!d || !d.courses || !d.courses.length || d.courses.length > 300) { return null; }
      var rows = [];
      for (var j = 0; j < d.courses.length; j++) {
        var o = d.courses[j];
        if (o && /^[a-z0-9][a-z0-9-]{0,80}$/.test(String(o.id || '')) && o.title && /^https:\/\/tzedek\.me\//.test(String(o.url || ''))) {
          rows.push(feedRow(o, courseById(String(o.id))));
        }
      }
      return rows.length >= 3 ? rows : null;
    }
    var feedSource = 'embedded';
    function applyFeed(d, src) {
      var rows = validFeed(d);
      if (!rows) { return false; }
      COURSES = rows; feedSource = src;
      log('courses from ' + src + ': ' + rows.length);
      return true;
    }
    function feedCached(maxAge) {
      try {
        var raw = win.sessionStorage.getItem(FEED_KEY); if (!raw) { return null; }
        var v = JSON.parse(raw);
        return v && v.d && (maxAge === Infinity || Date.now() - v.at < maxAge) ? v.d : null;
      } catch (e) { return null; }
    }
    function loadFeed(done) {        // done() נקרא בדיוק פעם אחת
      var called = false;
      function finish() { if (!called) { called = true; done(); } }
      if (!truthy(CONFIG.COURSES_FEED) || !win.fetch) { finish(); return; }
      if (applyFeed(feedCached(FEED_TTL), 'cache')) { finish(); return; }
      var ctl = win.AbortController ? new AbortController() : null;
      var timer = win.setTimeout(function () { try { ctl && ctl.abort(); } catch (e) {} applyFeed(feedCached(Infinity), 'stale-cache'); finish(); }, FEED_TIMEOUT);
      win.fetch(FEED_URL, { mode: 'cors', credentials: 'omit', cache: 'default', signal: ctl ? ctl.signal : undefined })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) {
          win.clearTimeout(timer);
          if (called) { return; }
          if (applyFeed(d, 'network')) { try { win.sessionStorage.setItem(FEED_KEY, JSON.stringify({ at: Date.now(), d: d })); } catch (e) {} }
          else { applyFeed(feedCached(Infinity), 'stale-cache'); }
          finish();
        })
        ['catch'](function () { win.clearTimeout(timer); applyFeed(feedCached(Infinity), 'stale-cache'); finish(); });
    }

    /* =====================================================================
     * מתג כיבוי, דילוג על דפים, אימות הגדרות
     * ===================================================================== */
    var ovr = (win.TZP_CONFIG && typeof win.TZP_CONFIG === 'object') ? win.TZP_CONFIG : null;  // דריסה אופציונלית (קריאה בלבד)
    if (ovr) { for (var k in ovr) { if (Object.prototype.hasOwnProperty.call(ovr, k) && k in CONFIG) { CONFIG[k] = ovr[k]; } } }
    debug = debug || CONFIG.DEBUG || qs('tzp') === 'debug';

    var tzp = qs('tzp');
    if (tzp === 'off') { store('off', '1'); }
    if (tzp === 'on') { store('off', null); }
    var preview = (tzp === 'preview');          // מציג מיד, מתעלם ממגבלות תדירות (לבדיקה)

    if (CONFIG.DISABLED || win.TZP_DISABLED === true || tzp === 'off' || store('off') === '1') { log('disabled'); return; }
    if (doc.documentElement.getAttribute('data-tzp-loaded')) { log('already loaded'); return; }  // מניעת הרצה כפולה
    doc.documentElement.setAttribute('data-tzp-loaded', '1');

    var code = String(CONFIG.AFF_CODE || '').trim();
    if (CONFIG.AFF_LINK) {
      try { code = new URL(CONFIG.AFF_LINK, ORIGIN).searchParams.get(CONFIG.AFF_PARAM) || code; } catch (e) {}
    }
    if (!code || code === 'YOUR_CODE' || !/^[A-Za-z0-9_\-.\u0590-\u05FF]{1,60}$/.test(code)) {
      log('AFF_CODE missing/invalid - nothing rendered'); return;
    }
    if (!(win.Element && Element.prototype.attachShadow) || !win.URLSearchParams) { log('browser too old'); return; }
    if (win.self !== win.top) { log('inside iframe (builder/preview) - skip'); return; }
    if (/(^|\.)tzedek\.me$/i.test(loc.hostname)) { return; }

    var path = loc.pathname.toLowerCase();
    try { path = decodeURIComponent(path); } catch (e) {}
    var SKIP_RE = /(^|\/)(wp-admin|wp-login\.php|wp-json|wp-cron\.php|xmlrpc\.php|checkout|cart|basket|my-account|order-received|order-pay|payment|pay|login|signin|register|signup|lost-password|thank-?you|thanks|עגלה|קופה|תשלום|התחברות|תודה)(\/|$)/;
    if (SKIP_RE.test(path) || /[?&](elementor-preview|customize_changeset_uuid|customize_theme|preview|fl_builder|et_fb|vc_editable|brizy-edit|ct_builder|oxygen_iframe)(=|&|$)/.test(loc.search)) { log('skip page'); return; }
    for (var i = 0; i < CONFIG.SKIP_PATHS.length; i++) { if (path.indexOf(String(CONFIG.SKIP_PATHS[i]).toLowerCase()) !== -1) { return; } }

    /* =====================================================================
     * עוצמה והגדרות סופיות (O): ערכים מפורשים גוברים על העוצמה; הכול נחתך לטווח סביר
     * ===================================================================== */
    var PRESETS = {
      // popup/exit/bar/after/mid/grid/side: פעיל? | Delay: שניות | Days: מרווח בימים | maxBanners: תקרת באנרים לעמוד
      low:    { popup: true, popupDelay: 90, exit: false, popupDays: 14, popupSession: 1, bar: true, barDelay: 30, barDays: 7,   after: true, mid: false, midCount: 0, midAfter: 3, grid: false, side: false, sideDelay: 25, sideDays: 7, maxBanners: 2 },
      medium: { popup: true, popupDelay: 40, exit: true,  popupDays: 7,  popupSession: 1, bar: true, barDelay: 12, barDays: 2,   after: true, mid: false, midCount: 0, midAfter: 3, grid: false, side: false, sideDelay: 25, sideDays: 3, maxBanners: 2 },
      high:   { popup: true, popupDelay: 25, exit: true,  popupDays: 3,  popupSession: 1, bar: true, barDelay: 8,  barDays: 1,   after: true, mid: true,  midCount: 1, midAfter: 3, grid: false, side: true,  sideDelay: 20, sideDays: 3, maxBanners: 4 },
      max:    { popup: true, popupDelay: 15, exit: true,  popupDays: 1,  popupSession: 1, bar: true, barDelay: 5,  barDays: 0.5, after: true, mid: true,  midCount: 2, midAfter: 3, grid: true,  side: true,  sideDelay: 10, sideDays: 1, maxBanners: 6 }
    };
    function isSet(v) { return v !== null && v !== undefined && v !== ''; }
    function pickOpt(d, a, b) { return isSet(CONFIG[a]) ? CONFIG[a] : (b && isSet(CONFIG[b]) ? CONFIG[b] : d); }
    function truthy(v) { return v === true || v === 'true' || v === 1 || v === '1'; }
    function clampN(v, d, lo, hi) { v = parseFloat(v); if (isNaN(v)) { v = d; } return Math.min(hi, Math.max(lo, v)); }
    var LEVEL = String(CONFIG.INTENSITY || 'medium').toLowerCase();
    if (!PRESETS.hasOwnProperty(LEVEL)) { LEVEL = 'medium'; }
    var PR = PRESETS[LEVEL];
    var O = {
      level: LEVEL,
      popup: truthy(pickOpt(PR.popup, 'POPUP')),
      popupDelay: clampN(pickOpt(PR.popupDelay, 'POPUP_DELAY_SEC'), PR.popupDelay, 0, 600),
      exit: truthy(pickOpt(PR.exit, 'EXIT_INTENT', 'POPUP_EXIT_INTENT')),
      popupDays: clampN(pickOpt(PR.popupDays, 'POPUP_EVERY_DAYS'), PR.popupDays, 1, 365),
      popupSession: Math.round(clampN(pickOpt(PR.popupSession, 'MAX_POPUPS_PER_SESSION'), PR.popupSession, 0, 2)),
      bar: truthy(pickOpt(PR.bar, 'STICKY_BAR')),
      barDelay: clampN(pickOpt(PR.barDelay, 'BAR_DELAY_SEC'), PR.barDelay, 0, 600),
      barDays: clampN(pickOpt(PR.barDays, 'BAR_EVERY_DAYS'), PR.barDays, 0.5, 365),
      after: truthy(pickOpt(PR.after, 'INLINE_AFTER_ARTICLE', 'AUTO_INLINE')),
      mid: truthy(pickOpt(PR.mid, 'INLINE_MID_ARTICLE')),
      midCount: Math.round(clampN(pickOpt(PR.midCount, 'INLINE_MID_COUNT'), PR.midCount, 0, 3)),
      midAfter: Math.round(clampN(pickOpt(PR.midAfter, 'INLINE_MID_AFTER_PARAGRAPH'), PR.midAfter, 2, 50)),
      midEvery: Math.round(clampN(CONFIG.INLINE_MID_EVERY_PARAGRAPHS, 4, 3, 50)),
      grid: truthy(pickOpt(PR.grid, 'GRID_AUTO_INSERT')),
      side: truthy(pickOpt(PR.side, 'SIDE_FLOAT')),
      sideDelay: clampN(pickOpt(PR.sideDelay, 'SIDE_FLOAT_DELAY_SEC'), PR.sideDelay, 0, 600),
      sideDays: clampN(pickOpt(PR.sideDays, 'SIDE_FLOAT_EVERY_DAYS'), PR.sideDays, 1, 365),
      sidePos: CONFIG.SIDE_FLOAT_POSITION === 'left' ? 'left' : 'right',
      maxBanners: Math.round(clampN(pickOpt(PR.maxBanners, 'MAX_BANNERS_PER_PAGE'), PR.maxBanners, 0, 6)),
      mode: /^(auto|rotate|course)$/.test(String(CONFIG.BANNER_MODE)) ? String(CONFIG.BANNER_MODE) : 'auto',
      fixed: String(CONFIG.FIXED_COURSE || ''),
      rotate: [],
      pages: truthy(CONFIG.COURSE_PAGES),
      virtual: truthy(CONFIG.COURSE_PAGES_VIRTUAL),
      base: ''
    };
    if (!O.mid) { O.midCount = 0; }
    function setRotate() {           // אחרי טעינת הרשימה: רק מזהים שקיימים, ובלי קורסים בהרשמה מוקדמת (אלא אם ביקשו אותם במפורש)
      var ids = [].concat(CONFIG.ROTATE_COURSES || []);
      O.rotate = [];
      for (var j = 0; j < ids.length; j++) { if (courseById(String(ids[j])) && O.rotate.indexOf(String(ids[j])) < 0) { O.rotate.push(String(ids[j])); } }
      if (!O.rotate.length) { O.rotate = POPULAR.filter(function (id) { var c = courseById(id); return c && !isPre(c); }); }
      if (!O.rotate.length) { O.rotate = liveCourses().slice(0, 5).map(function (c) { return c[0]; }); }
    }
    (function () {
      setRotate();
      var b = String(CONFIG.COURSES_BASE || '/courses').toLowerCase().replace(/[?#].*$/, '').replace(/\/+$/, '');
      if (b.charAt(0) !== '/') { b = '/' + b; }
      if (!/^(\/[a-z0-9_\-\u0590-\u05FF.]+)+$/.test(b)) { b = '/courses'; }
      O.base = b;
    })();
    if (debug) { try { doc.documentElement.setAttribute('data-tzp-cfg', JSON.stringify(O)); } catch (e) {} }

    function bodyHas(re) { var b = doc.body; return !!(b && re.test(b.className || '')); }
    function skipByBody() {
      return bodyHas(/(^|\s)(woocommerce-checkout|woocommerce-cart|woocommerce-account|wp-admin|login|elementor-editor-active|elementor-editor-preview|wp-customizer|fl-builder-edit)(\s|$)/) ||
        (CONFIG.HIDE_FOR_LOGGED_IN && bodyHas(/(^|\s)logged-in(\s|$)/));
    }

    /* =====================================================================
     * בחירת קורס וטקסט, בניית קישורים
     * ===================================================================== */
    var counter = (function () {          // מונה ביקורים לסיבוב וריאציות (מתעדכן פעם אחת בטעינה)
      var n = parseInt(store('n'), 10);
      if (isNaN(n)) { n = Math.floor(Math.random() * 1000); }
      n += 1; store('n', n); return n;
    })();

    function courseById(id) { for (var j = 0; j < COURSES.length; j++) { if (COURSES[j][0] === id) { return COURSES[j]; } } return null; }
    function contextText() {
      var parts = [doc.title || '', loc.pathname];
      var h1 = doc.querySelector('h1'); if (h1) { parts.push(h1.textContent || ''); }
      var m = doc.querySelector('meta[name="description"],meta[name="keywords"],meta[property="og:title"]');
      if (m) { parts.push(m.getAttribute('content') || ''); }
      try { parts[1] = decodeURIComponent(parts[1]); } catch (e) {}
      return parts.join(' ').slice(0, 1500);
    }
    var ctx = '';
    var usedCourses = [];           // קורסים שכבר הוצגו בבאנרים הנוספים בעמוד (כדי לגוון)
    function pickCourse(offset, forced, uniq) {
      var c = forced && courseById(forced);
      if (c) { return c; }
      if (O.mode === 'course' && O.fixed) { c = courseById(O.fixed); if (c) { return c; } }
      if (O.mode === 'auto') {
        if (!ctx) { ctx = contextText(); }
        // התאמה להקשר: מהספציפי לכללי (CTX_ORDER), ואחריהם כל שאר הקורסים מהרשימה
        var order = CTX_ORDER.concat(COURSES.map(function (x) { return x[0]; }).filter(function (id) { return CTX_ORDER.indexOf(id) < 0; }));
        for (var j = 0; j < order.length; j++) {
          var cc = courseById(order[j]);
          if (cc && cc[5].test(ctx) && !(uniq && usedCourses.indexOf(cc[0]) >= 0)) { return cc; }
        }
      }
      var list = O.rotate, start = (counter + offset) % list.length;
      for (var i = 0; i < list.length; i++) {
        var id = list[(start + i) % list.length];
        if (!(uniq && usedCourses.indexOf(id) >= 0)) { return courseById(id); }
      }
      return courseById(list[start]);
    }
    function note(c) { if (c && usedCourses.indexOf(c[0]) < 0) { usedCourses.push(c[0]); } return c; }
    function pageUrl(c) { return (c[12] && /^https:\/\/tzedek\.me\//.test(c[12])) ? c[12] : ORIGIN + '/course/' + c[4]; }
    function url(c) {
      var base = ((CONFIG.LINK_TARGET === 'course' || isPre(c)) && c) ? pageUrl(c) : ORIGIN + '/video-courses';
      return base + '?' + encodeURIComponent(CONFIG.AFF_PARAM) + '=' + encodeURIComponent(code);
    }
    function catalogUrl() { return ORIGIN + '/video-courses?' + encodeURIComponent(CONFIG.AFF_PARAM) + '=' + encodeURIComponent(code); }
    function variant(offset) { return VARIANTS[(counter + offset) % VARIANTS.length]; }
    function variantFor(c, v) { return isPre(c) ? PRESALE_VARIANT : v; }
    function target() { return CONFIG.LINK_NEW_TAB ? ' target="_blank"' : ''; }
    var REL = ' rel="noopener" data-tz-aff="1"';

    /* =====================================================================
     * עיצוב (בתוך Shadow DOM בלבד; לא משפיע על האתר ולא מושפע ממנו)
     * ===================================================================== */
    var CSS = [
      ':host{all:initial}',
      '*,*::before,*::after{box-sizing:border-box}',
      '.tzp-wrap{all:initial;display:block;font-family:system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",Arial,"Noto Sans Hebrew",sans-serif;font-size:16px;line-height:1.45;color:#0b1020;direction:rtl;text-align:right;-webkit-text-size-adjust:100%}',
      '.tzp-wrap a{color:inherit;text-decoration:none}',
      '.tzp-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:44px;padding:10px 20px;border-radius:999px;background:#1f7dff;color:#fff!important;font-weight:700;font-size:16px;border:0;cursor:pointer;text-decoration:none;white-space:nowrap}',
      '.tzp-btn:hover{background:#0f5fd6}',
      '.tzp-btn:focus-visible,.tzp-x:focus-visible,.tzp-link:focus-visible{outline:3px solid #3ff2ff;outline-offset:2px}',
      '.tzp-x{position:absolute;top:8px;left:8px;width:44px;height:44px;border-radius:50%;border:0;background:rgba(255,255,255,.14);color:#fff;font-size:26px;line-height:1;cursor:pointer;display:flex;align-items:center;justify-content:center;padding:0}',
      '.tzp-x:hover{background:rgba(255,255,255,.28)}',
      '.tzp-link{color:#1f7dff;text-decoration:underline;font-size:14px;background:none;border:0;cursor:pointer;padding:8px;font-family:inherit}',
      '.tzp-tag{align-self:flex-start;display:inline-block;font-size:13px;font-weight:700;color:#04061a;background:#3ff2ff;border-radius:999px;padding:3px 12px}',
      '.tzp-avatar{width:56px;height:56px;border-radius:50%;object-fit:cover;background:#d3ddf5;flex:none;border:2px solid #fff}',
      '.tzp-meta{font-size:13px;color:#51607f}',
      '.tzp-disc{font-size:12px;color:#7a86a3}',
      /* popup */
      '.tzp-overlay{position:fixed;top:0;right:0;bottom:0;left:0;z-index:2147483000;background:rgba(4,6,26,.62);display:flex;align-items:center;justify-content:center;padding:16px;opacity:0;transition:opacity .25s ease}',
      '.tzp-overlay.tzp-in{opacity:1}',
      '.tzp-modal{position:relative;width:100%;max-width:440px;max-height:92vh;overflow:auto;background:#fff;border-radius:20px;box-shadow:0 24px 70px rgba(4,6,26,.45);transform:translateY(14px);transition:transform .25s ease}',
      '.tzp-in .tzp-modal{transform:none}',
      '.tzp-modal:focus{outline:none}',
      '.tzp-m-top{background:linear-gradient(135deg,#04061a 0%,#0a1235 55%,#1f7dff 140%);color:#fff;padding:26px 24px 20px;display:flex;flex-direction:column;gap:12px}',
      '.tzp-m-top h2{margin:0;font-size:24px;line-height:1.25;font-weight:800;color:#fff;padding:0;border:0}',
      '.tzp-m-body{padding:18px 24px 20px;display:flex;flex-direction:column;gap:12px}',
      '.tzp-m-body p{margin:0;font-size:16px;color:#1b2540}',
      '.tzp-m-row{display:flex;align-items:center;gap:10px}',
      '.tzp-m-actions{display:flex;flex-direction:column;gap:6px;align-items:stretch}',
      '.tzp-m-actions .tzp-btn{width:100%}',
      '.tzp-m-sub{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap}',
      /* sticky bar */
      '.tzp-bar{position:fixed;left:12px;right:12px;margin:0 auto;max-width:780px;z-index:2147482000;display:flex;align-items:center;gap:12px;background:#04061a;color:#fff;border-radius:16px;padding:10px 12px 10px 56px;box-shadow:0 10px 36px rgba(4,6,26,.4);opacity:0;transition:opacity .3s ease,transform .3s ease}',
      '.tzp-bar.tzp-bottom{bottom:calc(12px + var(--tzp-off,0px) + env(safe-area-inset-bottom,0px));transform:translateY(20px)}',
      '.tzp-bar.tzp-top{top:12px;transform:translateY(-20px)}',
      '.tzp-bar.tzp-in{opacity:1;transform:none}',
      '.tzp-bar .tzp-b-txt{flex:1;min-width:0;font-size:15px;font-weight:600;color:#fff}',
      '.tzp-bar .tzp-x{top:50%;margin-top:-22px;left:6px;background:rgba(255,255,255,.12)}',
      '.tzp-bar .tzp-btn{min-height:40px;padding:8px 16px;font-size:15px}',
      /* inline banner / card */
      '.tzp-inline{display:flex;align-items:center;gap:16px;background:linear-gradient(135deg,#f4f7ff,#e8f0ff);border:1px solid #d3ddf5;border-radius:16px;padding:18px 20px;margin:0;color:#0b1020;width:100%;max-width:100%}',
      '.tzp-inline h3{margin:0 0 4px;padding:0;font-size:20px;line-height:1.3;font-weight:800;color:#04061a;border:0}',
      '.tzp-inline p{margin:0 0 6px;font-size:15px;color:#1b2540}',
      '.tzp-i-txt{flex:1;min-width:0}',
      '.tzp-i-act{display:flex;flex-direction:column;align-items:center;gap:4px;flex:none}',
      /* grid */
      '.tzp-grid-h{margin:0 0 4px;font-size:24px;font-weight:800;color:#04061a;padding:0;border:0}',
      '.tzp-grid-s{margin:0 0 16px;font-size:15px;color:#1b2540}',
      '.tzp-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:14px;margin:0 0 10px;padding:0;list-style:none}',
      '.tzp-card{display:flex;flex-direction:column;gap:6px;background:#fff;border:1px solid #d3ddf5;border-radius:14px;padding:16px}',
      '.tzp-card h4{margin:0;padding:0;font-size:17px;line-height:1.3;font-weight:800;color:#04061a;border:0}',
      '.tzp-card p{margin:0;font-size:14px;color:#1b2540;flex:1}',
      '.tzp-card .tzp-btn{margin-top:8px;min-height:40px;padding:8px 14px;font-size:15px}',
      /* side float */
      '.tzp-side{position:fixed;bottom:calc(92px + var(--tzp-off,0px));width:300px;max-width:calc(100vw - 32px);z-index:2147481900;background:#fff;border:1px solid #d3ddf5;border-radius:16px;padding:16px 16px 12px;box-shadow:0 14px 40px rgba(4,6,26,.28);display:flex;flex-direction:column;gap:8px;opacity:0;transition:opacity .3s ease,transform .3s ease}',
      '.tzp-side.tzp-s-right{right:16px;transform:translateX(28px)}',
      '.tzp-side.tzp-s-left{left:16px;transform:translateX(-28px)}',
      '.tzp-side.tzp-in{opacity:1;transform:none}',
      '.tzp-side p{margin:0;font-size:14px;color:#1b2540}',
      '.tzp-side .tzp-x{top:6px;left:6px;width:40px;height:40px;background:rgba(4,6,26,.08);color:#04061a;font-size:24px}',
      '.tzp-side .tzp-x:hover{background:rgba(4,6,26,.16)}',
      '.tzp-side .tzp-btn{min-height:40px;padding:8px 14px;font-size:15px}',
      '.tzp-side .tzp-m-row{padding-left:36px}',
      /* course page */
      '.tzp-cp{display:block;background:#fff;border:1px solid #d3ddf5;border-radius:20px;overflow:hidden;color:#0b1020;width:100%}',
      '.tzp-cp-hero{background:linear-gradient(135deg,#04061a 0%,#0a1235 55%,#1f7dff 140%);color:#fff;padding:32px 28px;display:flex;flex-direction:column;gap:12px}',
      '.tzp-cp-h{margin:0;padding:0;border:0;font-size:32px;line-height:1.2;font-weight:800;color:#fff;text-transform:none}',
      '.tzp-cp-sub{margin:0;font-size:19px;line-height:1.4;color:#cfe0ff}',
      '.tzp-cp-stats{display:flex;flex-wrap:wrap;gap:10px;list-style:none;margin:4px 0 0;padding:0}',
      '.tzp-cp-stats li{background:rgba(255,255,255,.12);border-radius:12px;padding:8px 14px;font-size:15px;color:#fff;margin:0}',
      '.tzp-cp-body{padding:24px 28px 26px;display:flex;flex-direction:column;gap:18px}',
      '.tzp-cp-body p{margin:0;font-size:17px;line-height:1.6;color:#1b2540}',
      '.tzp-cp-body h3{margin:0 0 6px;padding:0;border:0;font-size:19px;line-height:1.3;font-weight:800;color:#04061a}',
      '.tzp-cp-list{margin:0;padding:0 20px 0 0;font-size:16px;line-height:1.7;color:#1b2540}',
      '.tzp-cp-cta{display:flex;flex-wrap:wrap;align-items:center;gap:14px}',
      '.tzp-btn.tzp-lg{min-height:54px;padding:12px 28px;font-size:18px}',
      '.tzp-cp-rel{margin-top:6px}',
      '.tzp-cp-nav{font-size:15px}',
      /* mobile */
      '@media (max-width:899px){.tzp-side{display:none}}',
      '@media (max-width:600px){',
      ' .tzp-cp-hero{padding:24px 18px}.tzp-cp-h{font-size:25px}.tzp-cp-sub{font-size:17px}.tzp-cp-body{padding:18px 18px 22px}',
      ' .tzp-cp-cta .tzp-btn{width:100%;white-space:normal;text-align:center}',
      ' .tzp-overlay{align-items:flex-end;padding:0}',
      ' .tzp-modal{max-width:none;border-radius:20px 20px 0 0;max-height:88vh;padding-bottom:env(safe-area-inset-bottom,0px)}',
      ' .tzp-m-top{padding:22px 18px 16px}.tzp-m-top h2{font-size:21px}.tzp-m-body{padding:14px 18px 18px}',
      ' .tzp-bar{left:8px;right:8px;gap:8px;padding:8px 8px 8px 50px;border-radius:14px}',
      ' .tzp-bar .tzp-b-txt{font-size:13px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}',
      ' .tzp-bar .tzp-btn{padding:8px 12px;font-size:14px;min-height:40px}',
      ' .tzp-inline{flex-direction:column;align-items:stretch;text-align:right;padding:16px}',
      ' .tzp-i-act{align-items:stretch}.tzp-i-act .tzp-btn{width:100%}',
      '}',
      '@media (prefers-reduced-motion:reduce){*,*::before,*::after{transition:none!important;animation:none!important;scroll-behavior:auto!important}}'
    ].join('\n');

    // מרווח חיצוני אמיתי ב-light DOM (על האלמנט המארח, לא בתוך ה-Shadow DOM): margin + padding, ניקוי floats, ו-display:flow-root כדי שלא ייצמד לפוטר
    var MARGIN = Math.round(clampN(CONFIG.INLINE_MARGIN_PX, 28, 20, 80)), PADV = 4, MIN_GAP = 24;
    function blockStyle(extra) {
      return 'display:block;display:flow-root;clear:both;float:none;position:relative;width:100%;max-width:100%;box-sizing:border-box;flex:0 0 100%;grid-column:1/-1;' +
        'margin:' + MARGIN + 'px 0;padding:' + PADV + 'px 0;overflow:visible;z-index:auto;' + (extra || '');
    }
    function makeHost(extraStyle, kind) {
      var host = doc.createElement('div');
      host.setAttribute('data-tzp', '1');
      if (kind) { host.setAttribute('data-tzp-kind', kind); }
      host.className = 'tzp-host';
      // !important בתוך ה-style: גובר גם על כללי !important של התבנית (למשל letter-spacing על div)
      host.setAttribute('style', ('all:initial;' + (extraStyle || 'display:block;')).replace(/;/g, ' !important;'));
      var root = host.attachShadow({ mode: 'open' });
      var st = doc.createElement('style'); st.textContent = CSS; root.appendChild(st);
      var wrap = doc.createElement('div'); wrap.className = 'tzp-wrap'; wrap.setAttribute('dir', 'rtl'); wrap.setAttribute('lang', 'he');
      root.appendChild(wrap);
      return { host: host, root: root, wrap: wrap };
    }
    function avatarHtml() {
      return CONFIG.SHOW_IMAGE ? '<img class="tzp-avatar" src="' + AVATAR + '" width="56" height="56" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer">' : '';
    }
    function wireAvatar(root) {
      var im = root.querySelector('.tzp-avatar');
      if (im) { im.addEventListener('error', function () { try { im.style.display = 'none'; } catch (e) {} }); }
    }
    function ctaClick(handler) { return function () { store('cta', Date.now()); try { handler && handler(); } catch (e) {} }; }
    function reduced() { try { return win.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches; } catch (e) { return false; } }
    function raf(fn) { (win.requestAnimationFrame || win.setTimeout)(fn, 16); }

    /* =====================================================================
     * 0) בטיחות פריסה: מרווח מהפוטר/מהקטע הבא, והימנעות מכפתורים צפים של האתר (וואטסאפ, נגישות)
     * ===================================================================== */
    var gapHosts = [], floatGuards = [], layoutTimer = 0, layoutWired = false;
    var SKIP_TAG = /^(SCRIPT|STYLE|LINK|NOSCRIPT|TEMPLATE|META|BR)$/;
    function nextFlowEl(host) {          // האלמנט הבא בזרימה (אחרי הבאנר, גם מחוץ למיכל), בלי אלמנטים צפים/מוסתרים
      var n = host, hops = 0;
      while (n && n !== doc.body && n !== doc.documentElement && hops++ < 12) {
        var sib = n.nextElementSibling;
        while (sib) {
          if (!SKIP_TAG.test(sib.tagName) && sib.offsetHeight > 0) {
            var pos = '';
            try { pos = win.getComputedStyle(sib).position; } catch (e) {}
            if (pos !== 'fixed' && pos !== 'absolute') { return sib; }
          }
          sib = sib.nextElementSibling;
        }
        n = n.parentNode;
      }
      return null;
    }
    function fixGap(host) {              // מבטיח לפחות MIN_GAP פיקסלים בין הבאנר לקטע הבא (גם כשהתבנית מושכת אותו למעלה עם margin שלילי)
      if (!host || !host.parentNode || host.offsetHeight === 0) { return; }
      host.style.setProperty('margin-bottom', MARGIN + 'px', 'important');
      var extra = 0;
      for (var i = 0; i < 6; i++) {
        var nx = nextFlowEl(host); if (!nx) { return; }
        var gap = nx.getBoundingClientRect().top - host.getBoundingClientRect().bottom + PADV;   // המרווח הנראה: מהכרטיס עצמו (בלי הריפוד) עד הקטע הבא
        if (gap >= MIN_GAP) { return; }
        extra = Math.min(240, extra + (MARGIN + PADV) - gap);
        host.style.setProperty('margin-bottom', Math.ceil(MARGIN + extra) + 'px', 'important');
        if (extra >= 240) { return; }
      }
    }
    function floaters() {                // כפתורים/סרגלים צפים (position:fixed) של האתר באזור התחתון של המסך
      var out = [], w = win.innerWidth || doc.documentElement.clientWidth || 0, h = win.innerHeight || 0;
      if (!doc.elementsFromPoint || !w || !h) { return out; }
      var step = Math.max(24, Math.round(w / 14)), xs = [], ys = [], x, y;
      for (x = 10; x < w; x += step) { xs.push(x); } xs.push(w - 10);
      for (y = h - 8; y > h * 0.4; y -= 18) { ys.push(y); }
      function consider(el) {
        var n = el, d = 0;
        while (n && n.nodeType === 1 && n !== doc.body && n !== doc.documentElement && d++ < 10) {
          if (n.hasAttribute && n.hasAttribute('data-tzp')) { return; }
          var cs = win.getComputedStyle(n);
          if (cs.position === 'fixed') {
            var r = n.getBoundingClientRect();
            if (r.width > 0 && r.height > 0 && r.height <= 320 && r.top >= h * 0.35 && parseFloat(cs.opacity) > 0.05 && cs.visibility !== 'hidden' && out.every(function (o) { return o.el !== n; })) {
              out.push({ el: n, top: r.top, bottom: r.bottom, left: r.left, right: r.right });
            }
            return;
          }
          n = n.parentNode;
        }
      }
      for (var a = 0; a < xs.length; a++) {
        for (var b = 0; b < ys.length; b++) {
          var stack = doc.elementsFromPoint(xs[a], ys[b]) || [];
          for (var c = 0; c < stack.length; c++) {
            consider(stack[c]);
            if (stack[c].shadowRoot && stack[c].shadowRoot.elementsFromPoint && !stack[c].hasAttribute('data-tzp')) {
              var inner = stack[c].shadowRoot.elementsFromPoint(xs[a], ys[b]) || [];
              for (var d2 = 0; d2 < inner.length; d2++) { consider(inner[d2]); }
            }
          }
        }
      }
      return out;
    }
    function avoidFloaters(g) {          // מרים את g.el (שנמצא ב-position:fixed בתחתית) מעל כפתורים צפים שחופפים לו
      if (!CONFIG.AVOID_FLOATING_WIDGETS || !g.el || !g.el.isConnected) { return; }
      var h = win.innerHeight || 0, base = g.explicit, off = base, list = floaters(), i, k;
      var L = g.el.offsetLeft, W = g.el.offsetWidth, H = g.el.offsetHeight;
      if (!W || !H) { var rr = g.el.getBoundingClientRect(); L = rr.left; W = rr.width; H = rr.height; }
      for (k = 0; k < 5; k++) {
        var cb = g.baseBottom + off, bump = 0;
        for (i = 0; i < list.length; i++) {
          var f = list[i];
          var hOverlap = f.left < L + W - 1 && f.right > L + 1, vOverlap = f.top < h - cb && f.bottom > h - cb - H;
          if (hOverlap && vOverlap) { bump = Math.max(bump, (h - f.top + 10) - g.baseBottom - off); }
        }
        if (bump <= 0) { break; }
        off = Math.min(off + bump, Math.round(h * 0.4));
      }
      g.el.style.setProperty('--tzp-off', Math.round(off) + 'px');
      log('float offset', g.name, off);
    }
    function runLayoutGuards() {
      var i;
      for (i = 0; i < gapHosts.length; i++) { safe(fixGap, 'gap')(gapHosts[i]); }
      for (i = 0; i < floatGuards.length; i++) { safe(avoidFloaters, 'float')(floatGuards[i]); }
    }
    function scheduleGuards(ms) {
      win.clearTimeout(layoutTimer);
      layoutTimer = win.setTimeout(safe(runLayoutGuards, 'guards'), ms || 0);
    }
    function wireLayout() {
      if (layoutWired) { return; } layoutWired = true;
      win.addEventListener('load', function () { scheduleGuards(300); win.setTimeout(safe(runLayoutGuards, 'guards-2'), 2500); });
      win.addEventListener('resize', function () { scheduleGuards(200); });
      try { if (doc.fonts && doc.fonts.ready) { doc.fonts.ready.then(function () { scheduleGuards(50); }); } } catch (e) {}
      if (doc.readyState === 'complete') { win.setTimeout(safe(runLayoutGuards, 'guards-3'), 1200); }
    }
    function trackBlock(host) {          // כל באנר/רשת/עמוד שהוכנס לתוך הדף: מרווח מובטח מהקטע הבא
      if (gapHosts.indexOf(host) < 0) { gapHosts.push(host); }
      safe(fixGap, 'gap')(host);
      wireLayout(); scheduleGuards(900);
    }
    function guardFloat(el, name, baseBottom) {
      var explicit = isSet(CONFIG.BAR_BOTTOM_OFFSET_PX) ? Math.max(0, parseInt(CONFIG.BAR_BOTTOM_OFFSET_PX, 10) || 0) : 0;
      var g = { el: el, name: name, baseBottom: baseBottom, explicit: explicit };
      floatGuards.push(g);
      safe(avoidFloaters, 'float')(g);
      wireLayout(); win.setTimeout(safe(function () { avoidFloaters(g); }, 'float-1'), 700); win.setTimeout(safe(function () { avoidFloaters(g); }, 'float-2'), 2800);
    }

    /* =====================================================================
     * 1) פופאפ
     * ===================================================================== */
    var onCoursePage = false;         // עמוד קורס/אינדקס (וירטואלי או מיכל): בלי פופאפ/באנרים נוספים, כדי לא לחזור על עצמנו
    var popupOpen = false, popupCount = 0, barEl = null, sideEl = null, memSess = 0;
    function sessGet() {              // כמה פופאפים כבר הוצגו בביקור (session) הנוכחי
      try { return parseInt(win.sessionStorage.getItem(LS + 'sp'), 10) || 0; } catch (e) { return memSess; }
    }
    function sessInc() {
      memSess += 1;
      try { win.sessionStorage.setItem(LS + 'sp', String(sessGet() + 1)); } catch (e) {}
    }
    function popupAllowed() {         // מגבלות תדירות: פעם בביקור חדש כל N ימים, עד תקרת הביקור
      if ((!O.popup && !O.exit) || O.popupSession < 1 || popupCount >= O.popupSession) { return false; }
      if (preview) { return true; }
      if (!cooled('cta', CONFIG.CTA_COOLDOWN_DAYS)) { return false; }
      var sc = sessGet();
      return sc === 0 ? cooled('popup', O.popupDays) : sc < O.popupSession;
    }
    // תקרת באנרים לעמוד (מיכלים ידניים לא נספרים)
    var bannerCount = 0;
    function takeBanner() { if (bannerCount >= O.maxBanners) { return false; } bannerCount += 1; return true; }
    var showPopup = safe(function () {
      if (popupOpen || onCoursePage || !doc.body || skipByBody() || !popupAllowed()) { return; }
      popupCount += 1; popupOpen = true;
      if (sessGet() === 0) { store('popup', Date.now()); }   // מרווח הימים נמדד מהביקור הראשון שבו הוצג פופאפ
      sessInc();
      var c = pickCourse(0), v = variantFor(c, variant(0));
      var h = makeHost('display:block;', 'popup');
      h.wrap.innerHTML =
        '<div class="tzp-overlay" role="presentation">' +
        '<div class="tzp-modal" role="dialog" aria-modal="true" aria-labelledby="tzp-pt" aria-describedby="tzp-pd" tabindex="-1">' +
        '<div class="tzp-m-top"><button class="tzp-x" type="button" aria-label="\u05E1\u05D2\u05D9\u05E8\u05D4">\u00D7</button>' +
        '<span class="tzp-tag">' + esc(freeTag(c)) + '</span>' +
        '<h2 id="tzp-pt">' + esc(v.h) + '</h2></div>' +
        '<div class="tzp-m-body"><div class="tzp-m-row">' + avatarHtml() +
        '<div><strong>' + esc(c[1]) + '</strong><div class="tzp-meta">' + esc(c[2]) + '</div></div></div>' +
        '<p id="tzp-pd">' + esc(fill(v.s, c)) + '</p>' +
        '<div class="tzp-m-actions"><a class="tzp-btn tzp-cta" href="' + esc(url(c)) + '"' + target() + REL + '>' + esc(v.b) + ' \u2190</a>' +
        '<div class="tzp-m-sub"><a class="tzp-link" href="' + esc(catalogUrl()) + '"' + target() + REL + '>\u05DC\u05DB\u05DC ' + liveCount() + ' \u05D4\u05E7\u05D5\u05E8\u05E1\u05D9\u05DD</a>' +
        '<button class="tzp-link tzp-later" type="button">\u05DC\u05D0 \u05E2\u05DB\u05E9\u05D9\u05D5</button></div></div>' +
        '<div class="tzp-disc">\u05E7\u05D9\u05E9\u05D5\u05E8 \u05E9\u05D5\u05EA\u05E4\u05D9\u05DD \u00B7 ' + esc(priceOf(c)) + (isPre(c) ? ' \u00B7 \u05D1\u05D4\u05E9\u05E7\u05D4' : ' \u00B7 \u05EA\u05E9\u05DC\u05D5\u05DD \u05D7\u05D3 \u05E4\u05E2\u05DE\u05D9') + '</div></div></div></div>';
      wireAvatar(h.root);
      var overlay = h.wrap.querySelector('.tzp-overlay'), modal = h.wrap.querySelector('.tzp-modal');
      var xBtn = h.wrap.querySelector('.tzp-x'), later = h.wrap.querySelector('.tzp-later'), cta = h.wrap.querySelector('.tzp-cta');
      var prevFocus = doc.activeElement;
      var closed = false;
      function close() {
        if (closed) { return; } closed = true; popupOpen = false;
        doc.removeEventListener('keydown', onKey, true);
        overlay.classList.remove('tzp-in');
        win.setTimeout(function () { try { h.host.parentNode && h.host.parentNode.removeChild(h.host); } catch (e) {} }, reduced() ? 0 : 280);
        try { prevFocus && prevFocus.focus && prevFocus.focus({ preventScroll: true }); } catch (e) {}
      }
      function onKey(e) {
        if (e.key === 'Escape' || e.key === 'Esc') { close(); return; }
        if (e.key === 'Tab') {              // לכידת פוקוס בתוך הדיאלוג
          var f = [xBtn, cta, h.root.querySelector('.tzp-link'), later].filter(Boolean);
          var a = h.root.activeElement, idx = f.indexOf(a);
          if (idx === -1) { f[0].focus(); e.preventDefault(); return; }
          var next = e.shiftKey ? (idx - 1 + f.length) % f.length : (idx + 1) % f.length;
          f[next].focus(); e.preventDefault();
        }
      }
      xBtn.addEventListener('click', close); later.addEventListener('click', close);
      overlay.addEventListener('click', function (e) { if (e.target === overlay) { close(); } });
      h.wrap.querySelectorAll('a.tzp-btn,a.tzp-link').forEach(function (a) { a.addEventListener('click', ctaClick(close)); });
      doc.addEventListener('keydown', onKey, true);
      if (barEl) { barEl.style.setProperty('display', 'none', 'important'); }
      if (sideEl) { sideEl.style.setProperty('display', 'none', 'important'); }
      doc.body.appendChild(h.host);
      raf(function () { overlay.classList.add('tzp-in'); try { modal.focus({ preventScroll: true }); } catch (e) {} });
      log('popup shown', c[0]);
    }, 'popup');

    var setupPopup = safe(function () {
      if (onCoursePage || (!O.popup && !O.exit) || O.popupSession < 1) { return; }
      if (!popupAllowed()) { log('popup capped'); return; }
      var t0 = Date.now();
      function editing() {
        var a = doc.activeElement;
        return a && (/^(input|textarea|select)$/i.test(a.tagName) || a.isContentEditable);
      }
      function attempt() {
        if (popupOpen || popupCount >= O.popupSession) { return; }
        if (doc.visibilityState === 'hidden' || editing()) { win.setTimeout(attempt, 5000); return; }
        showPopup();
      }
      if (O.popup) { win.setTimeout(attempt, preview ? 800 : O.popupDelay * 1000); }   // פופאפ מתוזמן; כוונת יציאה היא מתג נפרד
      var fine = win.matchMedia && matchMedia('(hover:hover) and (pointer:fine)').matches;
      if (O.exit && fine) {
        doc.documentElement.addEventListener('mouseleave', function (e) {
          if (e.clientY <= 0 && Date.now() - t0 > CONFIG.POPUP_EXIT_MIN_SEC * 1000) { attempt(); }
        });
      }
    }, 'setupPopup');

    /* =====================================================================
     * 2) באנר דביק
     * ===================================================================== */
    var setupBar = safe(function () {
      if (onCoursePage || !O.bar) { return; }
      if (!preview && (!cooled('bar', O.barDays) || !cooled('cta', CONFIG.CTA_COOLDOWN_DAYS))) { log('bar capped'); return; }
      win.setTimeout(safe(function () {
        if (!doc.body || skipByBody() || popupOpen || onCoursePage || !takeBanner()) { return; }
        var c = note(pickCourse(1)), line = isPre(c) ? PRESALE_BAR : BAR_LINES[(counter + 1) % BAR_LINES.length];
        var pos = CONFIG.BAR_POSITION === 'top' ? 'tzp-top' : 'tzp-bottom';
        var h = makeHost('display:block;', 'bar');
        h.wrap.innerHTML =
          '<div class="tzp-bar ' + pos + '" role="complementary" aria-label="\u05E7\u05D9\u05D3\u05D5\u05DD \u05E7\u05D5\u05E8\u05E1\u05D9\u05DD" style="--tzp-off:' + (isSet(CONFIG.BAR_BOTTOM_OFFSET_PX) ? Math.max(0, parseInt(CONFIG.BAR_BOTTOM_OFFSET_PX, 10) || 0) : 0) + 'px">' +
          '<button class="tzp-x" type="button" aria-label="\u05E1\u05D2\u05D9\u05E8\u05D4">\u00D7</button>' +
          '<div class="tzp-b-txt">' + esc(fill(line, c)) + '</div>' +
          '<a class="tzp-btn" href="' + esc(url(c)) + '"' + target() + REL + '>\u05DC\u05E6\u05E4\u05D9\u05D9\u05D4</a></div>';
        var bar = h.wrap.querySelector('.tzp-bar');
        h.wrap.querySelector('.tzp-x').addEventListener('click', function () {
          store('bar', Date.now()); bar.classList.remove('tzp-in');
          win.setTimeout(function () { try { h.host.parentNode && h.host.parentNode.removeChild(h.host); } catch (e) {} }, reduced() ? 0 : 320);
          barEl = null;
        });
        h.wrap.querySelector('a.tzp-btn').addEventListener('click', ctaClick());
        doc.body.appendChild(h.host); barEl = h.host;
        if (pos === 'tzp-bottom') { guardFloat(bar, 'bar', 12); }
        store('bar', Date.now());
        raf(function () { bar.classList.add('tzp-in'); });
        log('bar shown', c[0]);
      }, 'bar'), preview ? 400 : O.barDelay * 1000);
    }, 'setupBar');

    /* =====================================================================
     * 2ב) כרטיס צף בפינה (במחשב בלבד, לא מכסה תוכן, נסגר ב-X)
     * ===================================================================== */
    var setupSide = safe(function () {
      if (onCoursePage || !O.side) { return; }
      if ((win.innerWidth || 1024) < 900) { log('side float: narrow screen, skipped'); return; }
      if (!preview && (!cooled('side', O.sideDays) || !cooled('cta', CONFIG.CTA_COOLDOWN_DAYS))) { log('side capped'); return; }
      var tries = 0;
      function show() {
        if (!doc.body || skipByBody() || sideEl) { return; }
        if (popupOpen && tries++ < 3) { win.setTimeout(safe(show, 'side-retry'), 8000); return; }
        if (popupOpen || onCoursePage || !takeBanner()) { return; }
        var c = note(pickCourse(3, null, true)), v = variantFor(c, variant(3));
        var h = makeHost('display:block;', 'side');
        h.wrap.innerHTML =
          '<div class="tzp-side tzp-s-' + O.sidePos + '" role="complementary" aria-label="\u05E7\u05D9\u05D3\u05D5\u05DD \u05E7\u05D5\u05E8\u05E1\u05D9\u05DD" style="--tzp-off:' + (isSet(CONFIG.BAR_BOTTOM_OFFSET_PX) ? Math.max(0, parseInt(CONFIG.BAR_BOTTOM_OFFSET_PX, 10) || 0) : 0) + 'px">' +
          '<button class="tzp-x" type="button" aria-label="\u05E1\u05D2\u05D9\u05E8\u05D4">\u00D7</button>' +
          '<div class="tzp-m-row">' + avatarHtml() + '<div><strong>' + esc(c[1]) + '</strong><div class="tzp-meta">' + esc(c[2]) + '</div></div></div>' +
          '<p>' + esc(fill(v.s, c)) + '</p>' +
          '<a class="tzp-btn" href="' + esc(url(c)) + '"' + target() + REL + '>' + esc(v.b) + ' \u2190</a>' +
          '<div class="tzp-disc">\u05E7\u05D9\u05E9\u05D5\u05E8 \u05E9\u05D5\u05EA\u05E4\u05D9\u05DD \u00B7 ' + esc(priceOf(c)) + '</div></div>';
        wireAvatar(h.root);
        var card = h.wrap.querySelector('.tzp-side');
        h.wrap.querySelector('.tzp-x').addEventListener('click', function () {
          store('side', Date.now()); card.classList.remove('tzp-in');
          win.setTimeout(function () { try { h.host.parentNode && h.host.parentNode.removeChild(h.host); } catch (e) {} }, reduced() ? 0 : 320);
        });
        h.wrap.querySelector('a.tzp-btn').addEventListener('click', ctaClick());
        doc.body.appendChild(h.host); sideEl = h.host;
        guardFloat(card, 'side', 92);
        store('side', Date.now());
        raf(function () { card.classList.add('tzp-in'); });
        log('side float shown', c[0]);
      }
      win.setTimeout(safe(show, 'side'), preview ? 600 : O.sideDelay * 1000);
    }, 'setupSide');

    /* =====================================================================
     * 3) תוכן בתוך הדף: מיכלים ידניים, הזרקה אוטומטית למאמרים, עמודי קורסים
     * ===================================================================== */
    function inlineHtml(c, v, mode) {
      return '<div class="tzp-inline" role="complementary">' + avatarHtml() +
        '<div class="tzp-i-txt"><span class="tzp-tag">\u05E7\u05D5\u05E8\u05E1 \u05D5\u05D9\u05D3\u05D0\u05D5 \u00B7 ' + esc(freeTag(c)) + '</span>' +
        '<h3>' + esc(v.h) + '</h3><p>' + esc(fill(v.s, c)) + '</p>' +
        '<div class="tzp-disc">\u05E7\u05D9\u05E9\u05D5\u05E8 \u05E9\u05D5\u05EA\u05E4\u05D9\u05DD</div></div>' +
        '<div class="tzp-i-act"><a class="tzp-btn" href="' + esc(url(c)) + '"' + target() + REL + '>' + esc(v.b) + ' \u2190</a>' +
        '<span class="tzp-meta">' + esc(priceOf(c)) + '</span></div></div>';
    }
    function localUrl(c) { return O.base + (c ? '/' + c[0] : ''); }
    function cardHtml(c, local) {
      var link = local
        ? '<a class="tzp-btn" href="' + esc(localUrl(c)) + '">\u05DC\u05E2\u05DE\u05D5\u05D3 \u05D4\u05E7\u05D5\u05E8\u05E1 \u2190</a>'
        : '<a class="tzp-btn" href="' + esc(url(c)) + '"' + target() + REL + '>\u05DC\u05E7\u05D5\u05E8\u05E1 \u2190</a>';
      // 2.2.1: a pre-sale course always links straight to its page on tzedek.me with the partner code (sign-up happens there,
      // and a partner site may not have a local page for it yet)
      if (isPre(c)) { link = '<a class="tzp-btn" href="' + esc(url(c)) + '"' + target() + REL + '>\u05DC\u05D4\u05E8\u05E9\u05DE\u05D4 \u05DE\u05D5\u05E7\u05D3\u05DE\u05EA \u2190</a>'; }
      return '<li class="tzp-card">' + (isPre(c) ? '<span class="tzp-tag">' + esc(freeTag(c)) + '</span>' : '') + '<h4>' + esc(c[1]) + '</h4><p>' + esc(c[2]) + '</p>' +
        '<span class="tzp-meta">' + c[3] + ' \u05E9\u05D9\u05E2\u05D5\u05E8\u05D9\u05DD' + (c[10] && !isPre(c) ? ' \u00B7 ' + c[10] + ' \u05D1\u05D7\u05D9\u05E0\u05DD' : '') + ' \u00B7 ' + esc(priceOf(c)) + '</span>' + link + '</li>';
    }
    function countLine() {           // "35 קורסים על מסכים אמיתיים, ועוד קורס אחד בהרשמה מוקדמת." (מהרשימה, לא מספר קבוע)
      var n = liveCount(), p = preCourses().length;
      return n + ' \u05E7\u05D5\u05E8\u05E1\u05D9\u05DD \u05E2\u05DC \u05DE\u05E1\u05DB\u05D9\u05DD \u05D0\u05DE\u05D9\u05EA\u05D9\u05D9\u05DD' +
        (p === 1 ? ', \u05D5\u05E2\u05D5\u05D3 \u05E7\u05D5\u05E8\u05E1 \u05D0\u05D7\u05D3 \u05D1\u05D4\u05E8\u05E9\u05DE\u05D4 \u05DE\u05D5\u05E7\u05D3\u05DE\u05EA' : p > 1 ? ', \u05D5\u05E2\u05D5\u05D3 ' + p + ' \u05D1\u05D4\u05E8\u05E9\u05DE\u05D4 \u05DE\u05D5\u05E7\u05D3\u05DE\u05EA' : '') + '.';
    }
    function gridHtml() {
      return '<h3 class="tzp-grid-h">\u05E7\u05D5\u05E8\u05E1\u05D9 AI \u05D1\u05D5\u05D5\u05D9\u05D3\u05D0\u05D5 \u05D1\u05E2\u05D1\u05E8\u05D9\u05EA</h3>' +
        '<p class="tzp-grid-s">' + esc(countLine()) + ' \u05E9\u05D9\u05E2\u05D5\u05E8\u05D9\u05DD \u05E8\u05D0\u05E9\u05D5\u05E0\u05D9\u05DD \u05D1\u05D7\u05D9\u05E0\u05DD \u05D1\u05DB\u05DC \u05E7\u05D5\u05E8\u05E1, \u05D2\u05D9\u05E9\u05D4 \u05DC\u05DB\u05DC \u05D4\u05D7\u05D9\u05D9\u05DD.</p>' +
        '<ul class="tzp-grid">' + liveCourses().concat(preCourses()).map(function (c) { return cardHtml(c, false); }).join('') + '</ul>' +
        '<div class="tzp-disc">\u05E7\u05D9\u05E9\u05D5\u05E8\u05D9 \u05E9\u05D5\u05EA\u05E4\u05D9\u05DD \u00B7 <a class="tzp-link" href="' + esc(catalogUrl()) + '"' + target() + REL + '>\u05DC\u05E7\u05D8\u05DC\u05D5\u05D2 \u05D4\u05DE\u05DC\u05D0 \u05D1-tzedek.me</a></div>';
    }
    // ----- עמודי קורסים (עמוד לכל קורס + אינדקס). הטקסטים נלקחו מ-tzedek.me (ראו README) -----
    var AFF_NOTE = 'קישור שותפים: אם תרכשו דרך הכפתור, האתר הזה עשוי לקבל עמלה, ללא תוספת עלות עבורכם. הקורס נמכר ומסופק על ידי יעקב צדק (tzedek.me).';
    function courseUrl(c) { return pageUrl(c) + '?' + encodeURIComponent(CONFIG.AFF_PARAM) + '=' + encodeURIComponent(code); }
    function relatedCourses(c) {
      var list = liveCourses(), i = list.indexOf(c), out = [];
      for (var j = 1; j <= 3 && j <= list.length; j++) { var r = list[(i + j + list.length) % list.length]; if (r !== c) { out.push(r); } }
      return out;
    }
    function courseHtml(c, asH1) {
      var H = asH1 ? 'h1' : 'h2', pre = isPre(c), pr = priceOf(c);
      var rel = relatedCourses(c).map(function (r) { return cardHtml(r, O.pages); }).join('');
      var stats = '<li><strong>' + c[3] + '</strong> שיעורי וידאו</li>' +
        (c[8] ? '<li>כ-<strong>' + c[8] + '</strong> שעות צפייה</li>' : '') +
        (c[10] ? '<li><strong>' + c[10] + '</strong> ' + (pre ? 'שיעורי ניסיון בחינם' : 'שיעורים בחינם') + '</li>' : '') +
        '<li><strong>' + esc(pr) + '</strong>' + (pre ? ' בהשקה' : ', תשלום חד פעמי') + '</li>';
      var incl = pre
        ? '<li>הרשמה מוקדמת בחינם, בלי התחייבות</li><li>' + esc(freeTxt(c)) + ' לפני שמחליטים</li><li>הודעה במייל ביום שהקורס עולה</li>' + (c[13] ? '<li>' + esc(c[13]) + '</li>' : '')
        : '<li>כל שיעורי הקורס, בלי הגבלת זמן ומכל מכשיר</li><li>עדכונים עתידיים לאותו קורס</li><li>תעודת סיום לפי בקשה</li><li>' + esc(freeTxt(c)) + ', פתוחים לכולם בלי הרשמה</li>';
      var n = liveCount();
      return '<article class="tzp-cp">' +
        '<div class="tzp-cp-hero"><span class="tzp-tag">' + (pre ? 'קורס וידאו · בהרשמה מוקדמת' : 'קורס וידאו · ' + esc(freeTag(c))) + '</span>' +
        '<' + H + ' class="tzp-cp-h">קורס וידאו: ' + esc(c[1]) + '</' + H + '>' +
        '<p class="tzp-cp-sub">' + esc(c[2]) + '</p>' +
        '<ul class="tzp-cp-stats">' + stats + '</ul></div>' +
        '<div class="tzp-cp-body">' +
        '<p>' + esc(c[6]) + '</p>' +
        (c[7] ? '<div><h3>למי הקורס מתאים</h3><p>' + esc(c[7]) + '</p></div>' : '') +
        '<div><h3>' + (pre ? 'מה מקבלים בהרשמה המוקדמת' : 'מה כלול במחיר') + '</h3><ul class="tzp-cp-list">' + incl + '</ul></div>' +
        '<div class="tzp-cp-cta"><a class="tzp-btn tzp-lg" href="' + esc(courseUrl(c)) + '"' + target() + REL + '>' + (pre ? 'להרשמה מוקדמת ב-tzedek.me ←' : 'לצפייה בשיעורי החינם ובקורס ב-tzedek.me ←') + '</a>' +
        '<span class="tzp-meta">' + esc(pr) + (pre ? ' בהשקה · ההרשמה חינמית' : ' · תשלום חד פעמי, בלי מנוי') + '</span></div>' +
        '<div class="tzp-disc">' + esc(AFF_NOTE) + ' חלק מהכלים שמלמדים בקורס דורשים מנוי משלהם, ומסבירים זאת בשיעורים הראשונים.</div>' +
        (rel ? '<div class="tzp-cp-rel"><h3>קורסים נוספים</h3><ul class="tzp-grid">' + rel + '</ul></div>' : '') +
        '<div class="tzp-cp-nav">' + (O.pages ? '<a class="tzp-link" href="' + esc(localUrl()) + '">לכל ' + n + ' הקורסים</a>' : '<a class="tzp-link" href="' + esc(catalogUrl()) + '"' + target() + REL + '>לכל ' + n + ' הקורסים ב-tzedek.me</a>') + '</div>' +
        '</div></article>';
    }
    function coursesHtml(asH1) {
      var H = asH1 ? 'h1' : 'h2';
      var sp = samePrice(), p = preCourses().length;
      return '<article class="tzp-cp"><div class="tzp-cp-hero"><span class="tzp-tag">שיעורים ראשונים בחינם בכל קורס</span>' +
        '<' + H + ' class="tzp-cp-h">קורסי AI בווידאו בעברית</' + H + '>' +
        '<p class="tzp-cp-sub">' + liveCount() + ' קורסים על מסכים אמיתיים' + (sp ? ', ' + esc(sp) + ' לקורס' : '') + ', תשלום חד פעמי וגישה לכל החיים' +
        (p === 1 ? '. ועוד קורס אחד בהרשמה מוקדמת.' : p > 1 ? '. ועוד ' + p + ' קורסים בהרשמה מוקדמת.' : '.') + '</p></div>' +
        '<div class="tzp-cp-body"><ul class="tzp-grid">' + preCourses().concat(liveCourses()).map(function (c) { return cardHtml(c, true); }).join('') + '</ul>' +
        '<div class="tzp-disc">' + esc(AFF_NOTE) + ' <a class="tzp-link" href="' + esc(catalogUrl()) + '"' + target() + REL + '>לקטלוג המלא ב-tzedek.me</a></div></div></article>';
    }
    function courseFromPath() {          // /courses/claude-code  או  /claude-code-video-course
      var seg = path.replace(/\/+$/, '').split('/').pop().replace(/-video-course$/, '');
      return courseById(seg);
    }
    function renderInto(mode, o) {
      o = o || {};
      var h = makeHost(o.hostStyle || blockStyle(), o.kind || 'container-' + mode);
      var c = null;
      if (mode === 'grid') { h.wrap.innerHTML = gridHtml(); }
      else if (mode === 'courses') { h.wrap.innerHTML = coursesHtml(o.h1); }
      else if (mode === 'course') {
        c = (o.forced && courseById(o.forced)) || courseFromPath() || pickCourse(2);
        h.wrap.innerHTML = courseHtml(c, o.h1);
      } else {
        var v = (o.vIdx && VARIANTS[(o.vIdx - 1) % VARIANTS.length]) || variant(o.voff === undefined ? 2 : o.voff);
        c = pickCourse(o.coff === undefined ? 2 : o.coff, o.forced, o.uniq);
        if (o.note) { note(c); }
        h.wrap.innerHTML = inlineHtml(c, variantFor(c, v), mode);
      }
      wireAvatar(h.root);
      h.wrap.querySelectorAll('a[data-tz-aff]').forEach(function (a) { a.addEventListener('click', ctaClick()); });
      return h.host;
    }
    var renderContainers = safe(function () {
      var nodes = doc.querySelectorAll('[data-tzedek-promo]:not([data-tzp-done])');
      for (var j = 0; j < nodes.length; j++) {
        (safe(function (n) {
          n.setAttribute('data-tzp-done', '1');
          var mode = (n.getAttribute('data-tzedek-promo') || 'banner').toLowerCase();
          if (mode === 'course' || mode === 'courses') {
            if (!O.pages) { log('course pages disabled'); return; }
            onCoursePage = true;
          } else if (mode !== 'grid') { mode = 'banner'; }
          var ch = renderInto(mode, { forced: n.getAttribute('data-course'), vIdx: parseInt(n.getAttribute('data-variant'), 10) });
          n.appendChild(ch); trackBlock(ch);
        }, 'container'))(nodes[j]);
      }
      return nodes.length;
    }, 'containers');

    // ----- עמוד וירטואלי: רק כשהכתובת לא קיימת (404) ותואמת לנתיב הבסיס. לא יוצר ולא משנה שום דבר בוורדפרס -----
    function detectVirtual() {
      if (!O.pages || !O.virtual) { return null; }
      var is404 = bodyHas(/(^|\s)error404(\s|$)/) || /(^|[^0-9])404([^0-9]|$)|not found|\u05DC\u05D0 \u05E0\u05DE\u05E6\u05D0|\u05DC\u05D0 \u05E7\u05D9\u05D9\u05DD/i.test(doc.title || '');
      if (!is404) { return null; }
      var re = new RegExp('(^|/)' + O.base.slice(1).replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '(?:/([^/]+))?/?$');
      var m = path.match(re);
      if (!m) { return null; }
      if (!m[2]) { return { mode: 'courses' }; }
      var c = courseById(m[2].replace(/-video-course$/, ''));
      return c ? { mode: 'course', c: c } : null;
    }
    function mountVirtual(info) {
      var node = null, sels = [].concat(CONFIG.VIRTUAL_SELECTORS || []);
      for (var j = 0; j < sels.length && !node; j++) { try { node = doc.querySelector(sels[j]); } catch (e) { node = null; } }
      if (!node) { log('virtual page: no content container found'); return false; }
      [].forEach.call(node.children, function (ch) {      // מסתירים (לא מוחקים) את תוכן ה-404
        try { ch.setAttribute('data-tzp-hidden', '1'); ch.style.setProperty('display', 'none', 'important'); } catch (e) {}
      });
      var vh = renderInto(info.mode, { forced: info.c && info.c[0], h1: true, kind: 'virtual-' + info.mode, hostStyle: blockStyle('max-width:1000px;margin:' + MARGIN + 'px auto ' + (MARGIN + 16) + 'px;padding:' + PADV + 'px 16px;') });
      node.appendChild(vh); trackBlock(vh);
      try {
        var site = String(loc.hostname || '').replace(/^www\./, '');
        doc.title = (info.c ? '\u05E7\u05D5\u05E8\u05E1 \u05D5\u05D9\u05D3\u05D0\u05D5: ' + info.c[1] : '\u05E7\u05D5\u05E8\u05E1\u05D9 AI \u05D1\u05D5\u05D5\u05D9\u05D3\u05D0\u05D5 \u05D1\u05E2\u05D1\u05E8\u05D9\u05EA') + ' | ' + site;
      } catch (e) {}
      log('virtual course page', info.mode, info.c && info.c[0]);
      return true;
    }

    var isArticle = function () {
      if (bodyHas(/(^|\s)(home|blog|archive|search|error404|page-template-front-page|woocommerce|post-type-archive)(\s|$)/)) { return false; }
      if (bodyHas(/(^|\s)(single-post|single|postid-\d+)(\s|$)/)) { return true; }
      var og = doc.querySelector('meta[property="og:type"]');
      return !!(og && /article/i.test(og.getAttribute('content') || ''));
    };
    // ----- מיקום בתוך גוף המאמר: מוצאים את מיכל התוכן האמיתי (גם בתבניות Elementor/בלוקים), ומכניסים בסוף התוכן, לפני כפתורי שיתוף/מאמרים קשורים/פוטר המאמר -----
    var FURN_RE = /(^|[\s_-])(share|sharing|shares|sharedaddy|sd-block|sd-sharing|addtoany|a2a_kit|social|related|jp-relatedposts|yarpp|author|post-nav|post-navigation|navigation|nav-links|comments?|respond|newsletter|post-tags|tags|entry-meta|post-meta|breadcrumbs?|elementor-widget-(?:share-buttons|post-navigation|post-comments|author-box|post-info|related-posts|posts|nav-menu|social-icons))([\s_-]|$)/i;
    function isFurniture(el) {
      if (/^(FOOTER|ASIDE|NAV|FORM|HR)$/.test(el.tagName)) { return true; }
      var cls = (typeof el.className === 'string' ? el.className : '') + ' ' + (el.id || '');
      return FURN_RE.test(cls);
    }
    function contentRoot(anchor) {
      var kids = [].filter.call(anchor.children, function (el) { return !SKIP_TAG.test(el.tagName) && !el.hasAttribute('data-tzp'); });
      function pcount(el) { return [].filter.call(el.children, function (c) { return c.tagName === 'P' && (c.textContent || '').trim().length > 40; }).length; }
      var w = null, j;
      for (j = 0; j < kids.length; j++) { if (/(^|\s)elementor-widget-container(\s|$)/.test(kids[j].className || '')) { w = kids[j]; } }
      if (w) { return w; }
      if (pcount(anchor) >= 2) { return anchor; }
      var best = null, bc = 1;           // עוטף יחיד של הפסקאות (בלוק קבוצה, div של התבנית)
      for (j = 0; j < kids.length; j++) { if (/^(DIV|SECTION|ARTICLE)$/.test(kids[j].tagName) && !isFurniture(kids[j]) && pcount(kids[j]) > bc) { best = kids[j]; bc = pcount(kids[j]); } }
      return best || anchor;
    }
    function endPoint(root) {            // האלמנט שלפניו מכניסים את באנר הסוף (null = בסוף המיכל)
      var kids = root.children, ref = null;
      for (var i = kids.length - 1; i >= 0; i--) {
        var el = kids[i];
        if (SKIP_TAG.test(el.tagName) || el.hasAttribute('data-tzp') || (el.offsetHeight === 0 && !(el.textContent || '').trim() && !el.querySelector('img,iframe,video'))) { continue; }
        if (isFurniture(el)) { ref = el; continue; }
        break;
      }
      return ref;
    }
    var autoInline = safe(function () {
      if (onCoursePage || !(O.after || O.midCount > 0 || O.grid) || !isArticle() || skipByBody()) { return; }
      if (doc.querySelector('[data-tzedek-promo]')) { return; }   // כבר יש מיכל ידני
      var anchor = null;
      for (var j = 0; j < CONFIG.INLINE_SELECTORS.length && !anchor; j++) { anchor = doc.querySelector(CONFIG.INLINE_SELECTORS[j]); }
      if (!anchor || anchor.querySelector('[data-tzp]')) { return; }
      var winH = win.innerHeight || 800;
      function below(el) { return el.getBoundingClientRect().bottom > winH + 40; }
      var root = contentRoot(anchor);
      var paras = [].filter.call(root.children, function (el) { return el.tagName === 'P' && (el.textContent || '').trim().length > 40; });
      var jobs = [], endRef = null, nth = parseInt(CONFIG.INLINE_AFTER_PARAGRAPH, 10) || 0;
      if (nth > 0) { endRef = paras[nth - 1] || null; }
      // באנרים באמצע: אחרי הפסקה ה-N, ואם היא כבר על המסך, אחרי הפסקה הראשונה שמתחת לקצה המסך (כך שום דבר לא זז)
      if (O.midCount > 0) {
        var idx = O.midAfter;
        for (var k = 0; k < O.midCount; k++) {
          while (idx <= paras.length && (!below(paras[idx - 1]) || paras[idx - 1] === endRef)) { idx++; }
          if (idx > paras.length) { break; }
          jobs.push({ kind: 'inline-mid', ref: paras[idx - 1], n: k, wait: false });
          idx += O.midEvery;
        }
      }
      var endCourse = null;
      if (O.after) {                      // הקורס של באנר הסוף נקבע מראש, כדי שהבאנרים הנוספים יציגו קורסים אחרים
        endCourse = note(pickCourse(2));
        jobs.unshift({ kind: 'inline-end', ref: endRef, n: 0, wait: true });
      }
      if (O.grid) { jobs.push({ kind: 'grid-auto', ref: null, n: 0, wait: false }); }
      function insert(job) {
        if (!takeBanner()) { return; }
        var host;
        if (job.kind === 'grid-auto') { host = renderInto('grid', { kind: 'grid-auto' }); }
        else { host = renderInto('banner', { kind: job.kind, uniq: job.kind !== 'inline-end', note: true, forced: job.kind === 'inline-end' ? endCourse[0] : null, coff: job.kind === 'inline-end' ? 2 : 4 + job.n, voff: job.kind === 'inline-end' ? 2 : 4 + job.n }); }
        var end = anchor.querySelector('[data-tzp-kind="inline-end"]'), grid = anchor.querySelector('[data-tzp-kind="grid-auto"]');
        if (job.ref && job.ref.parentNode) { job.ref.parentNode.insertBefore(host, job.ref.nextSibling); }
        else if (job.kind === 'grid-auto') { if (end && end.parentNode) { end.parentNode.insertBefore(host, end.nextSibling); } else { root.insertBefore(host, endPoint(root)); } }
        else { if (grid && grid.parentNode) { grid.parentNode.insertBefore(host, grid); } else { root.insertBefore(host, endPoint(root)); } }
        trackBlock(host);
        log('inserted', job.kind);
      }
      // בלי הזזת פריסה: מזריקים רק כשנקודת ההזרקה מתחת לקצה המסך (כל מה שנראה נמצא מעליה, אז שום דבר לא זז).
      // באנר סוף מאמר קצר (הכול על המסך) מחכה ללחיצה/מקש של המשתמש: הזזות סביב קלט כזה לא נחשבות כהזזת פריסה.
      // באנר באמצע ורשת הקורסים לא מחכים ללחיצה: אם הנקודה על המסך הם פשוט לא מוצגים.
      jobs.forEach(function (job) {
        var el = job.ref || anchor, done = false, evs = job.wait ? ['scroll', 'pointerdown', 'keydown'] : ['scroll'];
        function off() { evs.forEach(function (ev) { win.removeEventListener(ev, onEv, true); }); }
        function onEv(e) {
          if (done) { return; }
          if (e.type === 'scroll' && !below(el)) { return; }
          done = true; off(); win.setTimeout(safe(function () { insert(job); }, 'insert-late'), 30);
        }
        if (below(el)) { insert(job); return; }
        evs.forEach(function (ev) { win.addEventListener(ev, onEv, { capture: true, passive: true }); });
      });
    }, 'autoInline');

    /* =====================================================================
     * הפעלה: אחרי שה-DOM מוכן, לא חוסם, וכל מרכיב לבד ב-try/catch
     * ===================================================================== */
    var started = false, virtualDone = false;
    function tryVirtual() {              // עמוד קורס וירטואלי (404). מנסים כבר כשהסקריפט רץ בפוטר, לפני ה-DOMContentLoaded, כדי להחליף את תוכן ה-404 מוקדם ככל האפשר
      var vi = detectVirtual();
      if (vi && mountVirtual(vi)) { onCoursePage = true; virtualDone = true; }
    }
    var feedReady = false, domReady = false;
    var start = safe(function () {
      if (started || !feedReady || !domReady) { return; } started = true;
      if (skipByBody()) { log('skip by body class'); return; }
      if (!virtualDone) { tryVirtual(); }
      renderContainers();
      var idle = win.requestIdleCallback || function (f) { return win.setTimeout(f, 200); };
      idle(safe(function () { autoInline(); setupPopup(); setupBar(); setupSide(); }, 'init'), { timeout: 2500 });
      win.addEventListener('load', safe(function () { win.setTimeout(renderContainers, 400); }, 'late-containers'));
    }, 'start');

    // קודם רשימת הקורסים (מהמטמון מיד, מהשרת עד 3 שניות), אחר כך הכול כרגיל
    loadFeed(safe(function () {
      feedReady = true; setRotate();
      if (doc.readyState === 'loading' && doc.body && !skipByBody()) { safe(tryVirtual, 'early-virtual')(); }
      start();
    }, 'feed'));
    function domOk() { domReady = true; start(); }
    if (doc.readyState === 'loading') { doc.addEventListener('DOMContentLoaded', domOk); } else { domOk(); }
  } catch (e) {
    try { if (window.console && /[?&]tzp=debug/.test(location.search)) { console.log('[tzp] fatal', e); } } catch (e2) {}
  }
})();
