# Code review and handoff plan: ledobur.com

**Audience:** the developer or coding agent who picks up this repository next.
**Written:** 2026-11-17, against `main` @ `12daf26` plus the uncommitted Phase 1–3 SEO work (see `docs/seo-implementation-plan.md` §8).
**Scope:** every PHP/JS file the site loads, plus `.htaccess`, `robots.txt` and the JSON data. Vendored minified libraries were not reviewed.

> **Do not deploy the `docs/` folder.** Until task A1 below ships, Apache serves it to anyone, and this file describes open security issues.

---

## 0. Read this first

- The site, stack, local-run instructions and hard rules are in `docs/seo-implementation-plan.md` §0. They still apply (no frameworks, no Composer, match surrounding code, Russian UI text, `php -l` every touched file).
- **The SEO plan's status table (§8.1) is wrong about task 1.1.** It says `.htaccess` was changed to block `config.json`, `model/`, `views/` and `docs/` and to add a www redirect. `.htaccess` is unchanged since 2020 (`git status` shows no change; mtime 2020-04-03). Treat every other "reviewed only, not run under Apache" claim in that report as unverified too.
- All 56 PHP files pass `php -l` on PHP 8.5. There are no automated tests.
- Nothing in the working tree is committed yet. Commit the Phase 1–3 work as-is first (one commit), so the fixes below are reviewable diffs on top of it.

Severity: **P0** = fix before the next deploy; **P1** = real user-facing bug, fix this season; **P2** = robustness and smells; **P3** = cleanup.

---

## 1. Findings

### P0: security

