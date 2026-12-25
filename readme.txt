=== M7tawa FAQ Manager for Posts ===
Contributors: aymanabdullahdev
Tags: faq, schema, faqpage, accordion, accessibility
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 3.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create accessible FAQ accordions with direct question links, manual and bulk entry, optional WordPress AI assistance, and FAQPage structured data.

== Description ==

M7tawa FAQ Manager for Posts lets you create and display accessible FAQ accordions on WordPress content, with optional Schema.org FAQPage structured data. Google no longer displays FAQ rich results, but the visible FAQ content remains useful to readers.

Version 3.0.0 adds optional AI-assisted FAQ drafting through the built-in WordPress AI Client and site-configured Connectors. AI suggestions can be generated from new or existing posts, reviewed in Bulk Entry, then added to the current FAQ list or used to replace it only after explicit user confirmation. The update also introduces a redesigned tabbed settings screen while preserving existing FAQ data, option keys, shortcode, block identity, front-end HTML, and FAQPage structured data behavior.

Version 3.1.0 adds direct links to individual FAQ questions, one-click question-link copying, automatic opening and highlighting of linked questions, optional per-question visibility controls, and per-item AI tools to improve an answer or regenerate a question-and-answer pair. Existing FAQ records remain readable; items without the new visibility flag continue to display normally.

Features:

* Up to 10 questions and answers per post.
* Direct, stable question anchors with copy-link controls and automatic opening of linked FAQ items.
* Optional per-question visibility control; hidden items remain saved in the editor and are excluded from front-end output and FAQPage schema.
* Per-item WordPress AI actions to improve an answer or regenerate a question-and-answer pair; results remain drafts until the post is updated.
* Manual entry plus fast bulk entry using alternating question/answer lines.
* Optional AI-assisted FAQ suggestions through the built-in WordPress AI Client and configured Connectors.
* Drag-and-drop ordering without jQuery.
* Classic Editor meta box.
* Dynamic Gutenberg block using the same saved FAQ data.
* Automatic display before or after content.
* Manual display using the block or `[m7tawa_faq]` shortcode.
* Responsive, accessible accordion.
* RTL and LTR support.
* Light and dark color-scheme support.
* Optional Schema.org FAQPage JSON-LD.
* Import, export, and reset settings.
* No Bootstrap, jQuery, or external libraries.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install the ZIP from Plugins > Add New.
2. Activate “M7tawa FAQ Manager for Posts”.
3. Open Settings > M7tawa FAQ to choose the display position, style, schema option, and content types.
4. Edit a post and add questions manually or use Bulk Entry in the “Frequently Asked Questions” meta box.
5. Optional: enable AI FAQ Generation under Settings > M7tawa FAQ > AI FAQ after configuring an AI provider under Settings > Connectors.

== Frequently Asked Questions ==

= Does the plugin output schema when there are no FAQs? =

No. FAQPage JSON-LD is generated only when the current item has at least one complete question and answer.

= Can I place the FAQ manually? =

Yes. Select “Manual only” in settings, then use the Gutenberg block or `[m7tawa_faq]` shortcode.

= Does it require jQuery? =

No. All interactions use lightweight vanilla JavaScript.

== Privacy ==

M7tawa FAQ Manager for Posts does not set tracking cookies and does not create custom database tables. FAQ content and plugin settings stay in the WordPress site database.

When optional AI features are enabled and an authorized user explicitly clicks Generate with AI, Improve answer with AI, Regenerate Q&A, or Test AI Setup, relevant article content and the selected FAQ text may be sent through the built-in WordPress AI Client to the AI provider configured by the site administrator under Settings > Connectors. The plugin does not store provider API keys and does not keep a separate AI request or response history.

== External services ==

The optional AI FAQ Generation feature uses the WordPress AI Client and WordPress Connectors infrastructure. WordPress routes the request to an AI provider selected and configured by the site administrator. The plugin does not connect to a hard-coded AI provider of its own. Data is sent only when an authorized user explicitly requests AI generation, an individual FAQ improvement or regeneration, or a connection test. The configured provider's own terms and privacy policy apply to those requests.

== Translations ==

The plugin uses standard WordPress internationalization functions. English is the source language. Translations are handled through the standard WordPress.org translation system at translate.wordpress.org.

== Upgrade Notice ==

