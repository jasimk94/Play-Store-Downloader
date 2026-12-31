# APKFlow — Play Store Direct APK Downloader (Laravel 12 + MySQL)

A complete, mobile-and-desktop responsive Google Play Store APK Downloader built with **Laravel 12** and **MySQL**.

## Demo & Visual Assets

| Hero Showcase | Security & Verification | Bundle APK Installer | Social / OpenGraph Banner |
| :---: | :---: | :---: | :---: |
| ![APKFlow Hero Showcase](public/images/hero-showcase.jpg) | ![APKFlow Safety Shield](public/images/safety-shield.jpg) | ![APKFlow Bundle Installer](public/images/installer-banner.jpg) | ![APKFlow OpenGraph Share Banner](public/images/og-share.jpg) |

- **SVG Favicon:** [`public/images/favicon.svg`](public/images/favicon.svg)
- **Self-Hosted Play Store Bridge:** [`tools/playstore-bridge/server.py`](tools/playstore-bridge/server.py)

## Key Features

- **Play Store URL or Package Name Lookup** — Paste any `https://play.google.com/store/apps/details?id=...` URL, `market://` link, or package ID (`com.whatsapp`) with live autocomplete suggestions (`/api/suggest`).
- **4 Strictly Enforced Download Engine Modes (Admin Panel → Own Engine & API)** — Switching modes clears stale cache immediately so the selected engine always runs:
  1. **`own_playstore`** — Self-hosted **Own Direct Google Play System** (`apkeep` CLI or local Python bridge in [`tools/playstore-bridge/`](tools/playstore-bridge/)) for downloading **brand-new Play Store–only apps**, with automatic **Split APK / App Bundle (`.apks`) zip bundling**. Zero third-party paid APIs.
  2. **`external_api`** — Custom External API URL + optional Bearer token (`{package}`, `{arch}`, `{android}`, `{lang}`).
  3. **`builtin_mirrors`** — Built-in direct CDN mirrors (Aptoide + F-Droid), zero setup required.
  4. **`hybrid_auto`** — Manual Override → Own Engine → External API → Direct CDN.
  - Includes a **`Test Selected Engine`** diagnostic button right inside the Admin Panel.
- **Official Play Store Icons, Screenshots Gallery & Details** — Scrapes real app icons, swipeable official screenshots with fullscreen Lightbox zoom, full expandable description, rating, installs count, updated date, technical specs, and copyable package name.
- **10-Second Processing Page + Post-Countdown Ads + Cloudflare Turnstile CAPTCHA** — Server-enforced signed `download_tokens` countdown reveals the post-timer ad slot and (when configured in Admin Panel) **Cloudflare Turnstile verification** before the final download button executes.
- **Dedicated Bundle APK Installer Page (`/apk-installer`)** — Standalone page for your own `.apks` / `.xapk` / `.apk` installer. From **Admin → APK Installer Page**, either **upload your own `.apk` file** (auto-computes size & SHA-256 checksum) or paste your own direct download URL, with live download counter, features list, and changelog.
- **Extra UX Features** — Dark/Light mode toggle (zero-flash), Offline SVG QR Code modal (`/app/{package}/qr`), Web Share / Copy Link + toast notifications, Broken Link / DMCA Report modal & Admin Inbox, Explore Apps tabs (`Recent`, `Most Downloaded`, `Featured`), top Announcement Bar, Footer Social links, 6 CMS/Legal pages (`Privacy Policy`, `Terms of Service`, `DMCA`, `Install APK Guide`, `About Us`, `Contact Us`), and a 4-column responsive footer.
- **A-to-Z Admin Panel (`/admin`)** — Mobile slide-over sidebar drawer with icons, 5 KPI cards, Engine Health diagnostics, Ads Manager (8 placements + master ON/OFF switch), Cloudflare Turnstile config, SEO & verification tags, dynamic `/sitemap.xml` & `/robots.txt`, Apps/Overrides manager, Reports Inbox, FAQs, Pages, Logs, CSV exports (`Apps` & `Logs`), Cache Clear, Maintenance Mode, and Admin Profile.

## Quick Setup (MySQL — Local / cPanel / VPS)

```bash
composer install
cp .env.mysql.example .env
php artisan key:generate
# Edit .env with your MySQL DB_DATABASE, DB_USERNAME, DB_PASSWORD
php artisan migrate --seed
php artisan serve
```

## Enabling Own Direct Google Play Engine (Play Store–Only Apps)

See [`tools/playstore-bridge/README.md`](tools/playstore-bridge/README.md) for installing `apkeep` and configuring your dedicated Google burner account Email + AAS Token (or running the optional local Python HTTP bridge `server.py`).

## Default Admin Login (Change Immediately!)

- **URL:** `/admin/login`
- **Email:** `admin@apkflow.local` (or `ADMIN_EMAIL` in `.env`)
- **Password:** `admin12345` (or `ADMIN_PASSWORD` in `.env`)
