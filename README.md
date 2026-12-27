# Elementary Remote Catalog – Store Product Carousel

Elementary Remote Catalog is a lightweight, standalone WordPress plugin that displays product cover images, clean titles, short descriptions, and product links from a remote storefront (subdomain or separate domain) inside a persistent-cached, responsive carousel without API keys or companion plugins.

Elementary Remote Catalog is an independent open-source plugin developed by [Elementary Agency](https://elementary.com.tr) and is not affiliated with, endorsed by, or sponsored by WooCommerce or Automattic Inc.

## Key Features

- **One-Sided Setup & Zero API Keys:** Connects to the remote store's public, read-only Store API endpoint (`{store_url}/wp-json/wc/store/v1/products`). No consumer keys, webhooks, or helper plugins are required on the target store.
- **Persistent `post_meta` Storage:** Normalized product items are stored in persistent `post_meta` rather than volatile transients, preventing blank showcases when object or transient caches are flushed.
- **Fault-Tolerant Sync Protection:** Network timeouts, non-200 HTTP responses, or malformed JSON payloads leave existing cached covers intact and record the failure only in admin sync diagnostics. An optional safety lock also preserves existing items if the remote endpoint returns an empty array.
- **Page-Cache Friendly WP-Cron & Conditional Purge:** Synchronization runs in the background (`4h`, `6h`, `12h`, `24h`) or via one-click manual AJAX sync. Supported page-cache plugins (LiteSpeed Cache, WP Rocket, W3 Total Cache, WP Super Cache, WP Fastest Cache, SiteGround Speed Optimizer) are purged conditionally when the SHA-256 dataset hash changes.
- **Multi-Catalog Architecture:** Create multiple catalogs pointing to different remote stores or filtered by comma-separated category IDs and slugs.
- **Valid HTML5 Cards & Inline Read More:** Accessible `<article>` card structure without nested anchor tags, theme-inherited typography (`font-family: inherit`), configurable aspect ratios (`original`, `2:3`, `3:4`, `4:5`, `1:1`, `4:3`, `3:2`, `16:9`), and three Read More modes (`Off`, `Inline`, `Separate CTA Button`).
- **Dual Editor Support & Conditional Loading:** Shared PHP renderer powers both the `[elementary_remote_catalog id="123"]` shortcode and the no-build `elementary-remote-catalog/carousel` Gutenberg block. Bundled Swiper assets load strictly on pages where a catalog is rendered.

## Requirements

- WordPress 6.5 or higher (tested up to 7.2)
- PHP 7.4 or higher

## Directory Structure

    elementary-remote-catalog/
    ├── .gitignore
    ├── .distignore
    ├── LICENSE
    ├── README.md
    ├── readme.txt
    ├── elementary-remote-catalog.php
    ├── uninstall.php
    ├── includes/
    │   ├── class-sanitize.php
    │   ├── class-cpt.php
    │   ├── class-sync.php
    │   ├── class-admin-meta.php
    │   ├── class-renderer.php
    │   └── class-block.php
    └── assets/
        ├── vendor/
        │   └── swiper/
        │       ├── swiper-bundle.min.css
        │       └── swiper-bundle.min.js
        ├── css/
        │   ├── frontend.css
        │   └── admin.css
        └── js/
            ├── frontend.js
            ├── admin.js
            └── block-editor.js

## Installation

1. Upload the `elementary-remote-catalog` folder to `/wp-content/plugins/` or install `elementary-remote-catalog.zip` through **Plugins -> Add New Plugin -> Upload Plugin**, then activate the plugin.
2. Open **Remote Catalog -> Add New Catalog** in the WordPress admin menu.
3. Enter the target store base URL under **1. Source & Filters** and optionally specify category IDs or slugs.
4. Click **Sync Now** to verify the fetched cover thumbnails under **2. Sync & Preview**, adjust card and carousel styling, and publish the catalog.
5. Embed `[elementary_remote_catalog id="123"]` in Elementor or Classic Editor, or insert the **Remote Catalog Carousel** block in the Block Editor.

## Building the Distributable ZIP

    rm -rf dist elementary-remote-catalog.zip && mkdir -p dist/elementary-remote-catalog && COPYFILE_DISABLE=1 cp elementary-remote-catalog.php uninstall.php readme.txt LICENSE dist/elementary-remote-catalog/ && COPYFILE_DISABLE=1 cp -R includes assets dist/elementary-remote-catalog/ && (cd dist && COPYFILE_DISABLE=1 zip -rqX ../elementary-remote-catalog.zip elementary-remote-catalog -x '*.DS_Store' '*/.DS_Store' '._*' '*/._*') && rm -rf dist

## Third-Party Libraries & License

- **Elementary Remote Catalog:** GPL-2.0-or-later (https://www.gnu.org/licenses/gpl-2.0.html) — Author: [Elementary Agency](https://elementary.com.tr)
- **Swiper (`assets/vendor/swiper/`):** MIT License — Copyright (c) 2019 Vladimir Kharlampidi ([https://swiperjs.com](https://swiperjs.com))