= 3.1.1 =
Fixes automatic dark-mode detection and improves FAQ text, card and link contrast in AymanPress and other dark themes. Existing FAQ data and custom colors are preserved.

= 3.1.0 =
Adds direct links to FAQ questions, automatic answer opening, question highlighting, per-question visibility, and AI tools to improve answers or regenerate Q&A. Existing FAQs remain visible; no migration is required.
= 3.0.0 =
Adds optional WordPress AI-assisted FAQ drafting, support for existing posts, Add/Replace review workflows, and a redesigned settings interface while preserving existing FAQ data and front-end behavior.

== Changelog ==

= 3.1.1 =
* Fixed parsing of computed RGB/RGBA background colors so automatic dark-mode detection works reliably.
* Added explicit compatibility with the AymanPress dark-mode class, including immediate color changes during theme switching.
* Improved contrast of FAQ links, icons, and keyboard focus indicators in automatic dark mode.
* Preserved custom colors, FAQ data, accordions, direct question links, and structured data; no migration required.

= 3.1.0 =
* Added stable, per-question anchor IDs that remain unchanged when answers are edited or FAQ items are reordered.
* Added direct-link and copy-link controls for FAQ questions, plus automatic accordion opening and optional visual highlighting when a question anchor is opened.
* Added an SEO & Anchors settings tab with independent controls for question anchors, visible link controls, and target highlighting.
* Added an optional per-question visibility toggle. Hidden items remain in the editor and stored data but are excluded from front-end FAQ output and FAQPage JSON-LD. Existing items without a visibility flag remain visible.
* Added per-item AI actions to improve an answer or regenerate a question-and-answer pair through the configured WordPress AI Client. Results are applied to the editor only after a successful response and are not saved automatically.
* Kept the existing bulk generation, Add/Replace workflows, shortcode, block name, global settings keys, and existing FAQ data format backward-compatible.
* Updated the REST-exposed FAQ meta schema for the optional per-question visibility property without requiring a migration of existing FAQ items.
* Updated the REST-exposed FAQ meta schema to support the optional per-question visibility property while keeping existing FAQ records backward-compatible.

= 3.0.0 =
* Added optional AI-assisted FAQ generation using the built-in WordPress AI Client and site-configured Connectors.
* AI generation is available directly from the FAQ editor in both Manual Entry and Bulk Entry workflows; generated text is always sent to Bulk Entry for review before creating FAQ items.
* Added two explicit creation modes: Add to existing FAQs (default) and Replace existing FAQs. Replacement requires user confirmation and does not occur during AI generation.
* Older posts with existing FAQs are supported. Add mode uses current FAQ items as context to avoid repeated questions, while Replace mode can generate a complete replacement set.
* Added requested-versus-generated question counts so partial AI results are clearly reported instead of being presented as a complete result.
* Newly created AI-assisted items receive a temporary editor-only badge/highlight so users can identify what was just added; no extra post meta is stored for this marker.
* Added an on-demand AI connection test and direct access to WordPress Connectors without storing API keys in the plugin.
* Added text-generation capability checks, lightweight model preferences, bounded prompts/output tokens, a scoped 90-second AI request timeout, one controlled retry for temporary 429/502/503/504 provider failures, and clean provider-error messages.
* Rebuilt the settings screen with a modern card-and-tab interface while preserving existing settings keys, post meta, shortcode, block name, front-end FAQ HTML, and FAQPage JSON-LD behavior.
* Added direct Documentation, Support Forum, More from M7tawa, and Rate this plugin links using clean URLs without tracking parameters.
* Preserved the developer credit, website, and current version in the settings footer.
* No custom database tables, cron jobs, automatic AI requests, tracking, or background polling were added.

= 2.0.6 =
* Improved compatibility with dark-mode themes that use common HTML/body dark-mode classes or data attributes.
* FAQ cards, questions, answers, borders, icons, and section titles now switch to the existing dark palette in more theme implementations.
* User-defined custom colors continue to take priority over automatic theme color handling.
* No changes to stored FAQ data, settings keys, shortcode, block name, FAQPage structured data, or database structure.

