#!/usr/bin/env python3
"""Publish /files/<code>/ from properties.json plus assets/properties/<code>/.

A new file needs one JSON object and a photo folder. Optional fields that
are null or empty are omitted. internalNotes is never written into HTML.
"""
import html
import json
import math
import os
import re
import shutil
import sys
from urllib.parse import quote

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SITE = "https://amlakadak.ir"
DATA = "properties.json"
FA_DIGITS = str.maketrans("0123456789", "۰۱۲۳۴۵۶۷۸۹")
PHONE_CTA = "tel:09126895443"
WHATSAPP = "https://wa.me/989196589769"
INTERNAL_MARK = "یادداشت داخلی نمونه؛ منتشر نشود."

DEALS = {"sell": "فروش", "rent": "اجاره", "rahn": "رهن"}
TYPES = {
    "apartment": "آپارتمان",
    "villa": "ویلا",
    "commercial": "تجاری",
    "land": "زمین",
    "office": "دفتر کار",
}
SCHEMA_TYPES = {
    "apartment": "Apartment",
    "villa": "House",
    "commercial": "Place",
    "land": "Place",
    "office": "Place",
}
PUBLIC_KEYS = {
    "code", "deal", "propertyType", "city", "area", "subArea", "title",
    "areaM2", "bedrooms", "floor", "totalFloors",
    "priceToman", "depositToman", "rentToman",
    "parking", "deed", "buildingAge", "orientation", "features",
    "statusNote", "photos", "photoNote", "approved",
}
FORBIDDEN_KEYS = {
    "owner", "ownerName", "ownerPhone", "owner_name", "owner_phone",
    "phone", "mobile", "unit", "unitNumber", "unit_number",
    "plaque", "pelak", "vahed", "plate",
}
MOBILE_RE = re.compile(r"(?<!\d)(?:\+98|0098|0)?9\d{9}(?!\d)")


def fa(n):
    if isinstance(n, float) and n.is_integer():
        n = int(n)
    if isinstance(n, float):
        text = format(n, "g")
    else:
        text = str(n)
    return text.translate(FA_DIGITS)


def esc(v):
    return html.escape(str(v if v is not None else ""), quote=True)


def present(v):
    return v is not None and v != "" and v != []


def ascii_digits(text):
    return str(text).translate(str.maketrans("۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩", "01234567890123456789"))


def read(rel):
    with open(os.path.join(ROOT, rel), encoding="utf-8") as handle:
        return handle.read()


def write(rel, text):
    path = os.path.join(ROOT, rel)
    os.makedirs(os.path.dirname(path), exist_ok=True)
    with open(path, "w", encoding="utf-8") as handle:
        handle.write(text)


def format_toman(amount):
    """Persian grouped toman amount, e.g. 40000000000 -> ۴۰ میلیارد تومان."""
    amount = int(round(float(amount)))
    if amount <= 0:
        return ""
    milliard, amount = divmod(amount, 1_000_000_000)
    million, amount = divmod(amount, 1_000_000)
    thousand, rest = divmod(amount, 1_000)
    chunks = []
    if milliard:
        chunks.append(f"{fa(milliard)} میلیارد")
    if million:
        chunks.append(f"{fa(million)} میلیون")
    if thousand:
        chunks.append(f"{fa(thousand)} هزار")
    if rest and not chunks:
        chunks.append(fa(rest))
    elif rest and not milliard:
        chunks.append(fa(rest))
    return " و ".join(chunks) + " تومان"


def price_per_meter(total, area):
    """Sale price per m², rounded to the nearest 10,000 toman (the sample's «حدود»)."""
    if not area or not total:
        return 0
    raw = float(total) / float(area)
    step = 10000
    return int(math.floor((raw / step) + 0.5)) * step


def deal_label(prop):
    deal = prop.get("deal")
    if deal == "rahn" and present(prop.get("rentToman")):
        return "رهن و اجاره"
    return DEALS.get(deal, "")


def type_label(prop):
    return TYPES.get(prop.get("propertyType"), "")


def pill(prop):
    return " ".join(part for part in (deal_label(prop), type_label(prop)) if part)


