# תבנית פריש (frish-baby.co.il)

תבנית WooCommerce רזה שמחליפה את Woodmart ואת Elementor.

- [`docs/PLAN.md`](docs/PLAN.md): שלבי העבודה והמצב הנוכחי.
- [`docs/standard.md`](docs/standard.md): תקן הפיתוח של מולטי דיגיטל.

## פיתוח

- `npm ci && npm run build` בונה את `assets/src` אל `assets/dist`. `npm run zip` יוצר ZIP להתקנה בתיקייה `dist`.
- `composer install && vendor/bin/phpcs` בודק תקן קוד.
- `node tools/test-browser.mjs URL` בודק הידר, תפריט, חיפוש, טופס, ניהול ונגישות. דורש Playwright ואתר מקומי עם admin/admin.
- `node tools/test-shop.mjs URL` בודק קטגוריה, סינון, מוצר, תצוגה מהירה, מועדפים וחיפוש באותו אתר מקומי. אפשר להוסיף שם של בדיקה אחת.
- `node tools/test-store.mjs URL` בודק עגלת צד, עגלה, קופה, חשבון והזמנה בכל שיטת משלוח. קודם מריצים `wp eval-file tools/seed/store.php`. באתר מקומי בלבד, כי נוצרות הזמנות.
- `node tools/test-setup.mjs URL` בודק את הכנת האתר, הביטול והסיום. קודם מריצים `wp eval-file tools/seed/content.php`.
- `node tools/test-content.mjs URL` בודק את כלי הנגישות, סינון מידה וצבע ועמודי התוכן, אחרי הכנת האתר.
- `node tools/test-home.mjs URL` בודק את עמוד הבית ואת לוח הניהול באותו אתר מקומי, ומחזיר בסוף את המצב הקודם.
- `wp eval-file tools/test-agent.php` בודק את הפעולות של הסוכן באתר מקומי עם WordPress 6.9 ומעלה, ומחזיר בסוף את המצב הקודם.
- `wp eval-file tools/seed/seed.php DATA_DIR` ממלא אתר מקומי מהנתונים הציבוריים של האתר.
- `wp eval-file tools/seed/compare-menu.php HEADER.html` משווה את התפריט לקישורים של התפריט הישן.
- `tools/make-menus.py` יוצר את `inc/data/menus.json`, התפריטים שהתבנית מייבאת.

הגופנים (Ploni, Gveret Levin) ברישיון הלקוח ונטענים מ-`uploads/2025/11` באתר. הם לא נשמרים כאן.

## עמוד הבית

תפריט **פריש** בניהול: סדר האזורים, הדלקה וכיבוי, תוכן, ופרטי ההידר והפוטר. גם מנהל חנות יכול להיכנס. סוגי האזורים והשדות מוגדרים ב-`inc/home-sections.php`, ולכל סוג יש תבנית ב-`template-parts/home`. באנר או מבצע מופיעים רק בין התאריכים שלהם.

## סוכן הניהול

`inc/agent.php` פותח את לוח הניהול לסוכן של מולטי דיגיטל: פרטי החנות, באנרים ומבצעים, שורות מוצרים ושאר התוכן בעמוד הבית. לכל חלק ארבע פעולות: קריאה, בדיקה, שמירה והחזרה. שדה חדש בלוח נפתח לבד, וסוג אזור חדש צריך להוסיף ל-`FRISH_AGENT_HOME`. הוספה, מחיקה וסידור של אזורים שלמים נעשים רק בלוח הניהול.

`inc/class-agent-screen.php` הוא העתק מהמאגר של המערכת (`wordpress-kit`). תיקון עושים שם ומעתיקים לכאן.

## התקנה והכנת האתר

1. גיבוי מלא, ועדיף להתחיל ב-Staging.
2. העלאה והפעלה של התבנית, ואז **פריש > הכנת האתר** ולחיצה על הכפתור: סידור קטגוריות ומוצרים, העברת העמודים מ-Elementor וייבוא התפריטים. כפתור שני מבטל הכול.
3. אחרי בדיקה: "סיום" מוחק את הקטגוריות הישנות הריקות. מכאן אי אפשר לבטל.
4. לניקוי הקוד: מחיקת התיקייה `inc/setup-site`. ההפניות מהכתובות הישנות נשארות בתבנית, ולכן התבנית צריכה להיות פעילה.

`python3 -I tools/categories/classify.py DATA_DIR theme/frish-theme/inc/setup-site/categories.json` קובע את עץ הקטגוריות ומשייך את המוצרים לפי השם.