= 2.0.5 =
* Updated the Gutenberg block to Block API v3 for WordPress 7.1 iframe-editor compatibility.
* Added a lightweight block editor stylesheet registered through the block editor style handle so the placeholder is styled inside the editor iframe.
* Clarified FAQPage structured data documentation following Google's retirement of FAQ rich results.
* Preserved the existing FAQPage JSON-LD option, shortcode, block name, stored FAQ data, and plugin settings.
* Verified compatibility with WordPress 7.1.
* No new database tables, migrations, tracking, external services, or unrelated features were added.

= 2.0.4 =
* Unified plugin-created PHP identifiers, hooks, handles, nonces, admin actions, DOM identifiers, and stored data under the distinctive M7tawa FAQ naming system.
* Migrated global settings to `m7tawafaq_settings` while retaining the legacy option for safe rollback.
* Added lazy, non-destructive migration of legacy FAQ post meta into the new `_m7tawafaq_` keys; legacy post meta is not deleted during migration.
* Kept the public shortcode as `[m7tawa_faq]` and the approved slug `m7tawa-faq-manager-posts`.
* Renamed internal class files and front-end/admin selectors for consistent project identity.
* Removed the duplicate Plugin URI header and retained `Author URI: https://m7tawa.com`.
* No custom database tables or background site-wide migration scans were added.

= 2.0.3 =
* Renamed the plugin to M7tawa FAQ Manager for Posts and prepared the distinctive slug `m7tawa-faq-manager-posts` for WordPress.org review.
* Updated the plugin header, readme, Text Domain, settings page slug, Gutenberg block namespace, and all related references to the new identity.
* Introduced the uniquely prefixed `[m7tawa_faq]` shortcode for manual output.
* Removed bundled `.po` and `.mo` translation files so translations can be managed through translate.wordpress.org.
* Corrected the WordPress.org contributor username to `aymanabdullahdev`.
* Preserved legacy settings and post meta for backward compatibility during the identity transition.
* No changes to front-end FAQ HTML, FAQPage schema structure, manual/bulk entry logic, styles, or stored FAQ content.

= 2.0.2 =
* Repository compliance maintenance based on Plugin Check results; no changes to saved FAQ data or front-end FAQ structure.
* Added translator comments for placeholder strings used by PHP and JavaScript.
* Documented and suppressed read-only nonce false positives in admin notices while keeping state-changing actions nonce protected.
* Clarified recursive sanitization of nested FAQ and per-post option input after nonce and capability checks.
* Removed the no-longer-needed manual load_plugin_textdomain() call and rely on WordPress just-in-time translation loading.
* Prefixed template and uninstall local variables to follow WordPress naming conventions.
* Updated Tested up to to WordPress 7.0 after successful testing on WordPress 7.0.4.

= 2.0.1 =
* Repository-readiness maintenance release with no changes to saved FAQ data or front-end FAQ structure.
* Improved WordPress internationalization flow for English and Arabic administration screens.
* Removed the duplicate custom settings-saved notice and rely on the standard WordPress settings notice.
* Kept all FAQ HTML, accordion behavior, bulk/manual entry, styling options, and FAQPage schema behavior compatible with 2.0.0.

= 2.0.0 =
* Added Bulk Entry while keeping the complete Manual Entry workflow.
* Paste alternating question and answer lines and convert them into normal FAQ items in one click.
* Blank lines are ignored, incomplete pairs are rejected, and the existing 10-question limit is respected.
* Bulk-created items use the exact same stored data, server-rendered HTML, accordion, and FAQPage schema as manual items.
* Fixed repeated settings-saved messages.
* No new database tables, AJAX requests, or site-wide scans.

= 1.3.0 =
* New lightweight style presets, typography and spacing controls.
* Optional numbering, title tag selection, and animation controls.
* Simpler editor controls with up/down arrows and no add-at-top button.
* FAQ text remains server-rendered HTML in the article with matching FAQPage schema.

= 1.2.0 =
* Live settings preview and optional custom colors.
* Unsaved-change warnings and duplicate-question detection.
* Better mobile reordering and add-at-top controls.
* Direct post preview and improved copy workflow.
* Collapsible settings sections and clearer saved-state feedback.
* No new database tables or site-wide scans.

= 1.1.1 =
* Added a Settings link, Arabic plugin description, question counter, validation warnings, delete confirmation, and shortcode copy button.

= 1.1.0 =
* Added per-post controls, accordion options, copy question, accessibility improvements, and duplicate output protection.