def lead(prop):
    place = "، ".join(part for part in (prop.get("city"), prop.get("area")) if present(part))
    sub = prop.get("subArea") if present(prop.get("subArea")) else ""
    if place and sub:
        return f"{place} • {sub}"
    return place or sub


def floor_bits(prop):
    if not present(prop.get("floor")) and prop.get("floor") != 0:
        return None
    if not present(prop.get("floor")):
        return None
    floor = prop.get("floor")
    bold = "همکف" if str(floor) == "0" else f"طبقهٔ {fa(floor)}"
    sub = f"از {fa(prop['totalFloors'])} طبقه" if present(prop.get("totalFloors")) else ""
    return bold, sub


def specs_line(prop):
    bits = []
    if present(prop.get("areaM2")):
        bits.append(f"{fa(prop['areaM2'])} متر")
    if prop.get("bedrooms") is not None and prop.get("bedrooms") != "":
        bits.append(f"{fa(prop['bedrooms'])} خواب")
    floor = floor_bits(prop)
    if floor:
        bits.append(floor[0])
    return " · ".join(bits)


def price_block(prop):
    """Return (label, main, extra) or None. extra is the per-meter line for sales."""
    deal = prop.get("deal")
    if deal == "sell" and present(prop.get("priceToman")):
        per = price_per_meter(prop["priceToman"], prop.get("areaM2") or 0)
        extra = f"متری حدود {format_toman(per)}" if per else ""
        return "قیمت کل", format_toman(prop["priceToman"]), extra
    if deal == "rent" and present(prop.get("rentToman")):
        return "اجارهٔ ماهانه", format_toman(prop["rentToman"]), ""
    if deal == "rahn" and (present(prop.get("depositToman")) or present(prop.get("rentToman"))):
        main = format_toman(prop["depositToman"]) if present(prop.get("depositToman")) else ""
        extra = f"اجارهٔ ماهانه {format_toman(prop['rentToman'])}" if present(prop.get("rentToman")) else ""
        label = "رهن" if main else "اجارهٔ ماهانه"
        if not main:
            main, extra = extra.replace("اجارهٔ ماهانه ", ""), ""
        return label, main, extra
    return None


def card_price(prop):
    block = price_block(prop)
    if not block:
        return ""
    label, main, extra = block
    if prop.get("deal") == "sell":
        return main
    if prop.get("deal") == "rent":
        return main
    parts = [p for p in (f"رهن {main}" if label == "رهن" and main else main, extra) if p]
    return " · ".join(parts)


def feature_items(prop):
    items = []
    for key in ("parking", "deed", "buildingAge", "orientation"):
        if present(prop.get(key)):
            items.append(str(prop[key]))
    for item in prop.get("features") or []:
        if present(item):
            items.append(str(item))
    seen = []
    for item in items:
        if item not in seen:
            seen.append(item)
    return seen


def photo_paths(prop):
    code = prop["code"]
    out = []
    for photo in prop.get("photos") or []:
        stem = os.path.splitext(str(photo.get("file") or ""))[0]
        if not re.fullmatch(r"[0-9]{2}", stem):
            raise ValueError(f"{code}: photo file must look like 01, got {photo.get('file')!r}")
        jpg = f"/assets/properties/{code}/{stem}.jpg"
        webp = f"/assets/properties/{code}/{stem}.webp"
        for rel in (jpg, webp):
            if not os.path.isfile(os.path.join(ROOT, rel.lstrip("/"))):
                raise ValueError(f"missing {rel}")
        out.append({"jpg": jpg, "webp": webp, "caption": str(photo.get("caption") or "")})
    return out


def safe_map(url):
    url = str(url or "").strip()
    if url.startswith("https://") or url.startswith("http://"):
        return url
    return ""


