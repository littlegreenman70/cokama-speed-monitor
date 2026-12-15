# Progress

## v1.0.0 (first release candidate)

Done:
- [x] Plugin built on `iworksie/tools-core` 1.1.2 (Strauss-prefixed, shared iWorks Tools menu)
- [x] Settings: pages (max 10, own site only), devices, daily/weekly schedule, alerts, retention, API key
- [x] PSI client + parser (score, lab metrics, CrUX field metrics with page/origin scope, top 3 fixes)
- [x] History table, CSV export, delete history, retention pruning
- [x] Cron queue (one test per tick, retry once on 429/5xx, lock), digest alert email
- [x] Overview / History / Settings screens, sparkline trend, plain-English fixes
- [x] uninstall.php removes table, options, transients, cron events (multisite aware)
- [x] PHPCS (WPCS + PHPCompatibilityWP 7.4+) clean, PHPStan level 6 clean
- [x] 37 unit tests, 28 integration tests
- [x] Verified locally: unit + integration on PHP 7.4, 8.1, 8.3, 8.4 against WordPress 6.5.7 and 7.1.5
- [x] Built zip lints on PHP 7.4; Plugin Check: no errors
- [x] Browser walkthrough on WP 6.5.7/PHP 7.4 and WP 7.1.5/PHP 8.4 (fake PSI responses): no JS errors, no PHP notices from the plugin

Before wordpress.org submission:
- [ ] Run against the live Google API with a real key on iworks.ie (only faked responses were possible in the build sandbox)
- [ ] Real screenshots for `.wordpress-org/` (screenshot-1..4, taken on a real site, not fixtures)
- [ ] Banner (772x250, 1544x500) and icon (128, 256), same as Health Check

## 2026-11-28 final 1.0.0 pass
- Plural forms for finished-with-failures JS string via `wp.i18n._n` / singular+plural localize; `wp-i18n` dependency + `wp_set_script_translations`.
- Lint/analyse/unit/integration/build/Plugin Check re-run; zip refreshed in ~/Downloads.

## 2026-11-29 version 1.2.18
- [x] Bumped Version header, constant, Stable tag, pot, changelog to 1.2.18

## 2026-11-29 version 1.2.19
- [x] Accept and canonicalise this site's www / non-www twin in monitored page settings.
- [x] Bumped Version header, constant, Stable tag, pot and changelog to 1.2.19

## 1.2.19 footer

- Pass site_page_url + service_line into shared core footer.

## 1.2.19 phpcs (2026-11-30 Europe/Dublin)

- PHP 8.3 quality: aligned Core::boot array arrows after site_page_url was added.

## v1.2.20 Cokama rename (2026-12-01 Europe/Dublin)

- Renamed to Cokama Speed Monitor (`cokama-speed-monitor`, `COKAMA_SM_`, `cokama_sm_`).
- Shared core 1.3.0 (`cokama/tools-core`).
- Path helpers use WordPress directory APIs. Output escaped late.

## 2026-12-01 (Prompt 15 follow-up)

- Require tagged `cokama/tools-core` ^1.3 so CI can resolve the renamed core on GitHub main.

## Prompt 15: translation pass (2026-12-15)

- Every PHP, JS and user-facing literal wrapped with gettext functions using the literal `cokama-speed-monitor` domain, with `/* translators: */` comments and numbered placeholders where needed.
- `languages/cokama-speed-monitor.pot` regenerated after the core domain rewrite so it includes bundled core strings.
- Draft `de_DE`, `fr_FR`, `es_ES`, `it_IT`, `nl_NL` `.po`, `.mo` and JS `.json` files added; `bin/build-i18n.sh` and `bin/build.php` include `languages/` in builds.
- `bin/check-i18n.sh` added and wired into CI; readme changelog and translate.wordpress.org FAQ entry added under 1.2.21.
- Translation proof PHPUnit integration test added; quick targeted run passed. Next: nightly review (full PHPUnit, Playwright, screenshots, local smoke, Plugin Check, zip build, CI checks).
