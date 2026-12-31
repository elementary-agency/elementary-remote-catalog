# Elementary Remote Catalog – Store Product Carousel

100% free, lightweight, and standalone WordPress plugin that displays product cover images, clean titles, short descriptions, and product links from a remote storefront (subdomain or separate domain) inside a persistent-cached, responsive carousel. Every feature, responsive breakpoint control, styling option, and cache-purge integration is unlocked out of the box — no Pro tier, no paywalls, no API keys, no account registration, and no dashboard upsell banners.

- **WordPress.org:** https://wordpress.org/plugins/elementary-remote-catalog/
- **Repository:** https://github.com/elementary-agency/elementary-remote-catalog
- **Author:** [Elementary Agency](https://elementary.com.tr)
- **Version:** 1.0.0
- **Requires WordPress:** 6.5+ (Tested up to 7.2) · **Requires PHP:** 7.4+
- **License:** [GPL-2.0-or-later](https://www.gnu.org/licenses/gpl-2.0.html)

## What This Plugin Is (and Is Not)

- **What it does:** Connects read-only to a remote storefront's public Store API (`/wp-json/wc/store/v1/products`), caches normalized product covers, titles, short descriptions, and permalinks in persistent `post_meta`, and displays them in a fast, fault-tolerant responsive carousel linking back to the remote store.
- **What it does not do:** It does not import products into your local database, copy remote images into your Media Library, sync live prices/stock/orders, or provide a cross-domain shopping cart or checkout.

## Key Features

- **100% Free & Open Source (No Upsells, No Paywalls):** Completely free under GPLv2+. No Pro add-on, no locked settings, no nagging upgrade notices, no telemetry, and no external account required.
- **One-Sided Setup & Zero API Keys:** Connects to the remote store's public, read-only Store API endpoint (`{store_url}/wp-json/wc/store/v1/products`). No consumer keys, webhooks, or helper plugins are needed on the target store.
- **Persistent `post_meta` Storage:** Normalized product items are stored in persistent `post_meta` rather than fragile transients, preventing blank showcases when object or transient caches are flushed.
- **Fault-Tolerant Sync Protection:** Network timeouts, non-200 HTTP responses, or malformed JSON payloads never overwrite existing valid covers; failures are logged only in admin sync diagnostics. An optional safety lock also preserves existing items if the remote endpoint returns an empty list.
- **Page-Cache Friendly WP-Cron & Conditional Purge:** Synchronization runs in the background (`4h`, `6h`, `12h`, `24h`, or `Manual`) or via one-click AJAX sync. LiteSpeed Cache, WP Rocket, W3 Total Cache, WP Super Cache, WP Fastest Cache, and SiteGround Speed Optimizer are purged conditionally only when the SHA-256 dataset hash changes.
- **Multi-Catalog Architecture:** Create unlimited catalogs pointing to different remote stores or filtered by comma-separated category IDs and slugs, with live HTTP status badges and thumbnail verification previews.
- **Responsive Carousel & Accessible HTML5 Cards:** Local Swiper v11 carousel with Desktop (`1025px+`), Tablet (`768px–1024px`), and Mobile (`0–767px`) controls, valid `<article>` cards without nested anchors, theme-inherited typography (`font-family: inherit`), configurable aspect ratios (`original`, `2:3`, `3:4`, `4:5`, `1:1`, `4:3`, `3:2`, `16:9`), and three Read More modes (`Off`, `Inline`, `Separate CTA Button`).
- **Dual Editor Support & Conditional Loading (`0 KB` Overhead):** Shared PHP render engine powers both `[elementary_remote_catalog id="123"]` (Elementor / Classic Editor) and the no-build `elementary-remote-catalog/carousel` Gutenberg block. Frontend CSS/JS loads strictly on pages where a catalog is rendered.

## Architecture Overview

| Module | Identifier / Scope | Role |
| :--- | :--- | :--- |
| **Remote Sync Engine** | `Elementary_RC_Sync` | Read-only Store API client (`wp_safe_remote_get`), category slug-to-ID resolution, 60s concurrency lock, persistent `post_meta`, SHA-256 change detection. |
| **Background Scheduler** | `elementary_rc_cron_sync` | Hourly WP-Cron runner checking per-catalog intervals and triggering conditional page-cache purges on data changes. |
| **Multi-Catalog CPT** | `elementary_rc` | Non-public CPT with copyable shortcodes, status badges, inline sync, and a 5-tab settings panel. |
| **Shared Renderer** | `Elementary_RC_Renderer` | Scoped `--erc-*` CSS custom properties, overflow isolation (`min(100%, 100vw)`), and zero-CLS pre-JS layout. |
| **Gutenberg Block** | `elementary-remote-catalog/carousel` | Vanilla JS dynamic block (`apiVersion: 3`, WP 6.5–7.2 compatible, zero build step). |

## Installation & Packaging

1. Upload the `elementary-remote-catalog` folder to `/wp-content/plugins/` or install `elementary-remote-catalog.zip` via **Plugins -> Add New Plugin -> Upload Plugin**, then activate the plugin.
2. Open **Remote Catalog -> Add New Catalog**, enter your target store base URL, and click **Sync Now** to preview fetched covers.
3. Publish the catalog and embed `[elementary_remote_catalog id="123"]` in Elementor or Classic Editor, or insert the **Remote Catalog Carousel** block in the Block Editor.

Build a clean distributable `elementary-remote-catalog.zip` from the repository root:

    rm -rf dist elementary-remote-catalog.zip && mkdir -p dist/elementary-remote-catalog && COPYFILE_DISABLE=1 cp elementary-remote-catalog.php uninstall.php readme.txt LICENSE dist/elementary-remote-catalog/ && COPYFILE_DISABLE=1 cp -R includes assets dist/elementary-remote-catalog/ && (cd dist && COPYFILE_DISABLE=1 zip -rqX ../elementary-remote-catalog.zip elementary-remote-catalog -x '*.DS_Store' '*/.DS_Store' '._*' '*/._*') && rm -rf dist

## Third-Party Credits & License

- Released under the [GPL-2.0-or-later](https://www.gnu.org/licenses/gpl-2.0.html) license by [Elementary Agency](https://elementary.com.tr).
- **Swiper** (https://swiperjs.com) is bundled locally under the MIT License (`assets/vendor/swiper/`) and loaded conditionally only on pages rendering a catalog carousel.
- Elementary Remote Catalog is an independent open-source plugin and is not affiliated with, endorsed by, or sponsored by WooCommerce or Automattic Inc.