def validate(prop, index):
    if not isinstance(prop, dict):
        raise ValueError(f"property {index} is not an object")
    unknown = set(prop) - PUBLIC_KEYS
    forbidden = set(prop) & FORBIDDEN_KEYS
    if forbidden or unknown:
        raise ValueError(f"property {index}: keys not allowed in the public schema: {sorted(forbidden or unknown)}")
    if prop.get("approved") is not True:
        raise ValueError(f"property {index}: explicit approval required; private records must not enter this catalogue")
    code = str(prop.get("code") or "")
    if not re.fullmatch(r"[0-9]{3,12}", code):
        raise ValueError(f"property code must be 3–12 digits, got {code!r}")
    if prop.get("deal") not in DEALS:
        raise ValueError(f"{code}: deal must be sell, rent, or rahn")
    if prop.get("propertyType") not in TYPES:
        raise ValueError(f"{code}: propertyType is not recognized")
    if not present(prop.get("title")):
        raise ValueError(f"{code}: title is required")
    blob = []
    for key, value in prop.items():
        if key == "approved":
            continue
        if isinstance(value, list):
            blob.extend(str(item) for item in value)
        elif isinstance(value, dict):
            blob.extend(str(item) for item in value.values())
        elif value is not None:
            blob.append(str(value))
    for text in blob:
        if MOBILE_RE.search(ascii_digits(text)):
            raise ValueError(f"{code}: a public field looks like a mobile number; keep phones in the private database only")
    photo_paths(prop)
    return code


def load():
    raw = json.loads(read(DATA))
    if not isinstance(raw, list):
        raise ValueError("properties.json must be an array")
    codes = []
    for i, prop in enumerate(raw):
        code = validate(prop, i)
        if code in codes:
            raise ValueError(f"duplicate property code {code}")
        codes.append(code)
    return raw


def picture(jpg, webp, alt, attrs=""):
    return (
        f"<picture><source srcset=\"{esc(webp)}\" type=\"image/webp\">"
        f"<img src=\"{esc(jpg)}\" alt=\"{esc(alt)}\"{attrs}></picture>"
    )


def card_html(prop, level):
    photos = photo_paths(prop)
    href = f"/files/{prop['code']}/"
    if photos:
        media = picture(photos[0]["jpg"], photos[0]["webp"], photos[0]["caption"] or prop["title"], ' loading="lazy"')
    else:
        media = f'<img src="/assets/adaak-symbol-96.png" alt="" loading="lazy">'
    bits = []
    if pill(prop):
        bits.append(f'<span class="label">{esc(pill(prop))}</span>')
    bits.append(f"<h{level}>{esc(prop['title'])}</h{level}>")
    if lead(prop):
        bits.append(f"<p>{esc(lead(prop))}</p>")
    if specs_line(prop):
        bits.append(f'<p class="file-specs">{esc(specs_line(prop))}</p>')
    if card_price(prop):
        bits.append(f'<strong class="file-price">{esc(card_price(prop))}</strong>')
    code = f'<p class="file-specs">کد فایل {fa(prop["code"])}</p>'
    return f'<a class="file-card" href="{esc(href)}">{media}<div>{"".join(bits)}{code}</div></a>'


def home_inner(props):
    if not props:
        return (
            '<div class="empty">'
            '<p class="kicker">فایل‌ها و درخواست‌ها</p>'
            '<h2>فعلاً فایلی روی سایت منتشر نشده است</h2>'
            '<p>فهرست عمومی ملک خالی است. هیچ نمونه، قیمت یا عکسی اینجا گذاشته نشده. درخواست خرید یا اجاره را ثبت کنید، یا اگر ملکی برای فروش و اجاره دارید مشخصاتش را بفرستید.</p>'
            '<div class="btn-row"><a class="btn btn-navy" href="/darkhast-melk/">ثبت درخواست</a>'
            '<a class="btn btn-line" href="/sabt-file/">ثبت ملک</a>'
            '<a class="btn btn-line" href="/files/">صفحهٔ فایل‌ها</a></div></div>'
        )
    cards = "".join(card_html(prop, 3) for prop in props)
    return (
        '<p class="kicker">فایل‌ها و درخواست‌ها</p>'
        '<h2>فایل‌های منتشرشده</h2>'
        '<p class="section-lead">مشخصات و عکس فایل‌هایی که دفتر برای انتشار تأیید کرده است. نام مالک، تلفن مالک و پلاک در سایت نیست.</p>'
        f'<div class="file-grid">{cards}</div>'
        '<div class="btn-row" style="margin-top:18px"><a class="btn btn-navy" href="/darkhast-melk/">ثبت درخواست</a>'
        '<a class="btn btn-line" href="/sabt-file/">ثبت ملک</a>'
        '<a class="btn btn-line" href="/files/">همهٔ فایل‌ها</a></div>'
    )


