# AGENTS.md

This file gives future coding agents project-specific guidance for maintaining the AcroRed website.

## Project Overview

This repository is the AcroRed public website. It is primarily static HTML with a few PHP endpoints for visitor logs and IP lookup.

- Main site pages are top-level `.html` files.
- Markdown files document page specs and content requirements.
- Images and videos are stored in `pic/`.
- Downloadable public files are stored in `download/`.
- Runtime visitor logs are written under `log/` and must not be committed.

There is currently no Node, Composer, or build pipeline. Pages are intended to be deployed directly to a PHP-capable web host.

## Important Constraints

- Do not modify `data_collection.php` unless the user explicitly asks for it.
- Do not commit runtime visitor logs, generated CSV exports, `.DS_Store`, diagnostics, or test-only pages.
- Do not hard-code API keys, passwords, tokens, or secrets in PHP, HTML, Markdown, or JavaScript.
- Keep changes scoped. This site has repeated HTML blocks, so avoid broad refactors unless the user asks.
- Preserve Traditional Chinese copy unless asked to rewrite content.

## Security Notes

- `ip_location.php` and `ipl.php` should read the IP2Location key from the `IP2LOCATION_API_KEY` environment variable.
- `visit.html`, `visit_log_download.php`, and `clear_logs.php` are admin-like functions and should be protected before production use.
- `php_info.php`, network diagnostics, and test pages are intentionally ignored by Git and should not be deployed publicly.
- Avoid disabling SSL certificate verification in outbound PHP requests.

## Git Hygiene

Before committing, check:

```bash
git status --short
rg -n "api[_-]?key|password|secret|token|phpinfo\\(|EFCE701468CC1A1F56A40CF80486E24C" -S .
find . -name ".DS_Store" -o -name "visit.json" -o -name "visit*.csv"
```

Expected:

- No `.DS_Store` files.
- No real API keys or secrets.
- No `log/visit.json` or generated visit CSV files.
- Test and diagnostic pages should appear as ignored files, not tracked files.

## HTML Maintenance

- Most pages duplicate header navigation, dropdown logic, SEO metadata, and shared styles.
- When editing navigation, compare against `nav.md` and update all public pages consistently.
- Keep local asset references valid. Run a link/resource scan after changing image, video, PDF, or page paths.
- Chinese pages should preferably use `lang="zh-Hant"` or `lang="zh-TW"` instead of `lang="en"`.
- Keep SEO tags present on public pages: `title`, `description`, `keywords`, `og:title`, `og:description`, and `og:type`.

## Assets

- Large assets live in `pic/`; many are MP4 product demos.
- Prefer existing assets over adding duplicates.
- If replacing videos, preserve poster images where practical.
- For performance, use `preload="metadata"` for videos unless immediate playback is required.

## Recommended Improvement Roadmap

1. Protect admin/log pages with authentication, token checks, or IP allowlists.
2. Restore SSL verification in outbound IP lookup requests.
3. Change HTML language attributes to Traditional Chinese.
4. Extract shared CSS and JavaScript into reusable files.
5. Consolidate repeated navigation/header markup through PHP includes or a simple static generation workflow.
6. Add per-page SEO descriptions instead of using the same description everywhere.
7. Optimize large images and videos for production delivery.

## Verification Notes

This workspace may not have `php` or `node` installed. If available, run:

```bash
for f in *.php; do php -l "$f"; done
```

If PHP is unavailable, report that limitation and perform static scans instead.
