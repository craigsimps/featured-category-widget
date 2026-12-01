=== Featured Category Widget ===
Contributors: craigsimps
Donate link: https://paypal.me/craigsimps
Tags: category, widget
Requires at least: 6.0
Tested up to: 7.1
Stable tag: 1.0.2
Requires PHP: 8.1
License: GPL2
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display a selected category with an optional image, description and child-category links. Retired after this final safety release.

== Description ==

Featured Category Widget displays a selected category or public custom taxonomy term in a classic widget area, with an optional linked image, description and child-term links.

I've retired Featured Category Widget and won't be adding new features. Version 1.0.2 is a final security and compatibility release for existing installations. Thank you for using it.

= Replace the widget with core blocks =

On WordPress 6.9 or later with a block theme:

1. In the Site Editor, add a Group where you want the card.
2. Add an Image, choose the category image and link it to the category archive manually.
3. Add a Terms Query block, select Categories (or an editor-visible public taxonomy), and select the term you want to feature. Enable empty terms if needed.
4. Inside its Term Template, add a linked Term Name and Term Description.
5. Add child-category links separately with a Categories List or manually selected links, then check the layout and destinations.
6. Replace and check every existing widget before deactivating this plugin.

[Terms Query documentation](https://wordpress.org/documentation/article/terms-query-block/)

Existing widgets don't migrate automatically. The image and its link are selected manually; custom taxonomies must be public and available in the editor. A descendant list for one specific category may need separate configuration. A post Query Loop lists posts, so it is not a direct replacement for Terms Query.

== Installation ==

This release is intended to make existing widgets safer while you replace them. It requires WordPress 6.0 or later and PHP 8.1 or later. The core-block replacement above requires WordPress 6.9 or later and a block theme.

Existing settings remain in the Featured Category Widget under Appearance > Widgets. Only public, visible taxonomies you have permission to assign are selectable. Missing or deleted featured terms produce no widget output.

== Screenshots ==

1. Example of plugin output using the twentyseventeen theme.
2. Example of plugin configuration, from Appearance > Widgets.

== Changelog ==

= 1.0.2 =
* Final safety release; the plugin is retired and no new features are planned.
* Protect taxonomy requests with a nonce, widget-editing permission and public taxonomy visibility checks.
* Fix the PHP 8 taxonomy chooser and safely handle invalid or deleted terms and term-link errors.
* Validate saved settings, escape output and handle unchecked checkboxes without warnings.
* Invalidate cached widgets when settings or terms change.
* Limit assets to the widgets screen and widget usage, version styles and correct translation loading.
* Document manual replacement with core blocks.

= 1.0.1 =
* Fix: Prevent jQuery setting all widget images to the last uploaded when using multiple widgets in Appearance > Widgets.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.2 =
Final security and PHP 8 compatibility release. Requires WordPress 6.0+ and PHP 8.1+. Update existing installations, then replace widgets manually using the documented core-block recipe. There is no automatic migration.