def files_inner(props):
    if not props:
        return (
            '<nav class="crumb"><a href="/">خانه</a> / فایل‌ها و درخواست‌ها</nav>'
            '<div class="empty">'
            '<p class="kicker">فایل‌ها و درخواست‌ها</p>'
            '<h1>فعلاً فایلی روی سایت منتشر نشده است</h1>'
            '<p class="lead">هیچ فایل، عکس، قیمت یا نشانی ملکی در این صفحه نیست. اگر دنبال خرید یا اجاره هستید درخواست بدهید. اگر ملکی برای فروش یا اجاره دارید، مشخصات را برای دفتر بفرستید.</p>'
            '<div class="btn-row" style="justify-content:center"><a class="btn btn-navy" href="/darkhast-melk/">ثبت درخواست</a>'
            '<a class="btn btn-line" href="/sabt-file/">ثبت ملک</a>'
            '<a class="btn btn-line" href="tel:09126895443">تماس با دفتر</a></div></div>'
        )
    cards = "".join(card_html(prop, 2) for prop in props)
    return (
        '<nav class="crumb"><a href="/">خانه</a> / فایل‌ها و درخواست‌ها</nav>'
        '<p class="kicker">فایل‌ها و درخواست‌ها</p>'
        '<h1>فایل‌های منتشرشده</h1>'
        '<p class="lead">مشخصات، عکس و قیمت هر فایل در صفحهٔ خودش است. نام مالک، تلفن مالک و شمارهٔ واحد یا پلاک منتشر نمی‌شود.</p>'
        f'<div class="file-grid">{cards}</div>'
        '<div class="btn-row" style="justify-content:center;margin-top:18px"><a class="btn btn-navy" href="/darkhast-melk/">ثبت درخواست</a>'
        '<a class="btn btn-line" href="/sabt-file/">ثبت ملک</a>'
        '<a class="btn btn-line" href="tel:09126895443">تماس با دفتر</a></div>'
    )


def replace_marker(rel, name, inner):
    page = read(rel)
    pattern = rf"<!--{name}:start-->.*?<!--{name}:end-->"
    if not re.search(pattern, page, flags=re.S):
        raise ValueError(f"missing <!--{name}--> in {rel}")
    page = re.sub(pattern, f"<!--{name}:start-->{inner}<!--{name}:end-->", page, count=1, flags=re.S)
    write(rel, page)


def seo_title(prop):
    kind = type_label(prop)
    if kind and present(prop.get("areaM2")) and present(prop.get("area")):
        return f"{kind} {fa(prop['areaM2'])} متری {prop['area']} | املاک آداک"
    return f"{prop['title']} | املاک آداک"


def seo_description(prop):
    bits = [pill(prop)]
    if present(prop.get("areaM2")):
        bits.append(f"{fa(prop['areaM2'])} متری")
    if present(prop.get("area")):
        bits.append(f"در {prop['area']}")
    sentence = " ".join(bits)
    if prop.get("bedrooms") is not None and prop.get("bedrooms") != "":
        sentence += f"؛ {fa(prop['bedrooms'])} خواب"
    floor = floor_bits(prop)
    if floor:
        sentence += "، " + floor[0]
        if floor[1]:
            sentence += " " + floor[1]
    block = price_block(prop)
    if block and block[1]:
        sentence += f". {block[0]} {block[1]}"
    sentence += f". کد {fa(prop['code'])}. هماهنگی بازدید با املاک آداک."
    return sentence[:180]


def ld(obj):
    obj = dict(obj)
    obj.setdefault("@context", "https://schema.org")
    data = json.dumps(obj, ensure_ascii=False, separators=(",", ":")).replace("</", "<\\/")
    return '<script type="application/ld+json">' + data + "</script>"


