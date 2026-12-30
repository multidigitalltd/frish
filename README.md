# תבנית פריש (frish-baby.co.il)

תבנית WooCommerce רזה שמחליפה את Woodmart ואת Elementor.

- [`docs/PLAN.md`](docs/PLAN.md): שלבי העבודה והמצב הנוכחי.
- [`docs/standard.md`](docs/standard.md): תקן הפיתוח של מולטי דיגיטל.

## פיתוח

- `npm ci && npm run build` בונה את `assets/src` אל `assets/dist`. `npm run zip` יוצר ZIP להתקנה בתיקייה `dist`.
- `composer install && vendor/bin/phpcs` בודק תקן קוד.
- `node tools/test-browser.mjs URL` בודק הידר, תפריט, חיפוש, טופס, ניהול ונגישות. דורש Playwright ואתר מקומי עם admin/admin.
- `wp eval-file tools/seed/seed.php DATA_DIR` ממלא אתר מקומי מהנתונים הציבוריים של האתר.
- `wp eval-file tools/seed/compare-menu.php HEADER.html` משווה את התפריט לקישורים של התפריט הישן.
- `tools/make-menus.py` יוצר את `inc/data/menus.json`, התפריטים שהתבנית מייבאת.

הגופנים (Ploni, Gveret Levin) ברישיון הלקוח ונטענים מ-`uploads/2025/11` באתר. הם לא נשמרים כאן.
