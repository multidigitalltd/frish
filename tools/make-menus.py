"""Build inc/data/menus.json, the menus the theme can import, from short definitions.

Usage: python3 -I tools/make-menus.py CATEGORIES.json...   (wp/v2/product_cat of the live site)
Every category is checked against the live list, so a wrong slug stops the build.
"""
import json
import sys
import urllib.parse
from pathlib import Path

terms = [t for f in sys.argv[1:] for t in json.load(open(f, encoding='utf-8'))]
paths = {urllib.parse.unquote(t['link']).split('/product-category/')[1].strip('/'): t for t in terms}


def cat(title, path, *children, **more):
    term = paths[path]
    return {'title': title, 'type': 'product_cat', 'slug': urllib.parse.unquote(term['slug']), **more, 'children': list(children)}


def col(title, *children):
    return {'title': title, 'type': 'title', 'children': list(children)}


def page(title, path):
    return {'title': title, 'type': 'page', 'path': path, 'children': []}


def brand(title, slug):
    return {'title': title, 'type': 'product_brand', 'slug': slug, 'children': []}


def art(image, icon):
    return {'image': f'2025/11/{image}.png', 'icon': f'2025/11/Group-{icon}.png'}


S, SAFE, FEED = 'strollers', 'baby-safety', 'האכלה-והנקה'
F, C, T, W = 'ריהוט', 'baby-clothes', 'צעצועים', 'אמבט-וטיפול-בתינוק'

