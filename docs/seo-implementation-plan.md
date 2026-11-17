# SEO implementation plan: ledobur.com

**Audience:** a coding agent working in this repository.
**Written:** 2026-11-17. **Owner contact:** the site owner (ask the user who launched you).
**Goal:** implement the SEO plan for ledobur.com (titanium ice augers, ООО «Титан-М», Izhevsk) in code: technical fixes, structured data, Yandex/Google product feeds, analytics, trust pages, and later a URL migration and landing pages.

Work phase by phase. Do not start a phase until the previous phase's "Definition of done" passes. Phase 4 has a calendar gate (not before 2027-03-01).

---

## 0. Read this first

### 0.1 What the site is

- Custom PHP, no framework, no Composer, no build step. Front controller `index.php` routes by exact path (`switch ($request_uri[0])`).
- Data lives in JSON files: `model/product.json` (10 products, 92 price configurations), `model/review.json` (136 reviews), `model/video.json`.
- `model/ProductService` loads products, `model/ReviewService` loads reviews. Views in `views/`, per-product bottom blocks in `products/{name}-bottom.php`.
- Product page: `/product?name={name}`. Without `name` it shows the catalog.
- Admin: `/login` → `/hive` (edits `product.json` via `ProductService::save()`).
- Production runs Apache with `.htaccess` (existing files are served directly; everything else goes to `index.php`).
- Front-end: Bootstrap 4, jQuery slim, Swiper, Plyr, ionicons from unpkg, `static/app.js` (the live script; `js/app.js` is an old copy, do not edit it).
- Analytics: Yandex Metrica `61852231`. A dead Universal Analytics tag `UA-162528404-1` (loaded twice).
- Demand is seasonal (peak Oct–Feb). Phases 1–3 are meant to ship during the current season; Phase 4 waits for the off-season.

### 0.2 Hard rules

1. **Never invent business facts.** Prices, weights, delivery costs and times, lead time, INN/OGRN, return terms and review sources come from the owner. Missing facts stay `null` in `model/shop.json` (task 2.1), and any output that needs them is skipped. Never output placeholder text like `{{…}}` or "TODO" in HTML, JSON-LD or feeds.
2. **Single source of truth.** Page HTML, JSON-LD, YML feed, Google feed and sitemap all read from `ProductService` / `ShopConfig`. Never hardcode a price, SKU or URL in a view or feed.
3. **Match the surrounding code:** `namespace model;` classes in `model/`, procedural views in `views/`, Bootstrap 4 classes, the indentation of the file you edit, Russian user-facing text. No new libraries, no Composer, no build tools.
4. **Escape everything:** `htmlspecialchars($s, ENT_QUOTES, 'UTF-8')` in HTML, `htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8')` in XML, `json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG)` for JSON-LD.
5. **Don't change the visual design** unless a task says so. When changing a heading level, keep the look with Bootstrap's `.h1`–`.h6` classes.
6. **Keep the order flow working.** The order form in `views/buttonOrder.php` + `initProductConfig()` in `static/app.js` must keep sending the same email. Keep `ProductConfig::toCode()` output format (`price&mode&diameter`) unchanged because JS parses it; add new data in new `data-*` attributes instead.
7. **No deploys, no external requests to the live site.** Do not request `https://ledobur.com/config.json` or any live URL. Do not log in to Yandex/Google accounts. Human-only steps are listed in section 7.
8. `php -l` every PHP file you touch. Run the task's acceptance checks before moving on.
9. Don't touch `model/dataUtil.php`, `js/app.js`, `model/product 1.json`, `model/product 2.json` (legacy). Don't delete them either; list them in the final report as cleanup candidates.

### 0.3 Local testing

```bash
cd <repo root>
php -S localhost:8000 index.php      # run in background
curl -s localhost:8000/product?name=sport | less
curl -sI 'localhost:8000/product?name=nope'
```

- The built-in server ignores `.htaccess`. Check `.htaccess` changes by careful review only, and say so in your report.
- `index.php` returns `false` for static file extensions so the built-in server serves them. `.xml` and `.yml` are not in that list, so `/sitemap.xml` and `/feeds/*.yml` reach the router. Keep it that way.
- `xmllint` is available on macOS for XML checks (`xmllint --noout file.xml`).

### 0.4 Owner inputs (blocking items have a safe default)

Collect these into `model/shop.json`. Until the owner answers, use the default and keep going.

| # | Input | Used by | Default until answered |
|---|---|---|---|
| O1 | Lead time in days (min/max) | page text, JSON-LD `handlingTime`, GMC handling time, YML `days`/`sales_notes` | `null` → omit those elements |
| O2 | Delivery cost and transit days in Russia; CIS delivery yes/no | JSON-LD `shippingDetails`, YML `delivery-options`, GMC shipping | `null` → omit |
| O3 | Pickup in Izhevsk: yes/no, lead time | YML `pickup-options` | `null` → omit |
| O4 | Return policy (days, who pays return shipping) — legal check by owner | JSON-LD `MerchantReturnPolicy`, returns page | `null` → omit |
| O5 | INN, OGRN | about page, JSON-LD `taxID` | `null` → omit |
| O6 | Weight (kg) per configuration | page specs, JSON-LD, feeds | `null` → omit |
| O7 | Which reviews were collected on this site vs copied from tiu.ru | `AggregateRating` | rating markup **off** (`features.aggregateRating = false`) |
| O8 | Default rotation of configs with no `mode` (left?) | names in feeds | don't state rotation for those configs |
| O9 | Wording of the price note that replaces "Не является публичной офертой…" | product page | use the text in task 2.4, flag for approval |
| O10 | GA4 measurement ID | analytics | `null` → no GA4 tag |
| O11 | Product photos (the 3 шнек models share one image) | images, feeds | keep current images |
| O12 | Review list: show all ratings or only 4–5★ | `/review` listing | show all (see task 2.6) |

---

## Phase 1 — Fixes that can't wait (season, ~2–3 days)

### 1.1 Block public access to data files and partials

**Why:** `config.json` (admin username + password, plain text) is in the web root, and Apache serves any existing file. `model/*.json` and `views/*.php` are also reachable directly.

**Files:** `.htaccess`, `views/login.php`.

**Steps:**
1. At the very top of `.htaccess`, before `# BEGIN WordPress`, add:
   ```apache
   <FilesMatch "\.(json|md|sh|lock|log)$">
       Require all denied
   </FilesMatch>

   RewriteEngine On
   RewriteRule ^(model|views|products|docs|cgi-bin)/ - [F,L]
   RewriteRule ^config\.json$ - [F,L]
   ```
   Note: no file under `static/` with `.json` is fetched by the front end (`static/product.json` is unused; verify with `grep -rn "product.json" static views`). If you find a front-end `fetch()` of a `.json` file, exclude that path and say so.
2. Add a www → non-www redirect right after the existing HTTPS redirect:
   ```apache
   RewriteCond %{HTTP_HOST} ^www\.(.+)$ [NC]
   RewriteRule ^ https://%1%{REQUEST_URI} [R=301,L]
   ```
3. Do not move `config.json` (hosting layout unknown). `views/login.php` keeps reading `__DIR__ . "/../config.json"`.
4. In the final report, tell the owner to change the admin password after deploying, because the old one may have been exposed.

**Acceptance:** `.htaccess` reviewed line by line; `php -l` not applicable. State in the report that it was not tested under Apache.

### 1.2 Fix the admin save that corrupts `product.json`

**Why:** `ProductService::save()` does `json_encode($this->products)`, which writes a `productConfig` key, while the loader reads `configs`. Any save from `/hive` leaves every product with zero configurations. `hive.php` also writes a non-existent product-level `price` and uses the deprecated `FILTER_SANITIZE_STRING`.

**Files:** `model/productService.php`, `model/product.php`, `model/productConfig.php`, `views/hive.php`.

**Steps:**
1. Add `toArray()` to `ProductConfig` and `Product` that produce exactly the shape the loader reads (`name`, `displayName`, `shortDescription`, `description`, `isNew`, `configs: [{price, diameter, mode?, preferred?}]`). Omit `mode`/`preferred` when null, as in the current file. Phase 2 adds more fields; `toArray()` must round-trip every field the loader knows, and the loader must keep unknown keys it doesn't model (store the raw item array on the product and merge it in `toArray()`), so nothing gets lost.
2. `save()` writes `array_map(fn($p) => $p->toArray(), $this->products)` with `JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT`, and writes atomically: to `product.json.tmp`, then `rename()`. Before overwriting, copy the current file to `model/product.backup.json`.
3. In `hive.php`: remove the product-level price field and the `$existing->price` assignment. Replace `FILTER_SANITIZE_STRING` with `trim(strip_tags(...))`. Keep the existing fields.
4. (Price editing per configuration is added in task 2.3.)

