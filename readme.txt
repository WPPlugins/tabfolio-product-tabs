=== TabFolio — Product Tabs & FAQ for WooCommerce ===
Contributors: tabkit
Tags: woocommerce, product tabs, custom tabs, faq, tabs
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add unlimited custom product tabs to WooCommerce, reuse them by category, and import tabs from older Custom Product Tabs plugins.

== Description ==

TabFolio adds tabs to WooCommerce product pages: ingredients, size guide, shipping and returns, FAQ, care instructions, specification tables or anything else you need. Content accepts text, images, HTML and shortcodes.

**Why TabFolio**

The two most used product tab plugins stopped being maintained. TabFolio imports their tabs with one click, so you can switch without re-typing product content:

* Import from *Custom Product Tabs for WooCommerce* (YIKES)
* Import from *Custom Product Tabs Lite* (SkyVerge)
* Your old data is left in place, so you can roll back by deactivating TabFolio

**Free features**

* Unlimited custom tabs per product, with a rich content area (text, images, HTML, shortcodes)
* Reusable global tabs, applied to every product or selected product categories
* Order control and the option to hide the default Description, Additional information or Reviews tabs
* Import tools for the two abandoned tab plugins
* Works with classic themes and block themes (shortcode `[tabfolio_tabs]` for block templates and page builders)
* HPOS and WooCommerce Blocks declared compatible
* Translation ready, no tracking, no external requests

**TabFolio Pro**

* Accordion, vertical and boxed tab layouts
* Rules by category, tag, attribute and product type
* FAQ and specification structured data for search results
* AI tab writing with your own API key (OpenAI, Gemini, Claude)
* 20 ready-made tab templates
* CSV import and export, WP All Import integration
* Priority support

== Installation ==

1. Go to Plugins → Add New and search for TabFolio, or upload the plugin zip.
2. Activate WooCommerce, then activate TabFolio.
3. Edit a product and use the *TabFolio: product tabs* box under the editor.
4. For tabs shared by many products, open WooCommerce → TabFolio → Global tabs.
5. Coming from Custom Product Tabs? Open WooCommerce → TabFolio → Import and press Import.

== Frequently Asked Questions ==

= Do I lose my tabs if I deactivate TabFolio? =
No. Tabs are stored in your own database and the old plugins' data is never modified.

= Does it work with block themes? =
Yes. On block themes the tabs render through the Product Details block, or with the `[tabfolio_tabs]` shortcode wherever you place it.

= Can I use HTML and shortcodes in tab content? =
Yes, tab content runs through the standard WordPress content filters.

== Screenshots ==

1. Product tab editor inside the product screen.
2. Global tabs with category rules.
3. One-click import from Custom Product Tabs.
4. Tabs on the storefront product page.

== Changelog ==

= 0.1.1 =
* Admin notices are limited to the relevant screens (TabFolio pages and the Plugins screen), dismissible, and disappear once the cause is resolved.
* Removed the promotional block from the plugin's admin screen.
* Every admin request checks a nonce and the user's capability; admin screens no longer read view or notice parameters from the URL.
* Uninstall clean-up now uses WordPress core APIs.

= 0.1.0 =
* First release: product tabs, global tabs, settings, import from YIKES and SkyVerge plugins.

== Upgrade Notice ==

= 0.1.1 =
Admin notice and request handling fixes from the directory review.

= 0.1.0 =
First release.