primary = [
    cat('עגלות וטיולונים', S,
        cat('עגלות', f'{S}/strollers-strollers',
            cat('עגלות מגיל לידה', f'{S}/strollers-strollers/עגלות-מגיל-לידה'),
            cat('עגלות קומפקטיות', f'{S}/strollers-strollers/עגלות-קומפקטיות'),
            cat('עגלות תאומים/אחים', f'{S}/strollers-strollers/עגלות-תאומים-אחים')),
        cat('טיולונים', f'{S}/pushchairs',
            cat('כל הטיולונים', f'{S}/pushchairs'),
            cat('טיולונים מורשי עליה למטוס', f'{S}/pushchairs/טיולונים-מורשי-עליה-למטוס')),
        cat('טרמפיסט', f'{S}/stroller-board',
            cat('טרמפיסט עמידה', f'{S}/stroller-board/טרמפיסט-עמידה'),
            cat('טרמפיסט ישיבה', f'{S}/stroller-board/טרמפיסט-ישיבה')),
        cat('אביזרים משלימים', f'{S}/ccessories',
            cat('ריפודיות', f'{S}/ccessories/ריפודיות'),
            cat('כיסוי גשם', f'{S}/ccessories/כיסוי-גשם'),
            cat('מתאמים', f'{S}/ccessories/מתאמים'),
            cat('מתלים', f'{S}/ccessories/מתלים')),
        **art('image-removebg-preview-32-1', 470496)),
    cat('בטיחות לתינוק', SAFE,
        cat('בטיחות ברכב', f'{SAFE}/car-safety',
            cat('כסאות בטיחות לתינוקות', f'{SAFE}/car-safety/כסאות-בטיחות-לתינוקות'),
            cat('סלקלים ובסיסים', f'{SAFE}/car-safety/סלקלים-ובסיסים'),
            cat('בוסטר רצועות', f'{SAFE}/car-safety/בוסטר-רצועות'),
            cat('בוסטר גב', f'{SAFE}/car-safety/בוסטר-גב'),
            cat('בוסטר ישיבה', f'{SAFE}/car-safety/בוסטר-ישיבה'),
            cat('אביזרים משלימים', f'{SAFE}/car-safety/אביזרים-משלימים-בטיחות-ברכב')),
        cat('בטיחות בבית', f'{SAFE}/home-safety',
            cat('אביזרי בטיחות', f'{SAFE}/home-safety/אביזרי-בטיחות'),
            cat('שערים', f'{SAFE}/home-safety/שערים'),
            cat('מוניטור נשימה', f'{SAFE}/home-safety/מוניטור-נשימה'),
            cat('אינטרקום', f'{SAFE}/home-safety/אינטרקום')),
        **art('image-6-1', 470497)),
    cat('ריהוט וחדרי תינוקות', 'baby-furniture',
        cat('מיטות', f'{F}/מיטות-תינוק',
            cat('מיטות תינוק', f'{F}/מיטות-תינוק'),
            cat('מיטות מעבר', f'{F}/מיטות-מעבר'),
            cat('מיטות מטר', f'{F}/מיטות-מטר'),
            cat('מיטות 120', f'{F}/מיטות-120'),
            cat('אספקה מיידית', f'{F}/מיטות-תינוק-בהספקה-מיידית'),
            cat('מיטות סגל אאוטלט', f'{F}/מיטות-סגל-אאוטלט'),
            cat('מעקה למיטת תינוק', f'{F}/מעקה-למיטת-תינוק')),
        col('עריסות ולולים',
            cat('עריסות ולולים', f'{F}/עריסות-ולולים'),
            cat('עריסה מתחברת', f'{F}/עריסה-מתחברת')),
        col('מזרונים',
            cat('מזרונים למיטה', f'{F}/מזרונים-למיטה'),
            cat('מזרונים ללול', f'{F}/מזרונים-ללול'),
            cat('מזרונים לעריסה', f'{F}/מזרונים-לעריסה')),
        cat('ריהוט', F,
            cat('חדרי תינוקות', f'{F}/חדרי-תינוקות'),
            cat('שידות החתלה', f'{F}/שידות-החתלה'),
            cat('ארונות', f'{F}/ארונות'),
            cat('טרמפולינות לתינוק', 'baby-furniture/טרמפולינות-לתינוק'),
            cat('מוצרים נלווים לשינה', 'baby-furniture/sleep-accessories')),
        **art('ChatGPT-Image-Oct-19-2025-11_09_08-AM-1-1', 470498)),
    cat('הנקה והאכלה', 'feeding',
        col('הנקה',
            cat('אביזרי הנקה', f'{FEED}/אביזרי-הנקה'),
            cat('משאבות חלב', f'{FEED}/משאבות-חלב')),
        col('בקבוקים',
            cat('בקבוקי תינוק ופטמות', f'{FEED}/בקבוקי-תינוק-ופטמות'),
            cat('היגיינת בקבוקים', f'{FEED}/היגיינת-בקבוקים'),
            cat('סטריליזטורים', f'{FEED}/סטריליזטורים'),
            cat('מחלק מנות', f'{FEED}/מחלק-מנות')),
        col('מוצצים ונשכנים',
            cat('מוצצים', f'{FEED}/מוצצים'),
            cat('מחזיקים למוצץ', f'{FEED}/מחזיקים-למוצץ'),
            cat('נשכנים לתינוק', f'{FEED}/נשכנים-לתינוק')),
        col('ארוחה',
            cat('כסאות אוכל', f'{FEED}/כסאות-אוכל'),
            cat('כיסאות הגבהה', f'{FEED}/כיסאות-הגבהה'),
            cat('כלי אוכל וסכו"ם', f'{FEED}/כלי-אוכל-וסכום'),
            cat('כוסות ותרמוסים', f'{FEED}/כוסות-ותרמוסים')),
        **art('image-removebg-preview-32-2', 470502)),
    cat('נקיון וטיפוח', 'נקיון-וטיפוח',
        col('אמבט',
            cat('אמבטיות ואביזריהם', f'{W}/אמבטיות-ואביזריהם'),
            cat('מגבות', f'{W}/מגבות'),
            cat('סירים וישבנונים', f'{W}/סירים-וישבנונים')),
        col('טיפוח',
            cat('טיפול וטיפוח', f'{W}/טיפול-וטיפוח'),
            cat('אביזרי טיפול', f'{W}/אביזרי-טיפול'),
            cat('מדי חום', f'{W}/מדי-חום')),
        **art('ChatGPT-Image-Oct-19-2025-11_11_48-AM-1', 470499)),
    cat('ביגוד וטקסטיל', C,
        col('ביגוד',
            cat('ביגוד ראשוני', f'{C}/ביגוד-ראשוני'),
            cat('ביגוד לתינוק', f'{C}/ביגוד-לתינוק'),
            cat('כובעים גרביים וכפפות', f'{C}/כובעים-גרביים-וכפפות'),
            cat('אקססוריז', f'{C}/accessories')),
        col('שינה',
            cat('סדינים', f'{C}/sheets'),
            cat('שמיכות', f'{C}/blankets'),
            cat('שמיכי לתינוק', f'{C}/שמיכי-לתינוק'),
            cat('כריות לתינוק', f'{C}/baby-pillows')),
        col('סטים',
            cat('סטים למיטת תינוק', f'{C}/סטים-למיטת-תינוק'),
            cat('סטים למיטת מעבר', f'{C}/סטים-למיטת-מעבר'),
            cat('סטים ללול ועריסה', f'{C}/סטים-ללול-ועריסה')),
        col('החתלה ונשיאה',
            cat('חיתולי בד', f'{C}/חיתולי-בד'),
            cat('משטחי החתלה', f'{C}/משטחי-החתלה'),
            cat('אביזרי החתלה', f'{C}/אביזרי-החתלה'),
            cat('מנשאים', f'{C}/מנשאים')),
        **art('Rectangle-8549', 470501)),
    cat('צעצועים', 'toys',
        col('התפתחות',
            cat('משטחי התפתחות', f'{T}/משטחי-התפתחות'),
            cat('צעצועי התפתחות', f'{T}/צעצועי-התפתחות-לתינוק'),
            cat('ספרוני תמונות', f'{T}/ספרון-תמונות-לתינוק'),
            cat('נשכנים ורעשנים', f'{T}/נשכנים-ורעשנים')),
        col('למיטה ולדרך',
            cat('מובייל לתינוק', f'{T}/מובייל-לתינוק'),
            cat('צעצועים למיטה', f'{T}/צעצועים-למיטה'),
            cat('צעצועים לעגלה ולסל קל', f'{T}/צעצועים-לעגלה-לסל-קל'),
            cat('צעצועים לרכב', f'{T}/צעצועים-לרכב')),
        col('תנועה',
            cat('בימבות', f'{T}/בימבות'),
            cat('הליכונים', f'{T}/הליכונים'),
            cat('תלת אופן', f'{T}/תלת-אופן')),
        **art('ChatGPT-Image-Oct-19-2025-11_19_08-AM-1-1', 470500)),
    cat('מבצעים', 'sale',
        col('מבצעים לפי מחלקה',
            cat('כל המבצעים', 'sale'),
            cat('עגלות במבצע', 'sale/עגלות-במבצע'),
            cat('טיולונים במבצע', 'sale/טיולונים-במבצע'),
            cat('ריהוט במבצע', 'sale/ריהוט-במבצע'),
            cat('כיסאות אוכל במבצע', 'sale/כיסאות-אוכל-במבצע'),
            cat('אביזרי הנקה במבצע', 'sale/אביזרי-הנקה-במבצע'),
            cat('צעצועים במבצע', 'sale/צעצועים-במבצע')),
        **art('Group-470332', 470521)),
]

footer = [
    col('כללי', page('החשבון שלי', 'my-account'), page('תשלום', 'checkout'), page('סל קניות', 'cart'), page('מועדפים', 'wishlist'), page('חנות', 'shop')),
    col('קטגוריות מובילות', *[cat(p['title'], next(k for k, t in paths.items() if urllib.parse.unquote(t['slug']) == p['slug'])) for p in primary]),
    col('מותגים', *[brand(*b) for b in json.load(open(Path(__file__).with_name('footer-brands.json'), encoding='utf-8'))]),
    col('עלינו', page('אודות', 'about-us'), page('יצירת קשר', 'contact-us'), page('בלוג', 'blog')),
]
top = [page('אודות', 'about-us'), page('יצירת קשר', 'contact-us')]

menus = {'primary': {'name': 'תפריט ראשי', 'items': primary}, 'top': {'name': 'ליד החיפוש', 'items': top}, 'footer': {'name': 'תפריט תחתון', 'items': footer}}
out = Path(__file__).parent.parent / 'theme/frish-theme/inc/data/menus.json'
out.write_text(json.dumps(menus, ensure_ascii=False, indent='\t') + '\n', encoding='utf-8')
print(out.name, len(out.read_bytes()), 'bytes')