**Acceptance:**
- Write a throwaway script in the scratchpad (not in the repo) that loads `ProductService`, calls `save()` to a temp copy (point it at a copy of `product.json`), reloads it, and asserts the 10 products and 92 configs are identical to the original. Run it.
- `php -l` on all touched files.

### 1.3 One `<h1>` per page and `lang="ru"`

**Why:** every page has two `<h1>Титан-М</h1>` (the header contacts block is included twice: desktop and mobile). Product names are `<h2>`. The page language is set to English.

**Files:** `views/header/head.php`, `views/header/contacts.php`, `views/pageProduct.php`, `views/pageHome.php`, `views/pageReview.php`, `views/pageVideo.php`, `static/styles.css` (only if a selector depends on `h1`).

**Steps:**
1. `head.php`: `<html lang="ru">`.
2. `contacts.php:14`: change `<h1 class="my-3 mr-5 align-self-center logo-title">Титан-М</h1>` to `<span class="h1 d-block my-3 mr-5 align-self-center logo-title">Титан-М</span>`. Check `static/styles.css` for `h1` / `.logo-title h1` selectors and adjust so it looks the same.
3. Product page (`pageProduct.php`): both branches of the product name `<h2 class="mt-4 mb-2 font-weight-bold" …>` become `<h1 class="h2 mt-4 mb-2 font-weight-bold">{seoName}</h1>`. Until task 2.2 adds `seoName`, keep the current text. Remove the `itemprop="name"` attribute (microdata is removed in 2.5 anyway).
4. Catalog (`/product` without a valid product): output `<h1 class="h2 text-center mt-4 mb-3">Титановые ледобуры и шнеки — каталог</h1>` before `include_once "productOfferView.php"`.
5. Home (`pageHome.php`): add `<h1 class="h3 text-center mt-5 mb-0">Титановые ледобуры Ильяса Мусеева от производителя</h1>` right after `include_once "header.php";`, inside a `container` div.
6. `/review`: `<h2 class="text-center mb-5">Отзывы покупателей</h2>` → `<h1 class="h2 text-center mb-5">…</h1>`. `/video`: same for "Видео покупателей".

**Acceptance:** for `/`, `/product`, `/product?name=sport`, `/review`, `/video`:
```bash
curl -s localhost:8000/product?name=sport | grep -c '<h1'   # → 1
curl -s localhost:8000/ | grep -o '<html lang="[a-z]*"'      # → lang="ru"
```

### 1.4 Page meta, canonical, robots, and 404 for unknown products

**Why:** product meta descriptions are the raw spec text (with `\r\n` and `&#34;`), the catalog reuses the home title, no page has a canonical, and `/product?name=unknown` returns 200 with the catalog (a soft 404).

**Files:** `model/pageMeta.php`, `model/productService.php`, `views/header/head.php`, `views/pageProduct.php`, `views/404.php`, `views/hive.php`, `views/login.php`, `index.php`.

**Steps:**
1. Extend `PageMeta` with `canonical` (absolute URL), `robots` (default `index, follow`), `ogImage` (absolute URL or null). Keep the constructor backward compatible (new params optional).
2. Create one function that builds the meta for the current request, e.g. `model\SeoMeta::forRequest(ProductService $ps, ReviewService $rs): PageMeta`, and use it in `head.php` instead of the inline `if/else` block. Base URL `https://ledobur.com` (from `ShopConfig` once task 2.1 exists; a class constant until then).
3. Templates (Russian, final text). `{minPrice}` is formatted with `number_format($p, 0, '.', ' ')`. Collapse whitespace, strip tags, decode entities in all source strings before inserting. If a title exceeds 70 characters, drop the ` | Ледобуры Мусеева` suffix.

   | Route | Title | Description | Canonical |
   |---|---|---|---|
   | `/` | `Титановые ледобуры Мусеева от производителя \| ООО «Титан-М», Ижевск` | `Лёгкие титановые ледобуры и шнеки от производителя: {N} моделей, диаметр от {dMin} до {dMax} мм, цены от {minPrice} ₽. Изготовление под заказ, доставка по России и СНГ, гарантия 1 год.` | `https://ledobur.com/` |
   | `/product` (catalog) | `Каталог титановых ледобуров и шнеков — цены от {minPrice} ₽ \| Ледобуры Мусеева` | `Все модели титановых ледобуров Мусеева: «Стандарт», «Спорт», «Телескоп», «Арктика», под головки Mora и Heinola, шнеки под шуруповёрт. Цены от {minPrice} ₽.` | `https://ledobur.com/product` |
   | `/product?name=X` | `{seoName} — цена от {minPrice} ₽ \| Ледобуры Мусеева` | `{seoName} от производителя (Ижевск): диаметр {dMin}–{dMax} мм{, длина шнека {augerLength} мм}{, вес от {wMin} кг}. Изготовление под заказ{ за {leadMin}–{leadMax} дней}, доставка по России и СНГ, гарантия 1 год.` | `https://ledobur.com/product?name=X` (never `d`/`mod`/utm) |
   | `/review` | `Отзывы о титановых ледобурах Мусеева — {n} отзывов покупателей` | `{n} отзывов рыбаков о титановых ледобурах и шнеках ООО «Титан-М»: вес, бурение, надёжность.` | `https://ledobur.com/review` |
   | `/review?product=X` (valid X) | `{seoName}: отзывы покупателей ({n})` | `Отзывы покупателей о товаре «{seoName}»: {n} отзывов, средняя оценка {rating} из 5.` | `https://ledobur.com/review?product=X` |
   | `/video` | `Видео титановых ледобуров Мусеева в работе` | `Видео покупателей: титановые ледобуры и шнеки ООО «Титан-М» на рыбалке.` | `https://ledobur.com/video` |
   | 404 | `Страница не найдена \| Ледобуры Мусеева` | — | none; `robots = noindex, follow` |
   | `/hive`, `/login` | unchanged | — | none; `robots = noindex, nofollow` |

   Parts in `{…}` braces with a leading comma are optional: render them only when the value is known. `{n}` is the real count from `ReviewService` (not the hardcoded "Более 70"). Before task 2.2 adds `seoName`, derive it from `shortDescription` by replacing `"…"` with `«…»` and ` - ` with a space.
4. `head.php` outputs:
   ```html
   <title>…</title>
   <meta name="description" content="…">
   <link rel="canonical" href="…">           <!-- when canonical is set -->
   <meta name="robots" content="…">          <!-- only when not "index, follow" -->
   ```
   Remove the `ООО "Титан-М" - ` title prefix.
5. **404 for unknown products.** `head.php` is included at the top of `pageProduct.php`, so the status must be decided before any output. At the very top of `pageProduct.php` (before `include_once "header/head.php"`), resolve the product. If the query has a `name` parameter that doesn't match a product, `http_response_code(404); require __DIR__ . '/404.php'; return;`. Do the same in `pageReview.php` for an unknown `product` parameter. `/product` with no `name` stays 200 (catalog).
6. `hive.php` and `login.php`: first line after `<?php`: `header('X-Robots-Tag: noindex, nofollow');`.

**Acceptance:**
```bash
curl -sI 'localhost:8000/product?name=nope' | head -1           # → 404
curl -sI 'localhost:8000/review?product=nope' | head -1         # → 404
curl -s  'localhost:8000/product?name=sport&d=130&utm_source=x' | grep canonical
#   → <link rel="canonical" href="https://ledobur.com/product?name=sport">
curl -s  localhost:8000/product?name=standard | grep -E '<title>|name="description"'
#   → no "\r", no "&#34;", no "ООО \"Титан-М\" -" prefix
curl -sI localhost:8000/hive | grep -i x-robots-tag
```
Also check every product: titles are unique across `/`, `/product` and all 10 product pages.

### 1.5 robots.txt

**File:** `robots.txt`. Replace the whole file with:

```
User-agent: *
Disallow: /hive
Disallow: /login
Disallow: /logout
Disallow: /model/
Disallow: /views/
Disallow: /products/
Disallow: /cgi-bin/
Disallow: /docs/

User-agent: Yandex
Disallow: /hive
Disallow: /login
Disallow: /logout
Disallow: /model/
Disallow: /views/
Disallow: /products/
Disallow: /cgi-bin/
Disallow: /docs/
Clean-param: utm_source&utm_medium&utm_campaign&utm_content&utm_term&yclid&ysclid&gclid&_openstat&from
Clean-param: d&mod /product

Sitemap: https://ledobur.com/sitemap.xml
```

`Crawl-delay` and `Host` are removed on purpose (ignored by Google, unsupported by Yandex since 2018). `/static/`, `/images/`, `/js/` must stay crawlable (CSS/JS are needed for rendering).

