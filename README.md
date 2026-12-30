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
- `node tools/test-content.mjs URL` בודק את כלי הנגישות, סינון מידה וצבע, עמודי התוכן ואת כלי העברת העמודים. קודם מריצים `wp eval-file tools/seed/content.php` כשהכלי `tools/content/plugin` פעיל.
- `node tools/test-home.mjs URL` בודק את עמוד הבית ואת לוח הניהול באותו אתר מקומי, ומחזיר בסוף את המצב הקודם.
- `wp eval-file tools/seed/seed.php DATA_DIR` ממלא אתר מקומי מהנתונים הציבוריים של האתר.
- `wp eval-file tools/seed/compare-menu.php HEADER.html` משווה את התפריט לקישורים של התפריט הישן.
- `tools/make-menus.py` יוצר את `inc/data/menus.json`, התפריטים שהתבנית מייבאת.

הגופנים (Ploni, Gveret Levin) ברישיון הלקוח ונטענים מ-`uploads/2025/11` באתר. הם לא נשמרים כאן.

## עמוד הבית

תפריט **פריש** בניהול: סדר האזורים, הדלקה וכיבוי, תוכן, ופרטי ההידר והפוטר. גם מנהל חנות יכול להיכנס. סוגי האזורים והשדות מוגדרים ב-`inc/home-sections.php`, ולכל סוג יש תבנית ב-`template-parts/home`. באנר או מבצע מופיעים רק בין התאריכים שלהם.

## סידור הקטגוריות

`tools/categories/classify.py` קובע את עץ הקטגוריות ומשייך את המוצרים לפי השם, ויוצר את `plugin/categories.json`. `npm run zip` אורז גם את הכלי החד-פעמי, `dist/frish-categories.zip`.

1. גיבוי מלא, ועדיף להתחיל ב-Staging.
2. התקנה והפעלה של הכלי, ואז **כלים > סידור קטגוריות**: תצוגה מקדימה, סידור, ובמקרה הצורך ביטול.
3. אחרי בדיקה: מחיקת הקטגוריות הישנות (מכאן אי אפשר לבטל), ואז ייבוא התפריט של התבנית.
4. אפשר למחוק את הכלי. ההפניות מהכתובות הישנות נשארות בתבנית, ולכן התבנית צריכה להיות פעילה.