def listing_schema(prop, photos):
    path = f"/files/{prop['code']}/"
    about = {"@type": SCHEMA_TYPES.get(prop.get("propertyType"), "Place"), "name": prop["title"]}
    if prop.get("bedrooms") is not None and prop.get("bedrooms") != "":
        about["numberOfBedrooms"] = prop["bedrooms"]
    if present(prop.get("areaM2")):
        about["floorSize"] = {"@type": "QuantitativeValue", "value": prop["areaM2"], "unitCode": "MTK"}
    locality = prop.get("area") or prop.get("city") or "کرج"
    about["address"] = {
        "@type": "PostalAddress",
        "addressLocality": locality,
        "addressRegion": "البرز",
        "addressCountry": "IR",
    }
    match = re.search(r"destination=([0-9.]+)(?:%2C|,)([0-9.]+)", safe_map(prop.get("mapLink")))
    if match:
        about["geo"] = {"@type": "GeoCoordinates", "latitude": float(match.group(1)), "longitude": float(match.group(2))}
    offers = offer_nodes(prop)
    listing = {
        "@type": "RealEstateListing",
        "name": seo_title(prop),
        "description": seo_description(prop),
        "url": SITE + path,
        "image": [SITE + photo["jpg"] for photo in photos],
        "provider": {"@id": SITE + "/#agency"},
        "mainEntity": about,
    }
    if offers:
        listing["offers"] = offers[0] if len(offers) == 1 else offers
    crumbs = {
        "@type": "BreadcrumbList",
        "itemListElement": [
            {"@type": "ListItem", "position": 1, "name": "خانه", "item": SITE + "/"},
            {"@type": "ListItem", "position": 2, "name": "فایل‌ها و درخواست‌ها", "item": SITE + "/files/"},
            {"@type": "ListItem", "position": 3, "name": prop["title"], "item": SITE + path},
        ],
    }
    return [listing, crumbs]


def offer_nodes(prop):
    seller = {"@id": SITE + "/#agency"}
    deal = prop.get("deal")

    def node(name, toman, business, unit=None):
        if not present(toman):
            return None
        offer = {
            "@type": "Offer",
            "name": name,
            "price": str(int(toman) * 10),
            "priceCurrency": "IRR",
            "availability": "https://schema.org/InStock",
            "businessFunction": business,
            "seller": seller,
            "url": f"{SITE}/files/{prop['code']}/",
        }
        if unit:
            offer["priceSpecification"] = {
                "@type": "UnitPriceSpecification",
                "price": offer["price"],
                "priceCurrency": "IRR",
                "unitText": unit,
            }
        return offer

    if deal == "sell":
        found = node("فروش", prop.get("priceToman"), "http://purl.org/goodrelations/v1#Sell")
        return [found] if found else []
    if deal == "rent":
        found = node("اجاره", prop.get("rentToman"), "http://purl.org/goodrelations/v1#LeaseOut", "ماه")
        return [found] if found else []
    nodes = [
        node("رهن", prop.get("depositToman"), "http://purl.org/goodrelations/v1#LeaseOut"),
        node("اجاره", prop.get("rentToman"), "http://purl.org/goodrelations/v1#LeaseOut", "ماه"),
    ]
    return [node for node in nodes if node]


def seo_block(prop, photos):
    title = seo_title(prop)
    desc = seo_description(prop)
    path = f"/files/{prop['code']}/"
    image = SITE + (photos[0]["jpg"] if photos else "/assets/og-adak.jpg")
    keywords = "، ".join(dict.fromkeys([
        title.split("|")[0].strip(),
        prop["title"],
        pill(prop),
        prop.get("area") or "",
        prop.get("city") or "کرج",
        "املاک آداک",
        "فایل املاک",
    ]))
    keywords = keywords.replace("، ، ", "، ").strip("، ")
    tags = [
        "<!--seo:start-->",
        f"<title>{esc(title)}</title>",
        f'<meta name="description" content="{esc(desc)}">',
        f'<meta name="keywords" content="{esc(keywords)}">',
        '<meta name="robots" content="index,follow,max-image-preview:large">',
        f'<link rel="canonical" href="{esc(SITE + path)}">',
        '<meta property="og:locale" content="fa_IR">',
        '<meta property="og:site_name" content="املاک آداک">',
        '<meta property="og:type" content="website">',
        f'<meta property="og:title" content="{esc(title)}">',
        f'<meta property="og:description" content="{esc(desc)}">',
        f'<meta property="og:url" content="{esc(SITE + path)}">',
        f'<meta property="og:image" content="{esc(image)}">',
        '<meta name="twitter:card" content="summary_large_image">',
        f'<meta name="twitter:title" content="{esc(title)}">',
        f'<meta name="twitter:description" content="{esc(desc)}">',
        f'<meta name="twitter:image" content="{esc(image)}">',
    ]
    tags += [ld(item) for item in listing_schema(prop, photos)]
    tags.append("<!--seo:end-->")
    return "".join(tags)