**Acceptance:** file matches; `curl -s localhost:8000/robots.txt` serves it.

### 1.6 Dynamic sitemap

**Why:** the static `sitemap.xml` lists 6 of 10 products, has `lastmod` from 2021, and Apache serves the static file directly (so a route would never run while the file exists).

**Files:** delete `sitemap.xml`; add `views/sitemap.php`; add `case '/sitemap.xml':` to `index.php`.

**Steps:**
1. `views/sitemap.php` sends `Content-Type: application/xml; charset=utf-8` and outputs a `<urlset>` with: `/`, `/product`, every product `/product?name=X` (escape `&` if more params ever appear), `/review`, `/video`, and (from Phase 3) every published trust page.
2. `<lastmod>`: per product, its `updatedAt` (task 2.2) or, until then, `filemtime(model/product.json)`, in W3C format (`date('c', …)`). For `/review`: `filemtime(model/review.json)`. Omit `priority` and `changefreq`.
3. Delete the static `sitemap.xml`.

**Acceptance:**
```bash
curl -s localhost:8000/sitemap.xml > /tmp/s.xml && xmllint --noout /tmp/s.xml
grep -c '<loc>' /tmp/s.xml     # → 14 (1 + 1 + 10 + 2) before Phase 3
```
(Use the scratchpad directory instead of `/tmp` if your environment provides one.)

### 1.7 Analytics and head clean-up

**Files:** `views/header/head.php`, `views/footer.html`, `views/header.php`.

**Steps:**
1. Remove both Universal Analytics snippets (`UA-162528404-1`): the `<script async src=…gtag/js?id=UA-…>` in `head.php` and the gtag block + script in `footer.html`. Keep the Yandex Metrica block.
2. GA4: render a GA4 snippet only when `ShopConfig::ga4MeasurementId` is set (task 2.1; skip until then and note it).
3. Remove `<script src="/js/lqip-posters.js" defer></script>` — the file doesn't exist (404 on every page); its poster logic already lives in `static/app.js`.
4. Hero preloads (`header-bur.webp`, `bur-cover.jpg`, `schneck-cover.jpg`) are output on every page. Output them only when the path is `/`. Also check which hero file is actually used: `views/header.php` uses `header-bur.jpg` as background while `header-bur.webp` is preloaded. Make them the same: switch the background to `image-set(url('../images/header-bur.webp') type('image/webp'), url('../images/header-bur.jpg') type('image/jpeg'))` with a plain `url(...jpg)` declaration before it as fallback, and keep the WebP preload. Find where `bur-cover.jpg`/`schneck-cover.jpg` are used (`grep -rn "bur-cover\|schneck-cover" views static`); if they are below the fold, remove their preloads.
5. Fonts: `<link … rel="stylesheet" async>` — `async` does nothing on `<link>`. Add `<link rel="preconnect" href="https://fonts.googleapis.com">` and `<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>` before it and remove the `async` attributes from all `<link>` tags.

**Acceptance:** load `/` and `/product?name=sport` locally; `grep -c "UA-162528404" ` over the HTML → 0; no `lqip-posters` reference; preload tags present only on `/`.

### Phase 1 definition of done
All acceptance checks in 1.1–1.7 pass; `php -l` clean on touched files; the order form still opens and the selected configuration still fills the modal (click through in a browser or check the HTML/JS paths are untouched). Write a short Phase 1 report: what changed, what was not testable locally (`.htaccess`), and owner actions (change password).

---

## Phase 2 — Data model, structured data, feeds, e-commerce (season, ~1–2 weeks)

### 2.1 `model/shop.json` + `ShopConfig`

**Files:** new `model/shop.json`, new `model/shopConfig.php`.

`model/shop.json` (blocked from the web by task 1.1). Fill in only what is already published on the site; leave the rest `null`:

```json
{
  "baseUrl": "https://ledobur.com",
  "brand": "Титан-М",
  "siteName": "Ледобуры Мусеева",
  "legalName": "ООО «Титан-М»",
  "director": "Мусеев Ильяс Миннигалиевич",
  "inn": null,
  "ogrn": null,
  "phone": "+79128571728",
  "email": "imuseev@mail.ru",
  "address": { "street": "ул. Пушкинская, 268", "city": "Ижевск", "postalCode": "426008", "country": "RU" },
  "warrantyMonths": 12,
  "leadTimeDays": { "min": null, "max": null },
  "shipping": { "countries": ["RU"], "costRub": null, "transitDays": { "min": null, "max": null } },
  "pickup": { "enabled": null, "costRub": 0 },
  "returns": { "days": null, "buyerPaysShipping": null },
  "metricaId": 61852231,
  "ga4MeasurementId": null,
  "googleProductCategory": null,
  "features": {
    "aggregateRating": false,
    "pages": { "dostavka-i-oplata": false, "garantiya-i-vozvrat": false, "o-kompanii": false }
  }
}
```

`model\ShopConfig` loads it once (static cache) and exposes typed getters, plus helpers: `hasLeadTime()`, `hasShipping()`, `hasReturns()`, `url($path)` (absolute URL). Replace the base URL constant from task 1.4 with `ShopConfig`.

**Acceptance:** `php -r 'require "model/shopConfig.php"; var_dump(model\ShopConfig::get()->url("/product"));'` prints `https://ledobur.com/product`.

### 2.2 Extend `product.json`

**Files:** `model/product.json`, `model/product.php`, `model/productConfig.php`, `model/productService.php`.

Add these fields. Edit the JSON with a script (keep it in the scratchpad), not by hand, and validate afterwards.

**Per product:**

| Field | Value |
|---|---|
| `code` | `STD` standard, `SPT` sport, `TEL` telescopic, `ARC` arctica, `HNL` heinola, `NOVA` novasystem, `SHN` schnecke, `SHNH` schnecke-heinola, `SHNM` schnecke-mora, `FORK` fork |
| `seoName` | standard `Ледобур титановый «Стандарт»`; sport `Ледобур титановый «Спорт»`; telescopic `Ледобур титановый «Телескоп»`; arctica `Ледобур титановый телескопический «Арктика»`; heinola `Ледобур титановый под головку Heinola (Рапала)`; novasystem `Ледобур титановый под головку Mora Nova System`; schnecke `Шнек титановый под ножи «Тонар», «Неро»`; schnecke-heinola `Шнек титановый под головку Heinola (Рапала)`; schnecke-mora `Шнек титановый под головки Mora, «Айсберг»`; fork `Вилы титановые усиленные` |
| `category` | `ice-auger` (standard, sport, telescopic, arctica, heinola, novasystem), `auger-flight` (the 3 schnecke), `fork` |
| `subcategory` | `knives-tonar-nero` (standard, sport, telescopic, arctica), `head-heinola` (heinola), `head-mora` (novasystem), `flight-knives` (schnecke), `flight-heinola` (schnecke-heinola), `flight-mora` (schnecke-mora), `fork` (fork) |
| `specs` | object parsed from the existing `description` lines where the numbers are explicit: `augerLengthMm`, `flightLengthMm`, `knives`, `head`. Only values literally present in the description; otherwise omit the key |
| `updatedAt` | ISO 8601 timestamp; set to now for this migration; `save()` updates it for edited products |

**Per configuration:**

| Field | Value |
|---|---|
| `mod` | slug from the table below |
| `sku` | `{code}-{diameter}-{MODCODE}`, e.g. `SPT-130-R`; for `base` omit the suffix: `SPT-130` |
| `weightKg` | `null` (owner input O6) |

Mode → `mod` / `MODCODE`:

| Product(s) | `mode` value | `mod` | MODCODE |
|---|---|---|---|
| any | *(none)* | `base` | — |
| standard, sport, telescopic, arctica | `Правое вращение` | `right` | `R` |
| telescopic, arctica | `Правое вращение «НА ОСИ»` | `right-axis` | `RA` |
| standard | `Северный (шнек 700 мм)` | `north` | `N` |
| heinola | `Стандартный` / `Спортивный` / `Телескопический` | `standard` / `sport` / `telescopic` | `STD` / `SP` / `TEL` |
| novasystem | `Спортивный` / `Спортивный (Mora Ice Bee)` | `sport` / `sport-icebee` | `SP` / `SPIB` |
| novasystem | `Телескопический` / `Телескопический (НА ОСИ)` / `Телескопический (Mora Ice Bee)` | `telescopic` / `telescopic-axis` / `telescopic-icebee` | `TEL` / `TELA` / `TELIB` |
| novasystem | `Арктика` / `Арктика (НА ОСИ)` / `Арктика (Mora Ice Bee)` | `arctica` / `arctica-axis` / `arctica-icebee` | `ARC` / `ARCA` / `ARCIB` |
| schnecke | `Левого вращения, 1000/800 мм` | `left` | `L` |
| schnecke | `Правого вращения 1000/800 мм` | `right` | `R` |
| schnecke | `…, ножи «Тонар»` | `right-tonar` | `RT` |
| schnecke | `…, ножи «Неро», выполнены «Скосы» и установлен центральный нож` | `right-nero` | `RN` |
| schnecke-mora | `Mora Nova System` / `Mora Ice Bee` / `Mora Strikemaster Lite-Flite` / `«Айсберг»` | `nova` / `icebee` / `strikemaster` / `aysberg` | `NS` / `IB` / `SM` / `AYS` |
| fork | (mode holds a size description) | `base` | — |

