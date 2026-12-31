=== Elementary Remote Catalog – Store Product Carousel ===
Contributors: elementaryagency
Tags: carousel, slider, storefront, catalog, swiper
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display remote store cover images, titles, excerpts and product links in a persistent-cached carousel. 100% free, no API keys, no paywalls.

== Description ==

**Elementary Remote Catalog** bridges a main WordPress site with a separate storefront running on a subdomain or an external domain. It fetches product cover images, clean titles, short descriptions and product permalinks from a public read-only Store API endpoint and renders them inside an isolated, responsive carousel.

= 100% Free & Open Source — No Upsells, No Paywalls =

Elementary Remote Catalog is completely free and open source under the GPLv2+ license. There is no "Pro" version, no locked settings, no nagging upgrade banners in your WordPress dashboard, no account registration and no telemetry or tracking. Every feature—including unlimited catalogs, background WP-Cron sync, conditional page-cache purging, responsive D/T/M controls, full color/typography styling, Elementor shortcode support and the Gutenberg block—is unlocked out of the box.

= What This Plugin Is (and Is Not) =

To keep expectations clear before you install:

* **What it does:** Fetches public product cover images, clean titles, short descriptions and product links from a remote storefront's public Store API and displays them in a fast, fault-tolerant carousel that links visitors back to the remote store.
* **What it does not do:** It does not import products into your local database, copy images to your Media Library, sync prices/stock/orders or provide a cross-domain shopping cart or checkout. It is purposefully built as a lightweight, read-only remote showcase bridge.

= Key Features =

* **Zero API Keys & One-Sided Setup:** No companion plugin, REST consumer key or webhook configuration is needed on the remote store. Install Elementary Remote Catalog only on the site displaying the showcase.
* **Fault-Tolerant Persistent Storage:** Normalized product items are stored in persistent `post_meta` rather than fragile transients. If a cache cleaner flushes object or transient caches while the remote store is slow or unreachable, your showcase remains intact.
* **Protected Against Broken Responses:** Network timeouts, non-200 HTTP responses or malformed JSON payloads do not erase existing valid product covers. An optional safety lock also preserves existing items if the remote endpoint returns an empty array.
* **Page-Cache Friendly Background Sync:** Synchronization runs via background WP-Cron (`4h`, `6h`, `12h`, `24h`) or manual one-click AJAX sync without blocking frontend visitors. When product data changes (verified via SHA-256 hash comparison), Elementary Remote Catalog conditionally purges supported page-cache plugins (LiteSpeed Cache, WP Rocket, W3 Total Cache, WP Super Cache, WP Fastest Cache and SiteGround Speed Optimizer).
* **Multi-Catalog Architecture:** Create unlimited catalogs pointing to different remote stores or filtered by specific category slugs and IDs.
* **Valid HTML5 Cards & Inline Read More:** Accessible `<article>` card markup without nested anchor tags, theme-inherited typography (`font-family: inherit`), configurable aspect ratios (`original`, `2:3`, `3:4`, `4:5`, `1:1`, `4:3`, `3:2`, `16:9`) and three Read More modes (`Off`, `Inline`, `Separate CTA Button`).
* **Dual Editor Support & Conditional Loading:** Use `[elementary_remote_catalog id="123"]` in Elementor or Classic Editor, or insert the native **Remote Catalog Carousel** (`elementary-remote-catalog/carousel`) Gutenberg block. Bundled Swiper assets load strictly on pages where a catalog is rendered (`0 KB` overhead elsewhere).

= Independent Plugin Notice =

Elementary Remote Catalog is an independent open-source plugin developed by Elementary Agency. It is not affiliated with, endorsed by or sponsored by WooCommerce or Automattic Inc.

= External Services =

Elementary Remote Catalog does not connect to any fixed SaaS server, analytics tracker or developer-owned telemetry endpoint.

When an administrator configures a Target Store Base URL on a catalog, the WordPress server sends read-only server-side HTTP GET requests via `wp_safe_remote_get()` exclusively to that administrator-specified domain:

* `{store_url}/wp-json/wc/store/v1/products` — Fetches public product cover image URLs, titles, short descriptions and permalinks.
* `{store_url}/wp-json/wc/store/v1/products/categories` — Queried only when non-numeric category slugs are configured, to resolve category slugs to numeric IDs.

These requests occur only during background WP-Cron runs or when an authorized editor clicks Sync Now in the WordPress admin dashboard. No visitor personal data is transmitted during synchronization. On the public frontend, product cover `<img>` tags load directly from the configured remote store domain (`loading="lazy"`), meaning standard browser image requests are served by that remote store under its own privacy policy.

= Bundled Third-Party Libraries =

* **Swiper** (v11, `assets/vendor/swiper/`): Copyright (c) 2019 Vladimir Kharlampidi. Licensed under the MIT License. Website: https://swiperjs.com — Source repository: https://github.com/nolimits4web/swiper

== Installation ==

1. Upload the `elementary-remote-catalog` folder to `/wp-content/plugins/` or install `elementary-remote-catalog.zip` via **Plugins -> Add New Plugin -> Upload Plugin**.
2. Activate **Elementary Remote Catalog – Store Product Carousel** through the **Plugins** screen in WordPress.
3. Navigate to **Remote Catalog -> Add New Catalog**.
4. Enter your target store base URL (for example, `https://events.example.com`), configure optional category slugs or IDs and click **Sync Now** to preview fetched covers.
5. Publish the catalog and embed `[elementary_remote_catalog id="123"]` in Elementor or Classic Editor, or select the catalog using the **Remote Catalog Carousel** block in the Block Editor.

== Frequently Asked Questions ==

= Is this plugin completely free or are features locked behind a Pro version? =

It is 100% free and open source under GPLv2+. There is no Pro version, no paywall, no license key and no locked settings.

= Do I need to install anything on the remote store? =

No. Elementary Remote Catalog connects to the standard public read-only Store API (`/wp-json/wc/store/v1/products`) exposed by modern storefronts out of the box.

= Are remote cover images copied into my local Media Library? =

No. To keep your main site lightweight, Elementary Remote Catalog stores only the remote cover image URL and dimensions in `post_meta` and renders it directly with `loading="lazy"` and `decoding="async"`.

= What happens if the remote store goes offline temporarily? =

Elementary Remote Catalog continues serving the last valid product dataset from persistent `post_meta` and logs the HTTP or network error inside the catalog's admin diagnostics panel.

= Does it load CSS or JavaScript on pages without a carousel? =

No. Swiper and Elementary Remote Catalog frontend assets are enqueued strictly on pages where the `[elementary_remote_catalog]` shortcode or `elementary-remote-catalog/carousel` block is rendered.

== Changelog ==

= 1.0.1 =
* Added vector and PNG plugin icons for the WordPress.org plugin directory.
* Updated the Gutenberg block editor icon and preview badge to match the Elementary brand palette (#6431f6).
* Clarified documentation in readme.txt and README.md regarding the 100% free open-source commitment (no upsells, no paywalls and no telemetry) and read-only scope.

= 1.0.0 =
* Initial public release.
* Fault-tolerant Store API synchronization engine with persistent `post_meta` storage, concurrency lock, SHA-256 change detection and conditional page-cache purging.
* Multi-catalog CPT management with five-tab configuration UI, live AJAX synchronization and cover thumbnail verification preview.
* Responsive Desktop, Tablet and Mobile Swiper carousel renderer with scoped `--erc-*` CSS custom properties, overflow isolation and inline/button Read More modes.
* Shared `[elementary_remote_catalog id="..."]` shortcode and no-build `elementary-remote-catalog/carousel` Gutenberg dynamic block (compatible up to WordPress 7.2).

== Upgrade Notice ==

= 1.0.1 =
Visual branding updates for the plugin directory and block editor along with clearer documentation.

= 1.0.0 =
Initial stable release of Elementary Remote Catalog.