def gallery_html(photos):
    if not photos:
        return ""
    first = photos[0]
    total = fa(len(photos))
    label = f"{first['caption']} · ۱ از {total}" if first["caption"] else f"۱ از {total}"
    thumbs = []
    for i, photo in enumerate(photos):
        pressed = "true" if i == 0 else "false"
        thumbs.append(
            f'<button type="button" class="prop-thumb" aria-label="{esc(photo["caption"])}" aria-pressed="{pressed}" '
            f'data-caption="{esc(photo["caption"])}" data-jpg="{esc(photo["jpg"])}" data-webp="{esc(photo["webp"])}">'
            + picture(photo["jpg"], photo["webp"], "")
            + "</button>"
        )
    hero = picture(
        first["jpg"], first["webp"], first["caption"],
        ' data-hero width="853" height="1844" fetchpriority="high"',
    )
    return (
        '<section class="prop-gallery" aria-label="عکس‌های ملک" data-gallery>'
        f'<div class="prop-viewer"><button type="button" data-enlarge aria-label="بزرگ‌نمایی عکس">{hero}</button>'
        f'<span class="prop-caption" data-caption aria-live="polite">{esc(label)}</span></div>'
        f'<div class="prop-thumbs">{"".join(thumbs)}</div></section>'
        '<dialog class="prop-lightbox" data-lightbox aria-label="نمایش عکس ملک">'
        '<div class="prop-lightbox-tools"><button type="button" data-next>بعدی</button>'
        '<button type="button" data-prev>قبلی</button><button type="button" data-close autofocus>بستن</button></div>'
        '<img data-large alt=""></dialog>'
    )


def page_main(prop, photos):
    stats = []
    if present(prop.get("areaM2")):
        stats.append(f'<div class="prop-stat"><b>{fa(prop["areaM2"])} متر</b><span>زیربنا</span></div>')
    if prop.get("bedrooms") is not None and prop.get("bedrooms") != "":
        stats.append(f'<div class="prop-stat"><b>{fa(prop["bedrooms"])} خواب</b><span>تعداد اتاق</span></div>')
    floor = floor_bits(prop)
    if floor:
        sub = f"<span>{esc(floor[1])}</span>" if floor[1] else ""
        stats.append(f'<div class="prop-stat"><b>{esc(floor[0])}</b>{sub}</div>')
    price = price_block(prop)
    price_html = ""
    if price and price[1]:
        extra = f"<span>{esc(price[2])}</span>" if price[2] else ""
        price_html = f'<div class="prop-price"><small>{esc(price[0])}</small><strong>{esc(price[1])}</strong>{extra}</div>'
    features = "".join(f"<li>{esc(item)}</li>" for item in feature_items(prop))
    features_html = f'<ul class="prop-features">{features}</ul>' if features else ""
    hint = f'<p class="prop-hint">{esc(prop["statusNote"])}</p>' if present(prop.get("statusNote")) else ""
    visit = quote(f"سلام، برای بازدید فایل {prop['code']} ({prop['title']}) پیام می‌دهم")
    cta = (
        '<div class="btn-row prop-cta">'
        f'<a class="btn btn-navy" href="{PHONE_CTA}">تماس با دفتر</a>'
        f'<a class="btn btn-line" href="{WHATSAPP}?text={visit}" target="_blank" rel="noopener noreferrer">واتساپ</a>'
        '</div>'
    )
    location = ""
    map_url = safe_map(prop.get("mapLink"))
    if present(prop.get("locationText")) or map_url:
        text = f'<p>{esc(prop["locationText"])}</p>' if present(prop.get("locationText")) else ""
        link = f'<a class="btn btn-navy" href="{esc(map_url)}" target="_blank" rel="noopener noreferrer">مسیریابی در Google Maps</a>' if map_url else ""
        location = f'<section class="prop-location"><h2>موقعیت ملک</h2>{text}{link}</section>'
    note = f'<p class="prop-photonote">املاک آداک · {esc(prop["photoNote"])}</p>' if present(prop.get("photoNote")) else ""
    lead_html = f'<p class="prop-lead">{esc(lead(prop))}</p>' if lead(prop) else ""
    pill_html = f'<span class="prop-pill">{esc(pill(prop))}</span>' if pill(prop) else ""
    stats_html = f'<div class="prop-stats">{"".join(stats)}</div>' if stats else ""
    info = (
        '<div class="prop-info"><article class="prop-card">'
        f'<p class="prop-code">کد فایل: {fa(prop["code"])}</p>'
        f'{pill_html}{lead_html}<h1 class="prop-title">{esc(prop["title"])}</h1>'
        f'{stats_html}{price_html}{features_html}{hint}{cta}</article>'
        f'{location}{note}</div>'
    )
    return (
        f'<main id="main"><div class="wrap prop-page">'
        f'<nav class="crumb"><a href="/">خانه</a> / <a href="/files/">فایل‌ها و درخواست‌ها</a> / {esc(prop["title"])}</nav>'
        f'<div class="prop-shell">{gallery_html(photos)}{info}</div></div></main>'
    )


