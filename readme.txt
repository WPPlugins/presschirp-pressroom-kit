=== PressChirp Pressroom Kit ===
Contributors: pantheracc
Tags: press, newsroom, press releases, media, press kit
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create a press room with release pages, press contacts, web preview images and local statistics, without editing your theme.

== Description ==
PressChirp adds a press room to your website:

* A responsive press release overview on any page, using the [presschirp] shortcode or the built-in archive.
* Individual release pages that use your theme's header and footer.
* Shared press contacts that can be selected per release, including WPML translations. There is no limit on the number of contacts.
* A web preview image per release for the overview and the release page.
* Local, aggregated view statistics without cookies or visitor profiles.
* Release duplication, a settings screen that creates the overview page, and an optional uninstall cleanup.

A public plugin credit with a logo and link is optional and disabled by default.

A separate Pro plugin is available. It adds downloadable original press media with captions and credits, PDF text editions and ZIP media packages. Pro is installed as its own plugin; this plugin does not contain Pro code, and every feature included here works without a license.

Shared press contacts can be created and edited by editors and administrators. Authors can select existing contacts. Contact details are limited to 4,000 characters.

== Installation ==
1. Install and activate the plugin. No license or account is required.
2. Open Press releases > Settings to create an overview page or select an existing page.
3. Publish one or more press contacts.
4. Create a release with a title, body, excerpt and optional web preview image. Select the contact and publish.

Use [presschirp] to display the overview. Changing its page does not change individual release URLs.

== External services ==
The plugin includes the Freemius SDK for optional account connection, Pro license activation, checkout and premium updates. The plugin can be used without connecting an account. When you choose to connect or activate a license, the SDK sends the user, website, plugin and license information needed for those functions to Freemius. Payments are processed through the Freemius checkout. Email marketing consent is a separate choice. Local pressroom view counters do not use Freemius analytics.

Service: https://freemius.com/
Privacy policy: https://freemius.com/privacy/
Terms: https://freemius.com/terms/

== Frequently Asked Questions ==
= How are views counted? =
Local aggregate counters do not store cookies, IP addresses or visitor identifiers. JavaScript counts once per visible page load. Editors and recognized bots are excluded. Counts are not unique visitors and cannot be reconstructed for earlier visits. Public counters cannot completely prevent manipulation.

= What happens when switching from Pro to Free? =
Releases, contacts and media assignments remain stored. Without the Pro plugin, original media downloads, PDF and ZIP exports are not shown.

= Are media files protected? =
WordPress media files are public. License checks control the plugin download routes, not direct file URLs already known to a visitor.

= Does it support WPML? =
Releases and contacts are translatable. Web preview images are copied. Pro download assignments are copied once and can then be edited per language. Translate the overview page and retain the shortcode in each language. Test your complete WPML workflow on a staging site.

= What are the Pro export limits? =
ZIP packages support up to 40 local files and 100 MB. Archives are cached in a private system temporary directory outside the webroot and expire after a day without use (WordPress cron cleanup). Hosts without a private temporary directory cannot generate ZIPs. HEAD requests do not generate archives. Offloaded originals remain individually available. PDFs are text editions for German/English without embedded images. They use WordPress content filters, including shortcode rendering. Integrations can deny all plugin exports with the pcpk_export_allowed filter; check compatibility with your access-control plugin. Downloads count requests, not confirmed completed transfers. A ZIP request counts once. Direct media URLs bypass download statistics.

= What about caching? =
Clear page caches after version or license changes. Exclude admin-ajax.php and URLs containing pcpk_export from proxy/CDN caches.

= Was this plugin developed with AI assistance? =
Yes. PressChirp was developed with the help of Claude Code (Anthropic models Claude Fable 5.2 and Claude Opus 5.5). All code was reviewed and security-tested by the plugin author, who maintains it and is responsible for it.

== Changelog ==
= 1.1.7 =
* Updated plugin prefixes to match PressChirp.
* Kept the previous overview shortcode and added migration for existing plugin data.

= 1.1.6 =
* Updated the plugin display name to PressChirp Pressroom Kit.

= 1.1.5 =
* Renamed the plugin to PressChirp and updated its branding.
* Added the [presschirp] shortcode; the previous shortcode remains supported.

= 1.1.4 =
* Removed the Domain Path header, as the free version ships without translation files.

= 1.1.3 =
* Maintenance release so existing installations receive the 1.1.2 changes as an update.

= 1.1.2 =
* Translations are provided through translate.wordpress.org.
* New Wirebird menu icon.
* Upgrade links open the checkout in euros.
* Added a note on AI-assisted development to the FAQ.
* The optional credit link now points to the PressChirp product page.

= 1.1.1 =
* New PressChirp logo.

= 1.1.0 =
* Renamed to PressChirp with a unique code prefix.
* Press contacts are no longer limited.
* Admin scripts and styles are loaded with the WordPress enqueue functions.

= 1.0.2 =
* Resolved the final WordPress.org Plugin Check naming warnings.

= 1.0.1 =
* Addressed WordPress.org Plugin Check findings and completed the public readme header.

= 1.0.0 =
* First stable release with hardened exports, concurrency limits and safe Free/Pro uninstall handling.

= 0.5.2 =
* Hardened export paths, statistics and the Free contact limit.
* Added optional cleanup of plugin data on uninstall.

= 0.5.1 =
* Added a durable license-key entry point for both registered and activation-mode installations.
* Clarified the Help upgrade CTA and improved notice contrast in its header.

= 0.5.0 =
* Redesigned Help & info with Free/Pro and role comparison tables.
* Added the plugin logo, a highlighted cache tip and a compact imprint.

= 0.4.2 =
* Added release duplication, help information and clearer Pro feature labels.
* Preserve contact line breaks and improve overview switching and upgrade fallback.

= 0.4.1 =
* Press overview, contacts, statistics and overview page setup.
* Animated logo with a static alternative for reduced motion.