Data typos to fix while migrating (report them): `Моra` with a Cyrillic «М» → Latin `Mora` (novasystem modes); `Mora Ice Ice Bee` → `Mora Ice Bee` (schnecke-mora).

Then:
1. Load the new fields in `ProductService` / `Product` / `ProductConfig`. Make sure `toArray()` (task 1.2) round-trips them.
2. Add helpers: `Product::getMinPrice()`, `getDiameterRange()`, `getWeightRange()` (null if no weights), `getConfig($d, $mod)`, `ProductConfig::variantName(Product $p)` → `"{seoName} {diameter} мм"` plus `", {mode in lowercase}"` unless `mod` is `base`. For the fork, `variantName` is just `seoName`.
3. Validation script (scratchpad): 10 products, 92 configs, every `sku` unique, every `(diameter, mod)` unique within a product, every product has `seoName`, `code`, `category`.

**Acceptance:** validation script passes; every page still renders (`curl` the 10 product URLs → 200, no PHP warnings in server output).

### 2.3 Admin: edit configuration prices

**Files:** `views/hive.php`, `model/productService.php`.

Add a table per product in `/hive` with one row per configuration: diameter, mode (read-only), price (editable integer input), weight kg (editable, optional decimal). On save: validate integers > 0, update the configs, set `updatedAt`, call `save()`. Keep the existing text fields.

**Acceptance:** log in locally (credentials from `config.json`), change one price, check `/product?name=…` and `/feeds/yandex.yml` (after 2.7) show the new price, then change it back. Diff `product.json` against the backup: only the intended fields changed.

### 2.4 Variant URLs and server-rendered price

**Why:** today the price span `#productPriceLabel` is empty until the visitor clicks a configuration, so there is no price in the HTML at all. Feeds need one landing URL per configuration that shows that configuration's price.

**Files:** `views/pageProduct.php`, `views/buttonOrder.php`, `static/app.js`, `model/productService.php`.

**Steps:**
1. `ProductService::getSelectedConfig(Product $p)`: reads `d` and `mod` from the query (`mod` defaults to `base`); returns the matching config or, if none matches, `getPreferredConfig()`. Invalid `d`/`mod` → preferred config, still HTTP 200 (canonical already points to the base URL).
2. `pageProduct.php`: render the selected config server-side:
   - the dropdown button text (`#productConfigDropdown`) = `toDisplay()` of the selected config instead of «Выбрать»;
   - the matching table row gets `class="table-active"`;
   - every row gets `data-d="{diameter}" data-mod="{mod}"` (keep `data-value` = `toCode()` unchanged).
3. `buttonOrder.php`: use the selected config instead of `getPreferredConfig()` for `$orderProductValue`, `#modalOrderPrice`, and render the price into `#productPriceLabel` as `{formatted price} ₽` (e.g. `21 800 ₽`). Also prefill `#modalOrderConfigCode`, `#modalOrderConfigMode`, `#modalOrderConfigPrice` for the selected config, matching what `initProductConfig()` would set on click.
4. `static/app.js` `initProductConfig()`: after a row click, also `history.replaceState(null, "", "?name=" + name + "&d=" + d + (mod !== "base" ? "&mod=" + mod : ""))`. Read `name` from the current URL. Make the JS price label format match the server (`₽` with a space thousands separator) so the label doesn't change style on first click.
5. Replace the note at `pageProduct.php:217` («Цена за конфигурацию. Не является публичной офертой…») with:
   > Цена указана за выбранную конфигурацию. Дополнительные опции по согласованию с покупателем рассчитываются отдельно.

   Flag it as owner input O9 in the report.
6. Under the price, add a line built from `ShopConfig`: `Изготовление под заказ{: {min}–{max} дней}. Доставка по России и СНГ. Гарантия {warrantyMonths/12} год.` Link «Доставка» and «Гарантия» to the trust pages once they're published (Phase 3).

**Acceptance:**
```bash
curl -s 'localhost:8000/product?name=sport&d=150&mod=right' | grep -o 'id="productPriceLabel">[^<]*'
#   → 23 500 ₽
curl -s 'localhost:8000/product?name=sport' | grep -o 'id="productPriceLabel">[^<]*'
#   → 20 400 ₽  (preferred config)
curl -s 'localhost:8000/product?name=sport&d=999' | grep -c 'productPriceLabel">20 400'   # → 1
```
And in a browser: clicking a row updates price, URL and the order modal; submitting the form still sends the right product string (check the hidden input value).

### 2.5 Remove microdata, add JSON-LD

**Files:** new `model/structuredData.php`; `views/pageProduct.php`, `views/buttonOrder.php`, `views/components/productPicture.php`; `views/header/head.php` or `views/footer.html` (place to print the script); `views/pageHome.php`.