def render_page(prop):
    photos = photo_paths(prop)
    home = read("index.html")
    before, after = home.split("<body>", 1)
    header = after.split("<main", 1)[0]
    footer = after.split("</main>", 1)[1].split("</body>", 1)[0]
    footer = footer.replace(
        '<script src="/app.js" defer></script>',
        '<script src="/app.js" defer></script>\n<script src="/assets/property-gallery.js" defer></script>',
    )
    head = re.sub(r"<!--seo:start-->.*?<!--seo:end-->", seo_block(prop, photos), before, count=1, flags=re.S)
    page = head + "<body>" + header + page_main(prop, photos) + footer + "</body></html>\n"
    secret = str(prop.get("internalNotes") or "")
    if secret and secret in page:
        raise ValueError(f"{prop['code']}: internalNotes leaked into the page")
    if "internalNotes" in page:
        raise ValueError(f"{prop['code']}: internal field name leaked into the page")
    return page


def publish():
    self_check()
    props = load()
    live = {prop["code"] for prop in props}
    image_root = os.path.join(ROOT, "assets", "properties")
    if os.path.isdir(image_root):
        for name in os.listdir(image_root):
            if os.path.isdir(os.path.join(image_root, name)) and name not in live:
                raise ValueError(f"unapproved image directory: {name}")
    files_root = os.path.join(ROOT, "files")
    for name in os.listdir(files_root):
        path = os.path.join(files_root, name)
        if os.path.isdir(path) and re.fullmatch(r"[0-9]{3,12}", name) and name not in live:
            shutil.rmtree(path)
    published = []
    for prop in props:
        rel = f"files/{prop['code']}/index.html"
        write(rel, render_page(prop))
        photos = photo_paths(prop)
        published.append({
            "code": prop["code"],
            "path": f"/files/{prop['code']}/",
            "image": photos[0]["jpg"] if photos else "/assets/og-adak.jpg",
            "title": seo_title(prop),
        })
    replace_marker("index.html", "properties-home", home_inner(props))
    replace_marker("files/index.html", "properties-files", files_inner(props))
    print(f"build_properties: {len(published)} property page(s)")
    return published


def self_check():
    assert format_toman(40_000_000_000) == "۴۰ میلیارد تومان", format_toman(40_000_000_000)
    per = price_per_meter(40_000_000_000, 161)
    assert per == 248_450_000, per
    assert format_toman(per) == "۲۴۸ میلیون و ۴۵۰ هزار تومان", format_toman(per)
    assert format_toman(1_500_000_000) == "۱ میلیارد و ۵۰۰ میلیون تومان"
    assert format_toman(2_300_000) == "۲ میلیون و ۳۰۰ هزار تومان"
    assert format_toman(500_000) == "۵۰۰ هزار تومان"


if __name__ == "__main__":
    try:
        publish()
    except Exception as exc:
        print(f"build_properties: {exc}", file=sys.stderr)
        sys.exit(1)