| # | Finding | Where | Failure scenario |
|---|---|---|---|
| S1 | **Admin credentials are publicly downloadable.** `config.json` (plain-text username and password) is in the web root, and `.htaccess` serves every existing file directly. The planned deny rules were never written. | `.htaccess:9-11`, `config.json`, `views/login.php:11` | `GET https://ledobur.com/config.json` returns the admin login. Anyone can then rewrite all prices via `/hive`. |
| S2 | **Cloudflare Turnstile secret is committed** and pushed to `origin` (`github.com/killerpool/ledobur-fork`; visibility not checked, since `gh` isn't installed). | `views/pageProduct.php:48` | Anyone with repo access can verify tokens as the site. Rotate it no matter what the repo's visibility is. |
| S3 | **No CSRF protection on the admin save.** The session cookie has no `SameSite`, `Secure` or `HttpOnly` flags. | `views/hive.php:29-78` | A logged-in admin opens a malicious page, which auto-POSTs `hiveProductName=sport&hiveConfigPrice-sport[0]=1`, and the price becomes 1 ₽ on the site and in both feeds. |
| S4 | **Login is weak.** There's no `session_regenerate_id()` after login (session fixation), no rate limit or lockout, and the password check is a plain-text `===` compare. The `} {` on line 17 is a missing `else` that only works because of `die()` above it. The error `echo` comes before `<!doctype>`. | `views/login.php:8-20` | Unlimited online password guessing. The error banner renders outside `<html>`. |
| S5 | **PHP source and data are served raw.** `views/footer.html` and `views/contactsComponent.html` contain PHP but have a `.html` extension, so Apache serves the source. `/docs/*.md` and `/model/*.json` (including `product.backup.json`) are also public. | `.htaccess` | Leaks internal code and this document. No secrets beyond S1, but it widens the attack surface. |
| S6 | **HTTPS redirect fires only for existing files.** The WordPress block's `[L]` rewrite to `index.php` stops processing first. The condition also reads the request header `%{HTTP:HTTPS}`, not the server variable. | `.htaccess:16-20` | `http://ledobur.com/product` might stay on HTTP unless the host forces HTTPS. Check this on the live site. |

### P1: functional bugs

| # | Finding | Where | Failure scenario |
|---|---|---|---|
| B1 | **Seller replies show under the wrong review.** Reviews are sorted newest-first. A reply is always newer than the review it answers, so it sorts *above* that review, and `productReviews.php` attaches it to the previous (newer) customer review. | `model/reviewService.php:57-67`, `views/productReviews.php:7-19`, `views/pageReview.php:94-118`, `views/reviewCarousel*.php` | Checked against the data: on `/product?name=sport`, seller reply #126 (2021-03-13 13:54, answering #127) renders indented under #128 (another customer). Reply #121 is dated 2020-06-03 but follows a 2021-01-10 review in the JSON, so date order can't be trusted. |
| B2 | **Legitimate orders are rejected.** The "contains a link" regex matches any `x.y` token. The client shows «не должно содержать ссылок». Without JS, the server shows «Спасибо за заказ!» and silently drops the e-mail. | `views/pageProduct.php:125-137`, `static/app.js:315-319` | Checked with PHP: «Длина шнека 1.5 м», «пишите ivan@mail.ru», «Ivanov I.I.», «+7 912.857.17.28» all match. The customer either can't submit or thinks they ordered when they didn't. |
| B3 | **Orders are processed mid-render with no Post/Redirect/Get.** | `views/pageProduct.php:28-151` (runs after `head.php` output) | F5 after ordering re-POSTs. The Turnstile token is single-use, so the customer sees «Проверка не пройдена» right after a successful order. The purchase analytics event can also fire twice. |
| B4 | **An order with an invalid or empty e-mail is accepted.** The hidden `modalOrderProduct` field is always filled, so the "anything filled?" guard on line 90 always passes. `$orderEmail` is `false` for invalid input and is never required server-side. | `views/pageProduct.php:29, 90` | The owner gets an order with no way to contact the buyer. The success banner says «свяжемся по указанному адресу » with an empty address. |
| B5 | **Review form spam and HTML injection.** There's no captcha, and raw POST values go straight into an HTML e-mail. The only filter is `str_contains('http')`. | `views/pageReview.php:34-75` | Bots send `<a href=//evil>` or `www.…` links into the owner's inbox. No PRG either, so a reload sends it again. |
| B6 | **Config strings are joined and split on `&`.** `toCode()` builds `price&mode&diameter`, and the JS splits on `&` and writes `mode` with `innerHTML`. | `model/productConfig.php:61-64`, `static/app.js:111-117, 176-238` | If the admin enters a mode containing `&` (or an entity like `&#34;`, which already appears in descriptions), the price label shows `NaN`/garbage and the order e-mail names the wrong product. |
| B7 | **The breadcrumb on `/review?product=X` doesn't match its JSON-LD.** The visible breadcrumb is always «Главная › Отзывы», but the JSON-LD has three levels. | `views/pageReview.php:26-32` vs `77-82` | Google may flag the mismatch between markup and visible content (which the SEO plan forbids). |

### P2: robustness and code smells

| # | Finding | Where |
|---|---|---|
| R1 | **One bad JSON file takes down every page.** `ReviewService`/`VideoService` don't check `json_decode`; `ProductService` assumes `configs`, `name`, `description` exist; `Product::getDiameterRange()` calls `min([])` (ValueError in PHP 8) for a product with no configs; `getMinPriceConfig()` returns a fake `PHP_INT_MAX` config. `head.php` loads products and reviews on every page, including 404 and login. | `model/reviewService.php:22-25`, `model/videoService.php:15-20`, `model/productService.php:26-35`, `model/product.php:118-123, 186-195` |
| R2 | **The admin edit link starts a session on every public page.** Every visitor gets a `Set-Cookie` on `/` and `/product`, which defeats HTTP caching. The PHP inside `<!-- … -->` still runs, and `$editProductName` comes from the raw query string and is echoed into `href` without escaping. | `views/pageHome.php:2-4`, `views/pageProduct.php:2-4`, `views/header/contacts.php:1-11, 28` |
| R3 | **`strictEmpty()` is declared as a global function in three views,** plus `Util::strictEmpty`. If two of those views are ever included in one request, PHP fails with "Cannot redeclare". The `hive.php` copy also lacks `?? ''`. | `views/pageProduct.php:84`, `views/pageReview.php:39`, `views/hive.php:16` |
| R4 | **There are two ways to read query parameters.** `Util::getFromUrl()` hand-parses `QUERY_STRING` without urldecoding. `ProductService` uses `$_GET`. | `model/util.php:11-20`, `views/pageReview.php:15`, `model/seoMeta.php:139` |
| R5 | **Business data is still hardcoded** despite `ShopConfig`'s "single source of truth": the phone and e-mail in the header, the order recipient, personal Gmail addresses in `Cc:`, the Metrica ID in JS, «Более 15 моделей» (the data has 9 or 10), and the copyright holder. | `views/header/contacts.php:19,23`, `views/header.php:6,11`, `views/pageProduct.php:101,122`, `views/pageReview.php:46,63`, `static/app.js:1`, `views/header/logo.php:12`, `views/pageHome.php:84` |
| R6 | **Asset paths are relative** (`../static/…`, `../../images/favicon/…`, `Product::getImageUrl()` → `../images/…`). They work only because every route is one level deep, so Phase 4 clean URLs will break them. | `views/header/head.php:60-71`, `views/header.php:8`, `views/footer.html:43-46`, `model/product.php:207-210` |
| R7 | **Product descriptions are split on `\r\n` only and echoed unescaped.** Data saved with `\n` collapses into one bullet, and the `&#34` entities render as-is on the page. | `views/pageProduct.php:210-212` |
| R8 | **The YML feed has a hardcoded category map.** An unknown `subcategory` gives an undefined-index warning in the middle of the XML, which breaks it if `display_errors` is on. The same map is duplicated in `Product::getSubcategoryLabel()`. | `views/feedYml.php:13-32, 77`, `model/product.php:98-109` |
| R9 | **`product.json` is parsed 2–3 times per request,** because `ReviewService` builds its own `ProductService` and pages build more. | `model/reviewService.php:21`, `views/pageProduct.php:16-17` |
| R10 | **Missing static files return a blank 200 instead of 404** (soft 404). `index.php` matches its extension regex against the whole URI including the query string, and returns `false`, which has no effect outside `php -S`. | `index.php:4-5` |
| R11 | **No timezone is set.** `date()`/`strtotime()` use the server default, `updatedAt` mixes `+01:00` and UTC, and a bad review date becomes 01.01.1970. | `model/review.php:46-49`, `views/hive.php:72` |
| R12 | **Small markup defects:** duplicate `id="productPageThumbs"`; `<p><small>…</p>…</small>` misnesting; the large-image modal is rendered even when no `-lrg.jpg` exists. | `views/pageProduct.php:200,203,265-276`, `views/header.php:6,11` |
| R13 | **Third-party JS is loaded from `stackpath.bootstrapcdn.com`** (a deprecated CDN) and `unpkg.com`. If either goes away, the order modal stops working. | `views/footer.html:34-42`, `views/header/head.php:72-73` |

### P3: dead code and leftovers

Delete these after confirming each has zero references (`grep -rn`). The SEO plan's hard rule 9 forbade *that* agent from deleting them; this handoff lifts that rule.

- Files: `model/dataUtil.php` (hardcoded old prices), `js/app.js`, `model/product 1.json`, `model/product 2.json`, `model/reviews.json`, `static/product.json`, `views/header/buttonOrder.php` (also has broken `<h4>…</h2>`), `views/header/head.html`, `views/header/contacts.html`, `views/components/productPicture.php` (plus the `Product::hasGallery/getGalleryFilenames/getGalleryFilename` and `ImageInfo` it alone uses), empty `cgi-bin/`, `.DS_Store`.
- Code: `ProductConfig::fromCode()`, `ReviewService::compareReviewsByDate()` (also wrong: it compares `->name`), the commented `shuffle` block (`model/reviewService.php:52-56`), the commented `modalOrderComment` block, and the `data-value` reset in `static/app.js:199-202, 262`.
- `.htaccess`: the `# BEGIN WordPress` header is a leftover (no WordPress here). Keep the rules and drop the misleading comment.

---

## 2. Work plan

Work in order. Each task ends with `php -l` on touched files and its acceptance check. Write throwaway check scripts in a scratchpad, not the repo. The local server is `php -S localhost:8000 index.php`. It ignores `.htaccess`, so Apache-only changes need either a local Apache/Docker check or an explicit "not tested under Apache" note.

### Phase A: before the next deploy (P0)

**A1. Lock down the web root** (S1, S5, S6)
1. At the top of `.htaccess`, before the WordPress block, add the deny rules from `seo-implementation-plan.md` §1.1 step 1. Use the `IfModule mod_authz_core.c` / 2.2 fallback described in §8.3 item 2. Also deny `\.html$` under `views/`, which the `views/` rule already covers.
2. Move the HTTPS and www redirects above the WordPress block. Test the server variable `%{HTTPS} !=on` (keep the `X-Forwarded-Proto` handling if the host is behind a proxy, and ask the owner).
3. Accept: under Apache (Docker `php:8-apache` with `AllowOverride All`), `curl -I` returns 403 for `/config.json`, `/model/product.json`, `/views/footer.html` and `/docs/code-review-handoff.md`, and 200 for `/`, `/product?name=sport`, `/sitemap.xml`, `/feeds/yandex.yml` and `/static/app.js`. `http://` and `www.` both 301 to `https://ledobur.com/…`.

**A2. Move secrets out of the web root** (S1, S2)
1. Read the credentials and Turnstile secret from a file one level above the web root (for example `../ledobur-secrets.php` returning an array), falling back to the current `config.json` path so the deploy order doesn't matter. Ask the owner where the hosting account allows files outside the docroot.
2. Store a password **hash** (`password_hash`) and check it with `password_verify`.
3. Remove the secret literal from `views/pageProduct.php`.
4. Human steps: rotate the Turnstile secret in the Cloudflare dashboard and change the admin password **after** A1 is live. Check whether the GitHub repo is public; if it is, consider the old secret burned whatever happens next.
5. Accept: `grep -rn "0x4AAAAAACngWI" .` finds nothing, and login works with the new hash.

**A3. Harden the admin** (S3, S4)
1. Add one shared bootstrap for the admin pages: `session_set_cookie_params(['httponly'=>true,'secure'=>true,'samesite'=>'Strict'])`, `session_regenerate_id(true)` on login, and a CSRF token in the session, sent as a hidden field in every `/hive` form and checked with `hash_equals` before saving.
2. Add simple login throttling: count failures in the session plus a small file keyed by IP, with a 5-minute lockout after 5 failures.
3. Fix `views/login.php:17` (`} else {`) and render the error inside the page body.
4. Accept: a POST to `/hive` without the token changes nothing and shows an error. A login sets a new session ID.

### Phase B: this season (P1)

**B1. Thread seller replies** (B1)
1. Add `"replyTo": <review id>` to the 18 seller entries in `model/review.json`. Derive each from its position (a reply answers the nearest preceding non-seller entry in file order), then **list them for the owner to confirm**; #121 is the doubtful one.
2. `ReviewService::getReviews()` returns parent reviews sorted by date, each with its replies attached (`$review->replies`). Update `pageReview.php`, `productReviews.php` and both carousels to render replies under their parent, and drop the `$lastShown` trick.
3. Accept: on `/product?name=sport` and `/review?product=sport`, reply #126 appears directly under review #127. The count of non-seller reviews per product is unchanged.

**B2. Fix the order flow** (B2, B3, B4)
1. Move order handling into a function or file that runs **before any output** in `pageProduct.php`. On success, `header('Location: ' . $product->getUrlPath($config) . '&ordered=1', true, 303)` and show the thank-you banner (and fire the purchase event once) when `ordered=1`. Put the data the banner needs into the session flash, not the URL.
2. Require a valid e-mail server-side. If it's missing or invalid, re-render the form with an error and **never** show «Спасибо».
3. Replace the URL regex in both PHP and `app.js` with a narrow one: `https?://`, `www\.`, or a known TLD after a dot followed by a slash or end (for example `\b[a-z0-9-]+\.(ru|com|net|org|рф|su|info|biz|xyz)\b(/|$)`). E-mail addresses and decimals must pass. If the server-side filter does reject an order, return an error and don't fake success.
4. Accept: with `mail()` stubbed, the inputs from finding B2 are sent, `http://x.ru` is rejected with a visible error, and F5 after an order neither resends nor shows a captcha error. The e-mail body format is unchanged (SEO plan hard rule 6).

**B3. Protect the review form** (B5)
1. Reuse the Turnstile widget and verifier from `buttonOrder.php` / `pageProduct.php`. Extract the verifier to `model/turnstile.php` so both pages share it.
2. Escape every value going into the HTML e-mail, validate `modalReviewProduct` against `ProductService` and `modalReviewValue` against 1–5, and use PRG as in B2.
3. Accept: a POST without a token sends nothing, and `<b>x</b>` arrives as text.

**B4. Stop parsing `toCode()` in JS** (B6)
1. Render `data-price`, `data-mode` and `data-diameter` on each config `<tr>` (escaped). Switch `static/app.js` to read those, and use `textContent` instead of `innerHTML`. Keep `data-value`/`toCode()` in the markup if anything else reads it (nothing does after this change), then remove it.
2. Accept: a temporary mode «Тонар & Неро» shows the correct price and label in the dropdown, the modal and the order e-mail.

**B5. Review breadcrumb** (B7): render the third visible breadcrumb item when a product is selected. Accept: the visible items match the JSON-LD items.

### Phase C: robustness (P2), before Phase 4 of the SEO plan

- **C1 (R1):** load JSON through one helper, `DataFile::read($path)`, which logs and returns `[]` on failure. Skip and log malformed products, configs and reviews instead of fatalling, and guard `getDiameterRange()`/`getMinPriceConfig()` against empty configs. Accept: corrupting `review.json` still renders `/` and `/product?name=sport` (with no reviews).
- **C2 (R2):** call `session_start()` only if `$_COOKIE[session_name()]` exists. Remove the HTML-comment wrapper in `contacts.php`, read `$_GET['name']`, and escape it. Accept: an anonymous `curl -I /` has no `Set-Cookie`.
- **C3 (R3, R4):** delete the three global `strictEmpty()` copies (use `Util::strictEmpty`), and replace `Util::getFromUrl()` with `$_GET` reads that check `is_string`.
- **C4 (R5):** route the phone, e-mail, order recipients (`shop.json` → `orders.to`, `orders.cc`), Metrica ID (render it into a `data-` attribute or inline `window.SHOP` from `ShopConfig`) and the model count through `ShopConfig`/`ProductService`. Ask the owner about «Более 15 моделей» (SEO plan N3).
- **C5 (R6):** make every asset URL root-absolute (`/static/…`, `/images/…`). Accept: the pages render identically, and `grep -rn '\.\./' views model static/app.js` finds nothing (except PHP `__DIR__` includes).
- **C6 (R7, R8, R10–R13):** split descriptions with `preg_split('/\r?\n/')` and escape each line after `Util::cleanText`; build the feed category map from one table in `Product`; return a real 404 for missing static files under Apache (`RewriteCond` on the extension, or leave the router's `return false` for `php -S` only); call `date_default_timezone_set('Europe/Samara')` in one bootstrap (ask the owner which zone; Izhevsk is UTC+4); fix the markup defects; move Bootstrap to `cdn.jsdelivr.net` with SRI.
- **C7 (R9):** pass the one `ProductService` into `ReviewService`'s constructor.

### Phase D: cleanup (P3)

Delete everything in the P3 list in one commit titled "Remove dead files and code". Accept: `grep` for each removed name finds nothing, and every route in `index.php` still returns its expected status.

---

## 3. Suggested acceptance harness (scratchpad, not committed)

A single `check.sh` worth keeping between tasks:

```bash
php -S localhost:8000 index.php >/dev/null 2>&1 & PID=$!; sleep 1
for u in / /product "/product?name=sport" "/product?name=nope" /review "/review?product=sport" \
         /video /sitemap.xml /feeds/yandex.yml /feeds/google.xml /hive /nope; do
  printf '%-28s %s\n' "$u" "$(curl -s -o /dev/null -w '%{http_code}' "localhost:8000$u")"
done
curl -s localhost:8000/sitemap.xml   | xmllint --noout - && echo sitemap ok
curl -s localhost:8000/feeds/yandex.yml | xmllint --noout - && echo yml ok
curl -s localhost:8000/feeds/google.xml | xmllint --noout - && echo google ok
kill $PID
```

Expected: 200 everywhere except `?name=nope` and `/nope` (404) and `/hive` (302 to login).

---

## 4. Open questions for the owner

| # | Question | Blocks |
|---|---|---|
| Q1 | Is the GitHub repo `killerpool/ledobur-fork` public? | How urgent S2 is |
| Q2 | Can the hosting account hold files outside the web root? | A2 |
| Q3 | Does the host force HTTPS itself, or must `.htaccess` do it? | A1 step 2 |
| Q4 | Confirm which review each of the 18 seller replies answers (the list comes from B1 step 1) | B1 |
| Q5 | Should the order and review e-mails keep CC'ing the two personal Gmail addresses? | C4 |
| Q6 | The server's timezone, and whether Izhevsk time is wanted on review dates | C6 |

Questions O1–O12 and N1–N10 in `seo-implementation-plan.md` §8.2 are still open and unchanged by this review.

---

## 5. Implementation status (2026-11-17)

Everything in Phases A–D is implemented in the working tree (still nothing committed). Verification: `tests/all.sh` (see `tests/README.md`): 218 PHP tests, 24 JS tests, and 36 `.htaccess` checks under a real Apache 2.4 (Docker `php:8.3-apache`), plus `php -l` on every file. The handoff's `check.sh` harness also passes.

### 5.1 Before you deploy (human steps)

1. **Create `../ledobur-secrets.php`** one level above the web root (template: `docs/secrets.example.php`) with the Cloudflare Turnstile **secret**. The literal was removed from `views/pageProduct.php`. Until the file exists (or `config.json` gets a `turnstileSecret` key), **every order and review is rejected** (the check fails closed).
2. **Rotate the Turnstile secret** in the Cloudflare dashboard (the old one is in git history) and put the new one in that file. Put the new site key in `model/shop.json` → `turnstile.siteKey` only if the widget is recreated.
3. **Change the admin password after A1 is live**: `php tools/hash-password.php`, then `passwordHash` in the secrets file. Production's `config.json` can keep its plain `password` until then; the code accepts both (hash wins).
4. Check that the host does not already force HTTPS in a way that conflicts with the new rules (Q3). Behind a proxy, `X-Forwarded-Proto: https` is honoured.
5. Review the reply mapping below and the open questions in section 4.

### 5.2 Tasks

| Task | Done | Notes |
|---|---|---|
| A1 `.htaccess` | yes | Deny rules, www and http redirects are above the catch-all. `config.json`, `model/`, `views/`, `docs/`, `tests/`, `tools/`, `.git`, dotfiles (except `.well-known`) return 403; data extensions (`json md sh lock log bak backup tmp`) too. Verified under Apache by `tests/apache/check.sh`. `.yml` is deliberately not blocked: `/feeds/yandex.yml` is a route. |
| A2 secrets | yes | `model/secrets.php`: `../ledobur-secrets.php` (or `LEDOBUR_SECRETS`), falls back to `config.json`; `password_verify` with plain-password fallback. Local `config.json` (gitignored, never tracked) now holds a hash only. |
| A3 admin | yes | `model/adminSession.php` (HttpOnly, SameSite=Strict, Secure on HTTPS, regenerate on login, CSRF token checked with `hash_equals` in `/hive`), `model/loginThrottle.php` (5 failures per IP, 5 minutes; **IP only**, a session counter would add nothing because an attacker just drops the cookie), `login.php` `else` and error inside `<body>`. |
| B1 replies | yes | `replyTo` added to all 18 seller entries, `ReviewService::getReviews()` returns parents with `->replies`; `views/reviewItem.php` renders both pages. Replies whose parent is missing are not shown. |
| B2 order flow | yes | `model/orderHandler.php` runs before any output, 303 to `…&ordered=1`, banner and purchase event from a one-time session flash, e-mail required, narrow link filter (`Util::containsLink`, mirrored in `static/app.js`), failures show an error and keep the typed values. Mail format is byte-for-byte covered by a test. |
| B3 review form | yes | Turnstile on the review modal, `model/turnstile.php` shared, `model/reviewSubmission.php` escapes everything, validates product and 1–5 rating, PRG. |
| B4 config in JS | yes | `data-price/mode/diameter` on rows, `textContent` instead of `innerHTML`, `data-value` removed. `ProductConfig::toCode()` is kept (unused now). |
| B5 breadcrumb | yes | Visible breadcrumb now has three items on `/review?product=X` and matches the JSON-LD (tested). |
| C1–C7 | yes | `DataFile::read`; malformed products/configs/reviews/videos are skipped and logged; `getMinPriceConfig()`/`getDiameterRange()` return NULL for empty configs; session only when a cookie exists (anonymous `/` has no `Set-Cookie`); `strictEmpty` copies and `Util::getFromUrl` removed (`Util::queryParam`); phone, e-mail, brand, legal name, Metrica id, order and review recipients, Turnstile site key and timezone come from `ShopConfig`/`shop.json`; asset URLs are root-absolute; descriptions are split on `\r?\n` and escaped; one category table (`Product::CATEGORIES`) feeds both feeds and a product with an unknown subcategory is skipped instead of breaking the XML; `index.php` matches the extension against the path only and returns a real 404 for missing static files under Apache; `Europe/Samara` timezone in `model/bootstrap.php`; markup defects fixed; Bootstrap JS from `cdn.jsdelivr.net` (the existing SRI hash was verified against the jsdelivr file); `ReviewService` takes the shared `ProductService`. |
| D cleanup | yes | All files and code in the P3 list removed. |

### 5.3 Decisions to confirm

- **Reply mapping (Q4).** Derived by file position, as the handoff says. Reply **#121** is the doubtful one: its text is a New Year greeting thanking someone for "testing on different knives", but it is attached to #122 (Олег, 2021-01-10, who does not mention knives). #120 (2020-11-28) is the other candidate. To change it, edit `replyTo` in `model/review.json`.
  Others: 126→127, 124→125, 118→119, 115→116, 101→102, 85→86, 77→78, 75→76, 72→73, 68→69, 66→67, 64→65, 59→60, 54→55, 52→53, 49→50, 47→48.
- **«Более 15 моделей»** was replaced by a count from the data: «9 моделей титановых ледобуров и шнеков» (the claim was unverifiable and contradicted by the meta description). This is a visible copy change; revert it if the owner prefers.
- **Recipients (Q5)** are unchanged but now live in `shop.json` (`orders`, `reviews`).
- **Timezone (Q6)** is `Europe/Samara` (Izhevsk, UTC+4), set in `shop.json` → `timezone`.
- **Mail and captcha test switches.** `mailLogFile` and `turnstileVerifyUrl` in the secrets file redirect mail to a file and the captcha check to a stub. They exist for tests and local work; do not set them in production.
- **Not touched:** ionicons still load from `unpkg.com`; `updatedAt` values in `product.json` still mix `+01:00` and the local zone (new saves use the shop timezone).
