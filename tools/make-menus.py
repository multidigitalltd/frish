"""Build inc/data/menus.json, the menus the theme can import, from short definitions.

Usage: python3 -I tools/make-menus.py
Every category is checked against the tree in tools/categories, so a wrong slug, or a category
that is missing from the menu, stops the build.
"""
import json
from pathlib import Path

here = Path(__file__).parent
tree = {t['slug']: t for t in json.load(open(here / 'categories/plugin/categories.json', encoding='utf-8'))['tree']}
used = set()


def cat(title, slug, *children, **more):
    used.add(tree[slug]['slug'])
    return {'title': title, 'type': 'product_cat', 'slug': slug, **more, 'children': list(children)}


def col(title, *children):
    return {'title': title, 'type': 'title', 'children': list(children)}


def page(title, path):
    return {'title': title, 'type': 'page', 'path': path, 'children': []}


def brand(title, slug):
    return {'title': title, 'type': 'product_brand', 'slug': slug, 'children': []}


def art(image, icon):
    return {'image': f'2025/11/{image}.png', 'icon': f'2025/11/Group-{icon}.png'}



primary = [
    cat('עגלות וטיולונים', 'strollers',
        cat('עגלות', 'strollers-strollers',
            cat('עגלות מגיל לידה', 'עגלות-מגיל-לידה'),
            cat('עגלות תאומים/אחים', 'עגלות-תאומים-אחים')),
        cat('טיולונים', 'pushchairs',
            cat('כל הטיולונים', 'pushchairs'),
            cat('טיולונים מורשי עליה למטוס', 'טיולונים-מורשי-עליה-למטוס')),
        cat('טרמפיסט', 'stroller-board',
            cat('טרמפיסט עמידה', 'טרמפיסט-עמידה'),
            cat('טרמפיסט ישיבה', 'טרמפיסט-ישיבה')),
        cat('אביזרים משלימים', 'ccessories',
            cat('תיקים וארגוניות לעגלה', 'תיקים-ואירגוניות-לעגלה'),
            cat('מזרנים לעגלה', 'מזרנים-לעגלה'),
            cat('ריפודיות', 'ריפודיות'),
            cat('כיסוי גשם', 'כיסוי-גשם'),
            cat('כיסויי ידית ופגוש', 'stroller-handle-covers'),
            cat('שקי שינה וכיסויי רגליים', 'stroller-footmuffs'),
            cat('גגונים וחלקים לעגלה', 'stroller-parts'),
            cat('מתאמים', 'מתאמים'),
            cat('מתלים ומחזיקי כוס', 'מתלים')),
        **art('image-removebg-preview-32-1', 470496)),
    cat('בטיחות לתינוק', 'baby-safety',
        cat('בטיחות ברכב', 'car-safety',
            cat('כסאות בטיחות לתינוקות', 'כסאות-בטיחות-לתינוקות'),
            cat('סלקלים ובסיסים', 'סלקלים-ובסיסים'),
            cat('בוסטר רצועות', 'בוסטר-רצועות'),
            cat('בוסטר גב', 'בוסטר-גב'),
            cat('בוסטר ישיבה', 'בוסטר-ישיבה'),
            cat('אביזרים משלימים', 'אביזרים-משלימים-בטיחות-ברכב')),
        cat('בטיחות בבית', 'home-safety',
            cat('אביזרי בטיחות', 'אביזרי-בטיחות'),
            cat('שערים', 'שערים'),
            cat('מוניטור נשימה', 'מוניטור-נשימה'),
            cat('אינטרקום', 'אינטרקום')),
        **art('image-6-1', 470497)),
    cat('ריהוט וחדרי תינוקות', 'ריהוט',
        cat('מיטות', 'מיטות-תינוק',
            cat('מיטות תינוק', 'מיטות-תינוק'),
            cat('מיטות מעבר', 'מיטות-מעבר'),
            cat('מיטות ילדים', 'kids-beds'),
            cat('מיטות מטר', 'מיטות-מטר'),
            cat('מיטות 120', 'מיטות-120'),
            cat('אספקה מיידית', 'מיטות-תינוק-בהספקה-מיידית'),
            cat('מיטות סגל אאוטלט', 'מיטות-סגל-אאוטלט'),
            cat('מעקה למיטת תינוק', 'מעקה-למיטת-תינוק')),
        col('עריסות ולולים',
            cat('עריסות ולולים', 'עריסות-ולולים'),
            cat('עריסה מתחברת', 'עריסה-מתחברת')),
        col('מזרונים',
            cat('מזרונים למיטה', 'מזרונים-למיטה'),
            cat('מזרונים ללול', 'מזרונים-ללול'),
            cat('מזרונים לעריסה', 'מזרונים-לעריסה')),
        cat('ריהוט', 'ריהוט',
            cat('חדרי תינוקות', 'חדרי-תינוקות'),
            cat('שידות החתלה', 'שידות-החתלה'),
            cat('ארונות', 'ארונות'),
            cat('כורסאות הנקה', 'nursing-chairs'),
            cat('אחסון, מדפים ועיצוב החדר', 'room-storage'),
            cat('פרזול וחלקים לריהוט', 'furniture-parts'),
            cat('טרמפולינות לתינוק', 'טרמפולינות-לתינוק'),
            cat('מוצרים נלווים לשינה', 'sleep-accessories')),
        **art('ChatGPT-Image-Oct-19-2025-11_09_08-AM-1-1', 470498)),
    cat('הנקה והאכלה', 'האכלה-והנקה',
        col('הנקה',
            cat('אביזרי הנקה', 'אביזרי-הנקה'),
            cat('סינרי הנקה', 'nursing-covers'),
            cat('משאבות חלב', 'משאבות-חלב')),
        col('בקבוקים',
            cat('בקבוקי תינוק ופטמות', 'בקבוקי-תינוק-ופטמות'),
            cat('חימום והכנת מזון', 'bottle-warmers'),
            cat('היגיינת בקבוקים', 'היגיינת-בקבוקים'),
            cat('סטריליזטורים', 'סטריליזטורים'),
            cat('מחלק מנות', 'מחלק-מנות')),
        col('מוצצים ונשכנים',
            cat('מוצצים', 'מוצצים'),
            cat('מחזיקים וקופסאות למוצץ', 'מחזיקים-למוצץ'),
            cat('נשכנים לתינוק', 'נשכנים-לתינוק')),
        col('ארוחה',
            cat('כסאות אוכל', 'כסאות-אוכל'),
            cat('כיסאות הגבהה', 'כיסאות-הגבהה'),
            cat('כלי אוכל וסכו"ם', 'כלי-אוכל-וסכום'),
            cat('כוסות ותרמוסים', 'כוסות-ותרמוסים'),
            cat('סינרים', 'bibs')),
        **art('image-removebg-preview-32-2', 470502)),
    cat('נקיון וטיפוח', 'אמבט-וטיפול-בתינוק',
        col('אמבט',
            cat('אמבטיות ואביזריהם', 'אמבטיות-ואביזריהם'),
            cat('מגבות', 'מגבות'),
            cat('סירים וישבנונים', 'סירים-וישבנונים')),
        col('טיפוח',
            cat('טיפול וטיפוח', 'טיפול-וטיפוח'),
            cat('אביזרי טיפול', 'אביזרי-טיפול'),
            cat('מדי חום', 'מדי-חום')),
        **art('ChatGPT-Image-Oct-19-2025-11_11_48-AM-1', 470499)),
    cat('ביגוד וטקסטיל', 'baby-clothes',
        col('ביגוד',
            cat('ביגוד ראשוני', 'ביגוד-ראשוני'),
            cat('אוברולים', 'overalls'),
            cat('בגדי גוף וגופיות', 'bodysuits'),
            cat('חליפות וסטים', 'clothing-sets'),
            cat('מכנסיים ורגליות', 'leggings'),
            cat('מעילים וקרדיגנים', 'coats-cardigans'),
            cat('כל הביגוד', 'ביגוד-לתינוק')),
        col('אקססוריז ומתנות',
            cat('כובעים גרביים וכפפות', 'כובעים-גרביים-וכפפות'),
            cat('אקססוריז', 'accessories'),
            cat('תכשיטים לתינוקת', 'צמיד-לתינוקת'),
            cat('מתנות וערכות לידה', 'birth-packages')),
        col('שינה ומצעים',
            cat('סדינים', 'sheets'),
            cat('שמיכות', 'blankets'),
            cat('שמיכי לתינוק', 'שמיכי-לתינוק'),
            cat('כריות לתינוק', 'baby-pillows'),
            cat('סטים למיטת תינוק', 'סטים-למיטת-תינוק'),
            cat('סטים למיטת מעבר', 'סטים-למיטת-מעבר'),
            cat('סטים ללול ועריסה', 'סטים-ללול-ועריסה')),
        col('החתלה ונשיאה',
            cat('חיתולי בד', 'חיתולי-בד'),
            cat('משטחי החתלה', 'משטחי-החתלה'),
            cat('אביזרי החתלה', 'אביזרי-החתלה'),
            cat('מנשאים', 'מנשאים')),
        **art('Rectangle-8549', 470501)),
    cat('צעצועים', 'צעצועים',
        col('התפתחות',
            cat('משטחי התפתחות', 'משטחי-התפתחות'),
            cat('צעצועי התפתחות', 'צעצועי-התפתחות-לתינוק'),
            cat('ספרים וספרונים', 'ספרון-תמונות-לתינוק'),
            cat('נשכנים ורעשנים', 'נשכנים-ורעשנים')),
        col('משחק',
            cat('צעצועי אמבטיה', 'bath-toys'),
            cat('כלי נגינה וצעצועים מנגנים', 'musical-toys'),
            cat('בובות', 'dolls'),
            cat('משחקים לילדים', 'games')),
        col('למיטה ולדרך',
            cat('מובייל לתינוק', 'מובייל-לתינוק'),
            cat('צעצועים למיטה', 'צעצועים-למיטה'),
            cat('צעצועים לעגלה ולסל קל', 'צעצועים-לעגלה-לסל-קל'),
            cat('צעצועים לרכב', 'צעצועים-לרכב')),
        col('תנועה',
            cat('בימבות', 'בימבות'),
            cat('הליכונים', 'הליכונים'),
            cat('תלת אופן', 'תלת-אופן')),
        **art('ChatGPT-Image-Oct-19-2025-11_19_08-AM-1-1', 470500)),
    cat('מבצעים', 'sale',
        col('מבצעים לפי מחלקה',
            cat('כל המבצעים', 'sale'),
            cat('עגלות במבצע', 'עגלות-במבצע'),
            cat('טיולונים במבצע', 'טיולונים-במבצע'),
            cat('בטיחות במבצע', 'safety-sale'),
            cat('ריהוט במבצע', 'ריהוט-במבצע'),
            cat('כיסאות אוכל במבצע', 'כיסאות-אוכל-במבצע'),
            cat('הנקה והאכלה במבצע', 'אביזרי-הנקה-במבצע'),
            cat('נקיון וטיפוח במבצע', 'care-sale'),
            cat('ביגוד וטקסטיל במבצע', 'clothing-sale'),
            cat('צעצועים במבצע', 'צעצועים-במבצע')),
        **art('Group-470332', 470521)),
]

footer = [
    col('כללי', page('החשבון שלי', 'my-account'), page('תשלום', 'checkout'), page('סל קניות', 'cart'), page('מועדפים', 'wishlist'), page('חנות', 'shop')),
    col('קטגוריות מובילות', *[cat(p['title'], p['slug']) for p in primary]),
    col('מותגים', *[brand(*b) for b in json.load(open(here / 'footer-brands.json', encoding='utf-8'))]),
    col('עלינו', page('אודות', 'about-us'), page('יצירת קשר', 'contact-us'), page('בלוג', 'blog')),
]
top = [page('אודות', 'about-us'), page('יצירת קשר', 'contact-us')]

menus = {'primary': {'name': 'תפריט ראשי', 'items': primary}, 'top': {'name': 'ליד החיפוש', 'items': top}, 'footer': {'name': 'תפריט תחתון', 'items': footer}}
assert not set(tree) - used, f'Not in the menu: {set(tree) - used}'
out = here.parent / 'theme/frish-theme/inc/data/menus.json'
out.write_text(json.dumps(menus, ensure_ascii=False, indent='\t') + '\n', encoding='utf-8')
print(out.name, len(out.read_bytes()), 'bytes')