**Steps:**
1. Remove every `itemscope`, `itemtype`, `itemprop` attribute and the `<meta itemprop=…>` tags in `pageProduct.php`, `buttonOrder.php`, `components/productPicture.php`. (`views/header/buttonOrder.php` looks unused: confirm with grep; if unused, leave it and list it as a cleanup candidate.)
2. `model\StructuredData` with static builders returning PHP arrays:
   - `organization()` → `@type Organization`, `@id {baseUrl}/#org`, `name` = brand, `legalName`, `url`, `logo` (`/images/favicon/favicon-270.png`, absolute), `telephone`, `email`, `address` (`PostalAddress`), `taxID` only if `inn` set, `hasMerchantReturnPolicy` → `{"@id": "{baseUrl}/#returns"}` only if returns are set.
   - `returnPolicy()` (only if `hasReturns()`): `MerchantReturnPolicy`, `@id {baseUrl}/#returns`, `applicableCountry: "RU"`, `returnPolicyCategory: https://schema.org/MerchantReturnFiniteReturnWindow`, `merchantReturnDays`, `returnMethod: https://schema.org/ReturnByMail`, `returnFees`: `https://schema.org/ReturnShippingFees` if buyer pays, else `https://schema.org/FreeReturn`, `merchantReturnLink` (only once the returns page is published).
   - `breadcrumb(array $items)` → `BreadcrumbList`; the last item has no `item` URL.
   - `productGroup(Product $p, ?ReviewRating $r)` → `ProductGroup` with `@id {canonical}#group`, `name` = seoName, `description` (clean text from `description`), `url` = canonical, `image` (absolute), `brand {Brand, name}`, `manufacturer {"@id": "#org"}`, `material: "Титановый сплав"` (not for the fork if its description doesn't say so — it does: «высокопрочного титанового сплава»), `productGroupID` = code, `variesBy: ["https://schema.org/size"]`, `aggregateRating` only if `features.aggregateRating` and `$r` has count > 0, and `hasVariant`: one `Product` per config with `sku`, `mpn` (= sku), `name` = `variantName()`, `size` = `"{d} мм"` plus `" · {mode}"` unless base, `image`, `weight` (`QuantitativeValue`, `unitCode KGM`) only if `weightKg`, `additionalProperty` (`Диаметр лунки` with `unitCode MMT`, plus `Модификация` = mode if not base), and `offers`: `Offer` with `url` = variant URL (`/product?name=X&d=D[&mod=M]`, absolute), `price` (number), `priceCurrency: "RUB"`, `availability: https://schema.org/InStock`, `itemCondition: https://schema.org/NewCondition`, `seller {"@id": "#org"}`, `hasMerchantReturnPolicy` (if set), `shippingDetails` (`OfferShippingDetails` with `shippingRate`, `shippingDestination {DefinedRegion, addressCountry RU}`, `deliveryTime` with `handlingTime` and `transitTime` in `DAY`) only if `hasShipping()` and `hasLeadTime()`.
   - `render(array $graphNodes)` → `<script type="application/ld+json">` with `{"@context": "https://schema.org", "@graph": [...]}`.
3. Output:
   - every page: `organization()` (+ `returnPolicy()` when set);
   - product page: + `breadcrumb([Главная → /, Ледобуры|Шнеки|Вилы → /product, seoName])` + `productGroup()`;
   - `/review`, `/video`, `/product`: + breadcrumb.
4. Visible breadcrumbs in `pageProduct.php` must match: «Главная › Каталог › {seoName}» (currently the last crumb is always «Ледобуры», even for шнеки and вилы).

**Acceptance:**
- Scratchpad script: fetch each product page, extract the JSON-LD, `json_decode` it, and assert: `@graph` contains `ProductGroup`; variant count = config count; every `offers.price` equals the config price; every `offers.url` is absolute and returns 200 locally with the same price in `#productPriceLabel`; no `null` values or empty strings anywhere in the graph.
- `grep -rn "itemprop\|itemscope" views products` → no matches (except files confirmed unused).
- Report: the owner must run Google's Rich Results Test and the Yandex structured-data validator on the live site after deploy (section 7).

### 2.6 Fix review attribution and rating

**Why:** the rating counts only 4–5★ reviews (`getReviewRating(4, …)`); 92 of 136 reviews have no product and are assigned by `id % 7`, `id % 8` or default to «standard»; some reviews were copied from tiu.ru. None of that may go into rating markup.

**Files:** `model/reviewService.php`, `model/review.php`, `model/review.json`, `views/pageProduct.php`, `views/productOfferDesktopView.php`, `views/productOfferMobileView.php`, `views/pageReview.php`, new `views/productReviews.php`.

**Steps:**
1. `ReviewService` constructor: a review's product is `$item["product"]` if set, otherwise `null`. Delete the `id % 7` / `id % 8` / default-`standard` logic.
2. Add a `source` field to `review.json` entries: leave it absent for now (owner input O7). `Review::isOnSite()` returns true only when `source === "site"`.
3. `getReviewRating($productName)`: count all ratings 1–5 for that product, excluding seller comments (`isSeller()`). Remove the `$ratingMin` parameter (update the three callers). Keep the star HTML logic but base it on a 0–5 scale (full, half, empty stars).
4. Rating markup (`aggregateRating` in 2.5) uses a separate `getMarkupRating($productName)` that counts only `isOnSite()` reviews, and is output only when `features.aggregateRating` is true. The visible rating shown next to the stars on the product page must then equal the markup rating: when markup is on, display `getMarkupRating`.
5. `Review::getRatingElement()` text: 5 «Отлично», 4 «Хорошо», 3 «Удовлетворительно», 2 «Плохо», 1 «Очень плохо» (today anything not 4 says «Отлично»).
6. `/review` listing: default to showing all ratings (owner input O12): `getReviews(1, …)`. Reviews with `product = null` show in the general list; the product menu (`getMenu`) counts only reviews with a product.
7. New partial `views/productReviews.php`: on the product page, after the bottom block, render the 5 newest reviews for that product (author, date, stars, text, seller replies indented as on `/review`) and a link «Все отзывы ({n})» → `/review?product=X`. Skip the block if there are none.
8. Review form `#modalReviewProduct`: generate the `<option>`s from `ProductService` (all 10 products, value = name, label = seoName). New submissions should end up with `"source": "site"` when the owner adds them to `review.json`; mention this in the report.

**Acceptance:** sport's displayed rating = mean of all its ratings (verify with a scratchpad script over `review.json`); `grep -n "% 7\|% 8" model/reviewService.php` → nothing; with `features.aggregateRating = false`, no `aggregateRating` in any JSON-LD.

### 2.7 Yandex YML feed

**Files:** new `views/feedYml.php`; `index.php` (`case '/feeds/yandex.yml':`).

Spec:
- Header `Content-Type: application/xml; charset=utf-8`.
- `<yml_catalog date="{max updatedAt, format Y-m-d\TH:iP}">` → `<shop>` with `name` (brand), `company` (legalName), `url` (baseUrl + `/`), `currencies` (`<currency id="RUR" rate="1"/>`).
- `<categories>`: `1` Ледобуры титановые; `11` Ледобуры под ножи Тонар/Неро (parent 1); `12` Ледобуры под головку Heinola (parent 1); `13` Ледобуры под головку Mora Nova System (parent 1); `2` Шнеки титановые под шуруповёрт; `21` Шнеки под ножи Тонар/Неро (parent 2); `22` Шнеки под головку Heinola (parent 2); `23` Шнеки под головки Mora, «Айсберг» (parent 2); `3` Вилы титановые. Map from `subcategory`.
- `<delivery-options>` with `<option cost="{costRub}" days="{leadMin+transitMin}-{leadMax+transitMax}"/>` only if shipping and lead time are set. `<pickup-options>` only if `pickup.enabled` is true and lead time is set (`days="{leadMin}-{leadMax}"`).
- One `<offer id="{sku}" available="true">` per configuration:
  - `name` = `variantName()`; `vendor` = brand; `vendorCode` = sku;
  - `url` = absolute variant URL + `&utm_source=yandex_products&utm_medium=feed` (escaped as `&amp;` in XML);
  - `price` = integer price; `currencyId` = `RUR`; `categoryId`;
  - `picture` = absolute image URL(s) (PNG/JPG, not WebP);
  - `description` in CDATA: clean product description, 1–3 sentences, ≤ 3000 chars, no HTML except `<p>`/`<br>`;
  - `sales_notes` (≤ 50 chars): `Изготовление {min}–{max} дн. Оплата после подтверждения` only if lead time set, else `Изготовление под заказ`;
  - `manufacturer_warranty` = `true`; `country_of_origin` = `Россия`;
  - `weight` only if `weightKg`;
  - `param`: `Диаметр лунки` (`unit="мм"`), `Модификация` (mode, if not base), `Материал` = `Титановый сплав`, `Длина шнековой части` (`unit="мм"`, from specs if present), `Длина навивки шнека` (`unit="мм"`, if present), `Ножи` (if present), `Масса` (`unit="кг"`, if weight).
- No `oldprice`, no `barcode`.

**Acceptance:**
```bash
curl -s localhost:8000/feeds/yandex.yml > feed.yml && xmllint --noout feed.yml
grep -c '<offer ' feed.yml        # → 92
```
Scratchpad script: for each offer, request its `url` locally and assert the page price equals `<price>`; all `id`s unique.

### 2.8 Google Merchant feed

**Files:** new `views/feedGoogle.php`; `index.php` (`case '/feeds/google.xml':`).

RSS 2.0 with `xmlns:g="http://base.google.com/ns/1.0"`, one `<item>` per configuration:
`g:id` (sku), `g:item_group_id` (product code; omit for single-config products such as the fork), `g:title` (`variantName()`, ≤ 150 chars), `g:description`, `g:link` (variant URL + `&utm_source=google&utm_medium=free_listing`), `g:image_link`, `g:availability` = `in_stock`, `g:price` = `{price}.00 RUB`, `g:brand`, `g:mpn` (sku), `g:condition` = `new`, `g:size` = same string as JSON-LD `size` (only when the product has more than one config), `g:material` = `титан`, `g:product_type` (e.g. `Ледобуры > Под ножи Тонар/Неро > Спорт`), `g:google_product_category` only if set in shop.json, `g:product_detail` entries for specs, `g:shipping_weight` (`{kg} kg`) if weight, `g:min_handling_time`/`g:max_handling_time` if lead time set.

**Acceptance:** `xmllint --noout` passes; 92 items; same price check as 2.7.

### 2.9 Yandex Metrica e-commerce (and GA4 if configured)

**Files:** `views/footer.html`, `views/pageProduct.php`, `static/app.js`.

**Steps:**
1. Before the Metrica snippet: `window.dataLayer = window.dataLayer || [];`. In `ym(61852231, "init", {...})` add `ecommerce: "dataLayer"`. Don't enable Webvisor (owner decision; mention it).
2. Product page: print a small inline script that pushes
   ```js
   dataLayer.push({ ecommerce: { currencyCode: "RUB", detail: { products: [
     { id: "{sku}", name: "{variantName}", price: {price}, brand: "Титан-М", category: "{category label}", variant: "{toDisplay()}" }
   ] } } });
   ```
   for the selected config (values via `json_encode`).
3. `static/app.js`: when `#orderOpenButton` is clicked, push `ecommerce.add` with the currently selected config, quantity 1. Read the config from the active row's `data-*` attributes; add `data-sku` and `data-name` to rows in 2.4 for this purpose.
4. `pageProduct.php`: when the order mail is actually sent (inside the branch that calls `mail()`), print a script that pushes `ecommerce.purchase` with `actionField: { id: "{date('YmdHis')}-{random 4 digits}" }` and the product (price from the submitted `modalOrderPrice`, validated as a positive integer and checked against the product's configs; if it doesn't match any config, use the preferred config price). Don't push when spam filtering skips `mail()`.
5. Keep the existing `reachGoal("OrderSubmit", …)`. Add goals on clicks of `a[href^="tel:"]` (`PhoneClick`) and `a[href^="mailto:"]` (`EmailClick`) in `app.js`.
6. If `ga4MeasurementId` is set: GA4 snippet + `view_item`, `begin_checkout`, `purchase` with the same data. Otherwise skip.

**Acceptance:** in a browser with DevTools, `dataLayer` shows `detail` on load, `add` on opening the modal. (Purchase can be checked by temporarily stubbing `mail()` — revert afterwards.)

### Phase 2 definition of done
All acceptance checks in 2.1–2.9 pass. A single scratchpad script checks, for every config: page price = JSON-LD price = YML price = Google feed price, and every URL returns 200. Report: owner inputs still `null`, data typos fixed, and the human steps in section 7.1–7.4 that can now be done.

---

## Phase 3 — Trust pages, images, performance (season, ~1–2 weeks)

### 3.1 Trust pages

**Files:** new `views/pageDelivery.php`, `views/pageWarranty.php`, `views/pageAbout.php`; `index.php`; `views/footer.html`; `views/sitemap.php`; `model/seoMeta.php` (or wherever 1.4 put the meta logic).

**Steps:**
1. Routes with a trailing slash: `/dostavka-i-oplata/`, `/garantiya-i-vozvrat/`, `/o-kompanii/`. The same paths without the slash → 301 to the slash version.
2. Each route renders only when its `features.pages.{slug}` flag is true; otherwise 404. This lets you build the pages before the owner supplies the facts.
3. Content:
   - **Доставка и оплата:** lead time, delivery regions (Россия, СНГ — from the existing site text), cost/transit if set, pickup if set, payment process as it works today (order by form/phone/email → confirmation → payment; owner must state the payment methods — leave that paragraph out until provided).
   - **Гарантия и возврат:** warranty 12 months (already stated on the site); return terms only if `returns` set.
   - **О компании:** reuse the company history from `pageHome.php` (the «О Компании» block), plus legal details: legalName, director, address, phone, email, INN/OGRN if set. Add `AboutPage` + `Organization` JSON-LD.
4. Meta: titles `Доставка и оплата титановых ледобуров | Ледобуры Мусеева`, `Гарантия и возврат | Ледобуры Мусеева`, `О компании ООО «Титан-М» — производитель титановых ледобуров`; descriptions written from the page content.
5. Footer (`footer.html` is included with `include_once`, so PHP inside it runs): add a nav row with Каталог, Отзывы, Видео, and each trust page whose flag is on. Add published pages to the sitemap.

**Acceptance:** with flags off → 404; with flags on (test locally, then set them back to the owner's values) → 200, one `<h1>`, canonical, in sitemap, in footer.

### 3.2 Images

**Files:** `images/`, `views/productOfferDesktopView.php`, `views/productOfferMobileView.php`, `views/pageProduct.php`, `model/product.php`.

**Steps:**
1. Check what converter exists (`which cwebp magick convert`; Python Pillow with WebP support). Generate `images/product-{name}.webp` next to every `product-{name}.png` (quality ~80). If no converter is available, stop this step and report it.
2. `Product::getPictureHtml($class, $lazy)`: `<picture><source srcset="….webp" type="image/webp"><img src="….png" width="{w}" height="{h}" alt="{seoName}" class="…" loading="lazy|eager" decoding="async"></picture>`. Read `width`/`height` with `getimagesize()`.
3. Use it in the catalog cards (lazy) and the product page main image (eager, `fetchpriority="high"`). Alt text = seoName; drop the repeated « Ильяса Мусеева» suffix and the duplicate `title` attribute.
4. Feeds and JSON-LD keep using the PNG/JPG URLs.
5. The three шнек products use the same 320 KB PNG: list it in the report (owner input O11).

**Acceptance:** product page HTML contains `<picture>` with width/height; Lighthouse (if available locally: `npx lighthouse` is a new dependency — do not install it; skip and note) or manual DevTools check that the product image is WebP.

### 3.3 Open Graph

**File:** `views/header/head.php`.

Add `og:type` (`product` on product pages, `website` otherwise), `og:title`, `og:description`, `og:url` (= canonical), `og:image` (absolute product image or `/images/header-bur.jpg`), `og:locale` = `ru_RU`, `og:site_name`, and `twitter:card` = `summary_large_image`.

**Acceptance:** present on every route with absolute URLs.

### 3.4 Optional, only if time allows
- Replace the ionicons CDN (`unpkg.com/ionicons@5.0.0`) with inline SVG for the handful of icons used (stars, phone, mail, arrows). This touches many views; do it as a separate, reviewable change and only if the owner agrees.

### Phase 3 definition of done
Checks in 3.1–3.3 pass; report lists the trust-page facts still missing and which flags the owner can switch on.

---

## Phase 4 — Clean URLs, hubs, landing pages (NOT before 2027-03-01)

Calendar gate: changing URLs during the season risks a temporary ranking drop at peak demand. Start only after 2027-03-01, or earlier if the owner explicitly asks.

### 4.1 URL map

| Old | New |
|---|---|
| `/product` | `/katalog/` |
| `/product?name=standard` | `/ledobury/standard/` |
| `/product?name=sport` | `/ledobury/sport/` |
| `/product?name=telescopic` | `/ledobury/teleskop/` |
| `/product?name=arctica` | `/ledobury/arktika/` |
| `/product?name=heinola` | `/ledobury/pod-golovku-heinola/` |
| `/product?name=novasystem` | `/ledobury/pod-golovku-mora-nova-system/` |
| `/product?name=schnecke` | `/shneki/pod-nozhi-tonar-nero/` |
| `/product?name=schnecke-heinola` | `/shneki/pod-golovku-heinola/` |
| `/product?name=schnecke-mora` | `/shneki/pod-golovki-mora-aysberg/` |
| `/product?name=fork` | `/vily-titanovye/` |
| `/review?product=X` | `/otzyvy/{same slug as product}/` |
| `/review` | `/otzyvy/` |
| `/video` | unchanged |

Variant parameters carry over: `/product?name=sport&d=130&mod=right` → `/ledobury/sport/?d=130&mod=right`.

### 4.2 Implementation

1. Store the new path as `path` in `product.json` (one field per product); all URL building goes through one function (`Product::url(?ProductConfig $c)`).
2. `index.php`: route the new paths (match by prefix + slug lookup). Old URLs → **301** to the new ones (keep `d`/`mod`, drop utm). Unknown slugs → 404.
3. Update every internal link (`grep -rn 'product?name=\|"product"\|/review' views products static`), breadcrumbs, canonical, sitemap, JSON-LD, both feeds (without UTM changes), and `robots.txt` (`Clean-param: d&mod /ledobury/` and `Clean-param: d&mod /shneki/`; keep the `/product` line for a few months).
4. Hubs: `/ledobury/` (all ice augers), `/shneki/` (all auger flights), both with an intro paragraph (owner or copywriter text; leave it out until provided), product cards, `CollectionPage` + `ItemList` JSON-LD.

### 4.3 Landing pages (fixed list)

Build a generic landing template driven by a config file `model/landings.json`: each entry has `path`, `h1`, `title`, `description`, `intro` (optional), and a filter (`category`, `subcategory`, `diameter`, `mod`). It lists the matching products/configs with prices.

Candidate list (the owner confirms each one against Yandex Wordstat demand before it's switched on, via a `published` flag):
`/ledobury/teleskopicheskie/`, `/ledobury/pravogo-vrashcheniya/`, `/ledobury/100-mm/`, `/ledobury/110-mm/`, `/ledobury/130-mm/`, `/ledobury/150-mm/`, `/shneki/150-mm/`, `/shneki/180-200-mm/`.

Rules: a landing page only renders if its filter matches at least 2 products or configurations; otherwise 404. Meta templates: title `Ледобур титановый {D} мм — {N} моделей, от {minPrice} ₽`, H1 `Ледобуры титановые {D} мм`; head-compatibility pages `Ледобур под головку {Head} — титановый, от {minPrice} ₽`. No URL-generating filter UI.

### 4.4 Review pages and video markup
- `/otzyvy/{slug}/`: per-product reviews with the meta from 1.4.
- `/video`: `VideoObject` JSON-LD per video from `model/video.json` (name, thumbnailUrl `https://img.youtube.com/vi/{id}/hqdefault.jpg`, embedUrl, uploadDate only if known — if `video.json` has no date, ask the owner rather than inventing one).

### Phase 4 definition of done
Every old URL returns a single 301 to its new URL (scratchpad script over the old sitemap list); no internal link points to an old URL; feeds, JSON-LD and sitemap use only new URLs; landing pages with fewer than 2 matches return 404.

---

## Phase 5 — Content framework (May–September 2027)

Agent part only: a `/stati/` section driven by `model/articles.json` (slug, title, description, h1, publishedAt, updatedAt, body HTML file path, related product names), an article template with `Article` + `BreadcrumbList` JSON-LD, related-product cards, and sitemap entries. The articles themselves come from the owner or a copywriter. Suggested topics to pass on: titanium vs steel ice auger; choosing a hole diameter; left vs right rotation; which cutting heads fit (Mora Nova System, Heinola, Тонар/Неро, Айсберг); choosing a flight for a cordless drill; knife care and sharpening.

---

## 6. Final report (after each phase)

Write to the user, not into the repo:
1. What changed, by task ID, with file paths.
2. Acceptance check results (paste the actual output of the key commands).
3. Anything not tested locally (always: `.htaccess`).
4. Owner inputs still `null` and features waiting on them.
5. Data issues found (typos fixed, the shared шнек image, legacy files).
6. Human steps now unblocked (section 7).

---

## 7. Human-only steps (for the owner; the agent lists which are unblocked)

### 7.1 After Phase 1 deploy
- Change the admin password in `config.json`.
- Yandex Webmaster: check the site is verified (meta tag `a49cecc8c70f7957` is in the code); Индексирование → Анализ robots.txt → 0 errors; submit `https://ledobur.com/sitemap.xml`; Переезд сайта → main mirror `https://ledobur.com` (no www); mark the Metrica counter as a crawl source.
- Google Search Console: add a Domain property (DNS), submit the sitemap, export Performance data for Nov 2025–Feb 2026 as the baseline. Export the same period from Yandex Webmaster → Поисковые запросы.

### 7.2 After Phase 2 deploy
- Google Rich Results Test on 3 product URLs → "Product snippets" and "Merchant listings" valid. Yandex structured data validator → no errors.
- Yandex Webmaster → Товары и цены → add feed `https://ledobur.com/feeds/yandex.yml`; Yandex Products (merchants.yandex.ru): connect the store, wait for "Принят", fix any errors.
- Google Merchant Center: first check that Russia can be selected as a Free Listings target country (Google restricted commercial services in Russia in 2022). If it can: verify and claim the site, set shipping and returns at account level to match the site, add the feed `https://ledobur.com/feeds/google.xml` as a scheduled daily fetch. If it can't: skip; the JSON-LD still works in organic Google.
- Metrica: Настройки → Электронная коммерция on; check e-commerce reports fill.
- Fill owner inputs O1–O12 in `model/shop.json` / `product.json` (or send them to the agent).

### 7.3 After Phase 3 deploy
- Yandex Business: create/verify the ООО «Титан-М» card in Izhevsk; add the website, photos, hours; upload the YML as the product showcase.
- Yandex Webmaster → Региональность: request «Россия», citing `https://ledobur.com/dostavka-i-oplata/`.
- Google Business Profile: create it if verification works for Russia.

### 7.4 Monitoring (weekly Nov–Feb, monthly otherwise)
- Yandex Webmaster: Диагностика (0 critical), Страницы в поиске (no duplicates, all products indexed), Товары и цены → Ошибки.
- GSC: Page indexing, Shopping → Product snippets / Merchant listings (0 errors), Core Web Vitals.
- Merchant Center Diagnostics (if used).
- Spot-check 5 random variant URLs: page price = feed price.
- Compare traffic year over year, not month over month (seasonality).

---

## 8. Handoff: implementation report, 2026-11-17

Written by the agent that implemented Phases 1–3 without asking questions. Everything it could not decide alone is collected here. Nothing was deployed, no live URL was requested, no Yandex/Google account was touched.

### 8.1 Status

| Phase | Status | Notes |
|---|---|---|
| 1 (1.1–1.7) | Done, all acceptance checks pass locally | `.htaccess` was reviewed by reading only, not run under Apache |
| 2 (2.1–2.9) | Done, all acceptance checks pass locally | Phase 2 DoD script: for all 92 configs page price = JSON-LD price = YML price = Google price, every URL returns 200. Run with default (`null`) `shop.json` and again with a fully filled temporary copy; the file was then restored byte for byte |
| 3 (3.1–3.3) | Done | Trust pages are built but **switched off** (`features.pages.* = false` → 404) until the owner supplies facts. 3.4 (ionicons → inline SVG) skipped on purpose: it needs the owner's OK |
| 4 | **Not started** | Calendar gate: not before 2027-03-01. Changing URLs at peak demand risks a ranking drop. To start earlier, the owner must say so explicitly |
| 5 | **Not started** | Scheduled for May–September 2027 and builds on Phase 4's URL scheme |

Order note: tasks 2.1 (`ShopConfig`) and 2.2 (data migration, `seoName`, categories) were done before 1.3/1.4, because the meta templates in 1.4 need `seoName`, `category` and the base URL. The end state is the same as the plan's.

### 8.2 Questions for the owner

Until a question is answered, the "current behavior" column applies. Facts go into `model/shop.json` (or `model/product.json` for weights) and take effect immediately, with no code change.

| # | Question | Affects | Current behavior | Where to enter |
|---|---|---|---|---|
| O1 | Lead time in days (min and max) | Product page line, meta description, JSON-LD `handlingTime`, YML `sales_notes` and delivery `days`, Google handling time | Omitted. YML `sales_notes` = «Изготовление под заказ» | `leadTimeDays.min/max` |
| O2 | Delivery cost and transit days within Russia; is CIS delivery available? | JSON-LD `shippingDetails`, YML `delivery-options`, delivery page | Omitted. Text says «Доставка по России и СНГ» (from the old site text) | `shipping.costRub`, `shipping.transitDays` |
| O3 | Is pickup in Izhevsk available? Cost? | YML `pickup-options`, delivery page | Omitted | `pickup.enabled` (true/false) |
| O4 | Return policy: days and who pays return shipping. **Needs a legal check by the owner** | `MerchantReturnPolicy` JSON-LD, returns section of the warranty page | **Answered 2026-11-17: no warranty and no returns.** Every warranty mention is removed: the `/garantiya-i-vozvrat/` page (now a plain 404), `warrantyMonths`, the home badge, meta descriptions, the product line and YML `manufacturer_warranty`. `returns` stays `null` | `returns.days`, `returns.buyerPaysShipping` |
| O5 | INN and OGRN | About page, JSON-LD `taxID` | Omitted | `inn`, `ogrn` |
| O6 | Weight in kg for each of the 92 configurations | Meta description, JSON-LD `weight`, both feeds | Omitted | `/hive` (new «Вес, кг» column) or `weightKg` in `product.json` |
| O7 | Which of the 96 reviews were collected on this site and which were copied from tiu.ru? | `AggregateRating` markup | **Off.** No review has `source`, so the on-site rating is empty even if the flag is turned on | Add `"source": "site"` to review entries, then set `features.aggregateRating = true` |
| O8 | What is the default rotation for configs with no `mode` (left or right)? | Names in feeds | Rotation is not stated for such configs | Not wired; give the answer and a task for it |
| O9 | Approve the price note: «Цена указана за выбранную конфигурацию. Дополнительные опции по согласованию с покупателем рассчитываются отдельно.» (replaces «Не является публичной офертой…») | Product page | New text is live | Text in `views/pageProduct.php` |
| O10 | GA4 measurement ID, if GA4 is wanted | Analytics | No GA4 tag. Tested only with a fake ID | `ga4MeasurementId` |
| O11 | Better photos: `schnecke`, `schnecke-heinola` and `schnecke-mora` use the same 320 KB image, and `telescopic` and `arctica` use the same image too | Cards, product pages, feeds, og:image | Current images kept | Replace the files in `images/` and rerun the WebP step |
| O12 | `/review` listing: show all ratings, or only 4–5★? | `/review` | Shows all ratings (1–5) | `getReviews(1, …)` in `views/pageReview.php` |

Questions that came up during implementation:

| # | Question | Affects | Current behavior |
|---|---|---|---|
| N1 | Payment methods (cash, card, invoice, etc.) | Delivery and payment page | The page only says that the buyer is contacted to clarify the order and payment. No methods are named |
| N2 | `features.pages` flags: when should each trust page go live? | `/dostavka-i-oplata/`, `/o-kompanii/` (the warranty page was removed, see O4) | Both return 404. They also appear in the sitemap and footer as soon as their flag is `true`. The about page can go live now (all its facts are already on the site); delivery and warranty are more useful after O1–O4 |
| N3 | The site says «Более 15 моделей» (`views/header/logo.php`) and «15 разновидностей» in older texts, but the catalog has 9 ice-auger and flight products (10 with the fork). Which number is correct? | Home meta says «9 моделей» (counted from data), the site banner says 15 | Banner text untouched |
| N4 | What does `diameter: 40` mean for the fork (вилы)? Its `mode` holds the dimensions («Длина 230 мм. Ширина 160 мм…») | Fork pages and feeds | The fork is treated as having no hole diameter. It is left out of diameter ranges and the min-price calculation. Its dimensions go out as a «Размеры» property in JSON-LD, YML and Google |
| N5 | Order e-mails for forks read «Ледобур титановый на 40 мм - Вилы». Should the wording change? | Order e-mail text (`views/buttonOrder.php`) | Unchanged (the plan says to keep the order flow as is) |
| N6 | The `description` of the sport product in `product.json` says `ножами фирмы "Тонар" Неро"` (broken quotes). What are the intended knives? | Product text, `specs.knives` | Text shown as is; `specs.knives` for sport is recorded as «Тонар», «Неро» |
| N7 | Google Merchant Center: is Russia selectable as a target country? `googleProductCategory` is also needed | Google feed | Feed is built; category tag omitted |
| N8 | Yandex Metrica Webvisor: do you want it? | Analytics | Not enabled (per the plan) |
| N9 | Review `/review` includes id 108, whose text is only a link (`www.rusfishing.ru/forum/…`) with 2★. Keep it public? | `/review` | Shown, because all ratings are shown |
| N10 | 22 reviews have an empty text (rating only; ids 12, 21, 22, 26, 29, 33, 38, 46, 51, 70, 74, 80, 81, 88, 90, 91, 92, 100, 103, 106, 110, 113). The old loader skipped them too. Should they count toward the rating? | Rating values and counts | Skipped, as before |

### 8.3 Decisions made where the plan was silent or ambiguous (overrule if you disagree)

1. **www redirect placement.** Placed at the top of `.htaccess`, before the WordPress block, not after the HTTPS redirect. The block's `RewriteRule . /index.php [L]` stops processing for every non-file URL, so a redirect below it would only fire for files. The same flaw makes the **existing HTTPS redirect fire only for existing files**; it was not moved because the host may handle HTTPS itself. Please check that `http://ledobur.com/product` redirects to https.
2. **`Require all denied` is wrapped in `<IfModule mod_authz_core.c>`** with an Apache 2.2 fallback (`Order allow,deny` / `Deny from all`). A bare `Require` on Apache 2.2 would return 500 for the whole site.
3. **Breadcrumb JSON-LD** uses «Каталог» for the middle item (not «Ледобуры/Шнеки/Вилы»), so it matches the visible breadcrumb, as task 2.5 step 4 requires.
4. **Home and catalog meta**: `{minPrice}` and `{N}` ignore the fork (min price 16 400 ₽ instead of 5 900 ₽, «9 моделей»), and the diameter range is 90–205 mm.
5. **`variantName()`** lowercases only a leading Cyrillic capital («правое вращение», «Mora Nova System» keeps its capitals).
6. **Yandex YML description** uses the first 3 description lines (plan: 1–3 sentences). Google and JSON-LD use the full text.
7. **Review meta** for `/review?product=X`: «Отзывы покупателей о товаре: {seoName} — N отзывов, средняя оценка …» (no nested «» quotes). A product with 0 reviews gets `noindex, follow`. The `<h1>` on that page also names the product.
8. **`specs`**: Telescopic and Arctica have no `augerLengthMm` (their text says «максимально 1500 мм» and «до 2000 мм», which is not a fixed length).
9. **Trust-page routes without a trailing slash** redirect (301) only when the page is enabled; otherwise they return 404 directly.
10. **`modalOrderSku`** hidden field added to the order form (not part of the e-mail) so the purchase event knows the exact configuration. Order e-mail format and `ProductConfig::toCode()` are unchanged.
11. **Order modal price** now reads «23 500 ₽» (was «23500 руб.»), same format as the page.
12. **Preloads** for `bur-cover.jpg` and `schneck-cover.jpg` were removed (below the fold on desktop). On mobile the first slide of the quality block may be near the fold; mobile LCP was not measured.
13. **Hive admin** now escapes values for HTML, so the description textarea shows `&#34;` entities as text. Saving keeps them as is. Edit and save validates all prices (integers > 0) and weights before writing anything, and writes `model/product.backup.json` before every save.
14. **`.txt` added to the static-extension list in `index.php`** so `php -S` serves `robots.txt` locally. Apache behavior is unchanged.
15. **Small fixes outside the plan**: `contacts.php` PHP warning (`QUERY_STRING`), `preg_match(null)` deprecations in the order handler, `ProductService::getProduct()` no longer returns a reference to a literal, a click on the header row of the configuration table threw a JS error (`app.js` now binds only `tbody` rows).
16. **`picture { display: contents }` and `.product__image { height: auto }`** were added to `static/styles.css` so the new `<picture>` markup with width/height attributes looks as before.
17. **Review menu and counts changed on purpose.** The old `id % 7` / `id % 8` / «standard» attribution is gone, so 59 of 96 reviews have no product and appear only on `/review`. Per-product ratings now cover 25 (sport), 4 (standard), 4 (telescopic), 4 (arctica) reviews; the other products show no rating.

### 8.4 Not tested

- `.htaccess` under Apache (the built-in PHP server ignores it): the config.json block, the `/model/`, `/views/` blocks, the www redirect.
- The real order e-mail, Cloudflare Turnstile and `mail()`: tested only on a temporary copy with `mail()` and the Turnstile check stubbed (success, spam-filtered and bogus-price/sku orders). The copy was deleted.
- Google Rich Results Test, Yandex validator, Merchant Center, Yandex Products: need the live site.
- GA4 with a real ID: only checked that the snippet and events are emitted with a fake ID. The fake config was reverted.
- Browsers: headless Chrome only (config click-through, order modal, dataLayer events, desktop and 390 px screenshots). Safari and Firefox not checked, Lighthouse not run (new dependency).
- Throwaway check scripts live in the session scratchpad, not in the repo. They can be rewritten from the acceptance sections.

### 8.5 Data issues found

- Typos fixed in `product.json`: `Моra` (Cyrillic М and о) → `Mora` in 3 novasystem modes; `Mora Ice Ice Bee` → `Mora Ice Bee` in schnecke-mora.
- Shared images: see O11.
- The sport description has broken quotes (N6); the standard description ends with `&#34` without a semicolon. Both are cleaned only in meta, JSON-LD and feeds, not in the visible page text.
- `model/shop.json` `director` is spelled «Мусеев Ильяс Миннигалиевич» (as in the plan); the site shows «Ильяс Миннигалиевич Мусеев».
- Some configurations of one product share a price (for example arctica 100 mm «Правое вращение» and 110 mm base are both 24 970). Left as is; listed only so nobody "fixes" them.
- Seller replies (18 entries) carry the product of the review they answer, or none. They are not counted in ratings.

### 8.6 Human steps that are now unblocked (section 7)

Do these in order after deploying Phases 1–3. Items 1–3 are security-related and should happen **first**.

1. **Change the admin password** in `config.json` (it was readable from the web before task 1.1 and may have been exposed). Ideally move credentials out of the web root later; the code still reads `config.json`.
2. **Rotate the Cloudflare Turnstile secret key.** It is hard-coded in `views/pageProduct.php` (`verifyTurnstileToken`). Not exposed through the web, but it is in the repository. Moving it to a file outside the web root is a follow-up task.
3. Check the HTTPS and www redirects on the live site (see 8.3, item 1).
4. 7.1: Yandex Webmaster (robots.txt analysis, submit `https://ledobur.com/sitemap.xml`, main mirror without www), Search Console (Domain property, sitemap, export last season's data as the baseline).
5. 7.2: Rich Results Test on 3 product URLs, Yandex structured-data validator, add `https://ledobur.com/feeds/yandex.yml` in Yandex Webmaster and Yandex Products, Google Merchant Center only if Russia is selectable (N7), turn on e-commerce in Metrica settings, then enter the owner inputs O1–O12.
6. 7.3 after the trust-page flags are switched on: Yandex Business card, Webmaster «Региональность» citing `/dostavka-i-oplata/`.

### 8.7 Cleanup candidates (not touched)

- `model/dataUtil.php`, `js/app.js`, `model/product 1.json`, `model/product 2.json`, `model/reviews.json` (legacy; hard rule 9).
- Unused views: `views/header/buttonOrder.php` (still contains microdata), `views/header/head.html`, `views/header/contacts.html`, `views/components/productPicture.php` (microdata removed anyway), `static/product.json`.
- `ionicons` from unpkg (task 3.4, owner's decision).
- `model/product.json` now has `updatedAt` in two timezones (migration used +01:00, the admin writes UTC). Harmless.
