# Tests

No Composer, no PHPUnit: the PHP suite uses a ~100-line runner (`tests/run.php`), the JS suite uses `node:test`.
`tests/` and `tools/` are blocked by `.htaccess`, so nothing here is served in production.

```bash
tests/all.sh                  # everything: PHP, JS, .htaccess under Apache (Docker), php -l
php tests/run.php             # PHP unit + integration
php tests/run.php unit        # PHP unit only (about 3 s)
php tests/run.php integration # PHP against a real php -S server (about 15 s)
php tests/run.php --filter=OrderHandler
node --test "tests/js/*.test.js"
tests/apache/check.sh         # .htaccess under php:8.3-apache in Docker (skips without Docker)
```

## What is where

| Path | What it checks |
|---|---|
| `tests/unit/*Test.php` | Model classes and the view fragments that can run in-process (`reviewItem`, `productReviews`, sitemap, feeds). Fixtures live in `tests/fixtures/`. |
| `tests/integration/*Test.php` | A temporary copy of the site on `php -S` with a fake Cloudflare endpoint and a mail log file: routes and statuses, order and review flows (Post/Redirect/Get, captcha, escaping), login, CSRF, throttling, cookies. The real `model/product.json` is never touched. |
| `tests/js/*.test.js` | `static/app.js` with a stubbed DOM: config selection, order and review forms, Metrica goals. `links.json` is shared with the PHP link-filter test so both rules stay identical. |
| `tests/apache/check.sh` | Closed files (403), public pages, real 404 for missing assets, http to https and www to non-www redirects, no cookie for anonymous visitors. |

A PHP warning, notice or deprecation inside a test fails that test.

## Coverage

PHP line coverage needs a driver, which PHP does not ship with: **pcov** (fast, recommended) or Xdebug in coverage mode.

```bash
pecl install pcov                       # once
php tests/run.php --coverage            # table + coverage/lcov.info
php tests/run.php --coverage --min=80   # exit 1 below 80 %
tests/all.sh --coverage
```

Without a driver, `--coverage` exits with a message instead of printing wrong numbers. Whole pages that include
`header/head.php` run only in the integration tests (separate `php -S` processes), so their lines are not counted;
the in-process unit tests cover the model layer and the view fragments.

JS coverage is built into `tests/all.sh` (`node --experimental-test-coverage`, `static/app.js` only). The lines
left uncovered are the Swiper, Plyr and lazy-poster initialisers, which only wrap third-party libraries.

## Writing tests

- Extend `TestCase` (`tests/support/TestCase.php`); every `test*` method runs after `setUp()`.
- Replace shared state, never read the real shop config in a unit test: `ShopConfig::override(ShopConfig::fromArray([...]))`, and `override(NULL)` in `tearDown()`.
- Pass services fixture files: `new ProductService($this->fixture("products.json"))`.
- `error_log()` output from the code under test goes to a temp file (`ini_get("error_log")`), not the console.
