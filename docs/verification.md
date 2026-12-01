# Safety-release verification

Version 1.0.2, 1 December 2026. Issue: https://github.com/craigsimps/featured-category-widget/issues/1

## Results

| Check | Result |
| --- | --- |
| Original integration regressions | 16 failures / 17 checks before fixes |
| Actual AJAX action dispatch regression | 10 failures / 25 checks before explicit AJAX wrapper; all passed afterwards |
| WordPress 7.1.5 / PHP 8.4.19 | 26 passed, no runtime warnings |
| WordPress 7.1.5 / PHP 8.1 | 26 passed, no runtime warnings |
| WordPress 6.0 / PHP 8.1 | 25 passed, no runtime warnings |
| Shared formguardwp / WordPress 7.1.5 | 25 passed; fixture categories removed; widget settings and sidebars unchanged |
| Headless Chromium browser on isolated WordPress 7.1.5 / Twenty Seventeen | 14 passed, no JavaScript errors |
| PHPCS WordPress + PHPCompatibilityWP | Before: 75 errors / 3 warnings. After: clean, with documented file-layout exclusions |
| Plugin Check, original runtime files | 35 errors / 8 warnings |
| Plugin Check, 1.0.2 runtime package | 0 errors / 1 justified translation-loader warning; see release.md |
| PHP and JavaScript syntax; Composer validation; whitespace check | Passed |
| Independent defensive code review, including final AJAX wrapper | No Important or Critical findings |

## Fixes and regression coverage

`tests/integration.php` is the automated suite, also run by GitHub Actions. AJAX tests dispatch the registered WordPress action, rather than only calling the method directly.

| Fix | Regression evidence |
| --- | --- |
| PHP 8 chooser option assembly | Authorized action returns category option HTML; browser dropdown repopulates successfully |
| AJAX nonce and edit_theme_options checks | Missing/invalid nonce and user without permission rejected; browser verifies HTTP 403 for administrator nonce failures and subscriber request |
| Taxonomy normalization and access | Malformed, private, restricted and unregistered taxonomies denied; public custom taxonomy accepted; internal form ignores unrelated POST values |
| Invalid/deleted terms and failed links | Invalid taxonomy/ID and an actually deleted cached term produce no output; failed featured/child links handled safely; browser page stays HTTP 200 after category deletion |
| Settings validation and checkbox defaults | Invalid IDs/sizes/taxonomies, array inputs, mismatched taxonomy terms and missing checkboxes handled without warnings |
| Contextual escaping | Existing title/admin values checked at output; normal title, description and child links still render |
| Widget cache invalidation | Markup from the previous release is ignored using versioned cache keys (regression failed before the fix); updated settings appear immediately; public custom taxonomy edits invalidate cached markup |
| Scoped, versioned assets | Dashboard excludes widget assets; Widgets screen includes nonce and script; unused public widget skips CSS, rendered widget gets version 1.0.2 |

The browser run also checked an actual linked attachment, category description, child link, versioned stylesheet, and absence of JavaScript errors. It used a disposable install, temporary categories/widgets/page/users and attachment, without changing the shared site's theme or widget configuration. Those fixtures were cleaned up.

On the shared site, all changes were made under project 23's `formguardwp-test-site` lease. No plugin symlink, widget, page or user was added. Integration categories were removed in `finally`; category count and hashes of widget/sidebars options matched before and after. Plugin Check was temporarily activated for the package scan and returned to its original inactive state. FormGuard and other agents' files were untouched.

Plugin Check is run on the distributable (PHP, readmes, assets and translations), rather than shipping development tooling to WordPress.org. It does not replace runtime or browser tests. Review found the original assessment's safety concerns addressed; it does not establish any broader security certification.
