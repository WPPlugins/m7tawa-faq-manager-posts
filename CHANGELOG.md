# Changelog

## 3.1.1

- Fixed computed RGB/RGBA color parsing for automatic dark-mode detection.
- Added immediate AymanPress dark-mode compatibility and improved FAQ link and focus contrast.
- Preserved custom colors, stored FAQ data, accordion behavior, question anchors, and structured data. No migration required.

## 3.1.0

- Fixed direct FAQ question links so the targeted answer opens reliably on page load, browser history navigation, and hash changes.
- Refreshed the front-end script cache version so visitors receive the deep-link behavior fix without changing the plugin version.

- Added stable direct anchors and copy links for individual FAQ questions.
- Added automatic opening and optional highlighting of questions reached through their anchors.
- Added SEO & Anchors settings.
- Added per-question visibility controls; hidden items remain stored and editable but are excluded from the front end and FAQPage schema.
- Added per-item AI answer improvement and Q&A regeneration actions using the configured WordPress AI Client.
- Preserved compatibility with existing FAQ records, settings, shortcode, block, and bulk AI workflows.
- Updated the REST-exposed FAQ meta schema for the optional per-question visibility property while preserving existing FAQ records.

## 3.0.0

- Added optional FAQ suggestion generation through the built-in WordPress AI Client and site-configured Connectors.
- Made the AI generator visible from the FAQ editor regardless of whether Manual Entry or Bulk Entry is currently selected; successful generations open Bulk Entry for review.
- Added explicit Add to existing FAQs and Replace existing FAQs workflows. Add remains the default; Replace requires confirmation and never removes current items during generation.
- Added full older-post support: Add mode uses current FAQs to avoid repeated questions, while Replace mode can request a complete replacement FAQ set up to the existing 10-item limit.
- Added requested-versus-generated count reporting when a provider returns fewer usable FAQ pairs than requested.
- Added a temporary editor-only “AI generated” badge/highlight for newly created AI-assisted items without changing saved FAQ data or post meta.
- Added a manual AI setup test and WordPress Connectors status area without storing provider credentials.
- Added text-generation capability checks, lightweight model preferences, bounded input/output sizes, a scoped 90-second AI request timeout, one controlled retry for temporary 429/502/503/504 failures, and clean provider-error messages.
- Rebuilt the settings screen as a responsive tabbed card dashboard while preserving all existing option keys and stored values.
- Preserved post meta keys, front-end HTML, shortcode `[m7tawa_faq]`, Gutenberg block identity, FAQPage JSON-LD, import/export/reset behavior, and legacy migration logic.
- Added clean links for Documentation, Support Forum, More from M7tawa, and Rate this plugin.
- Preserved the developer name, website, and version in the settings footer.
- No custom database tables, cron jobs, tracking, background polling, or automatic AI requests were added.

## 2.0.6

- Improved dark-mode theme compatibility by recognizing additional common dark-mode classes and data attributes on the document root/body.
- Kept the existing dark FAQ palette while allowing user-defined custom colors to retain priority.
- No changes to stored data, settings keys, shortcode, block name, FAQPage JSON-LD, or database structure.
- Improved dark-mode detection using the actual surrounding page background while preserving user-defined custom colors.

## 2.0.5

- Updated the Gutenberg block registration to Block API v3 in both JavaScript and PHP for WordPress 7.1 iframe-editor compatibility.
- Added an editor-only placeholder stylesheet through the block `editor_style` handle for iframe compatibility.
- Clarified FAQPage structured data messaging after Google's retirement of FAQ rich results.
- Kept optional Schema.org FAQPage JSON-LD, the `[m7tawa_faq]` shortcode, the existing block name, and all stored 2.0.4 data unchanged.
- Verified compatibility with WordPress 7.1.
- No database migration, tracking, external service, donation link, sponsor link, or unrelated feature was added.

## 2.0.4

- Unified plugin-created identifiers under the distinctive M7tawa FAQ prefix system.
- Migrated active settings and post meta to uniquely prefixed keys while retaining legacy data for rollback compatibility.
- Added non-destructive lazy migration for existing FAQ questions and post-level options.
- Renamed internal class files, script/style handles, admin actions, nonces, filters, DOM selectors, and JavaScript globals consistently.
- Kept the approved slug and `[m7tawa_faq]` shortcode unchanged.
- Removed the duplicate Plugin URI header.


## 2.0.3
- Renamed the plugin to **M7tawa FAQ Manager for Posts** and prepared the distinctive WordPress.org slug `m7tawa-faq-manager-posts`.
- Updated plugin/readme identity, Text Domain, settings page slug, Gutenberg block namespace, and related references.
- Introduced the uniquely prefixed `[m7tawa_faq]` shortcode for manual output.
- Removed bundled `.po` and `.mo` files in favor of WordPress.org translations.
- Corrected the contributor username to `aymanabdullahdev`.
- Preserved legacy settings and post-meta keys to keep saved FAQ data compatible during the rename.
- No change to FAQ HTML, FAQPage schema, bulk/manual entry, or front-end behavior.

## 2.0.2
- Repository compliance maintenance based on Plugin Check results.
- Added translator comments for all placeholder translations.
- Kept nonce protection on all state-changing admin actions and documented read-only notice query handling.
- Clarified sanitization of nested FAQ/post-option input after nonce and capability verification.
- Removed the manual `load_plugin_textdomain()` call in favor of WordPress just-in-time translation loading.
- Prefixed local variables in the front-end template and uninstall routine.
- Updated `Tested up to` to WordPress 7.0 after successful testing on WordPress 7.0.4.
- No changes to stored FAQ data, front-end HTML structure, accordion behavior, or FAQPage schema.

## 2.0.1
- Prepared the existing stable feature set for WordPress.org repository submission without changing saved FAQ data or front-end markup.
- Moved bundled translation loading to `init` for current WordPress internationalization behavior.
- Kept English as the source language and Arabic as the bundled translation, following the active admin/user locale.
- Removed the extra custom settings-saved notice so WordPress displays a single standard success notice.
- Reworked the admin footer attribution to use normal translatable strings.
- No database migrations, new tables, AJAX polling, external requests, or site-wide scans.

# M7tawa FAQ Manager for Posts Changelog

## 2.0.0
- Added a new Bulk Entry mode alongside the existing Manual Entry workflow.
- Bulk Entry accepts alternating question and answer lines, ignores blank lines, validates incomplete pairs, and converts valid pairs into the existing FAQ item model.
- Bulk-created questions use the same saved post meta, editor controls, server-rendered HTML, accordion output, and FAQPage schema as manually created questions.
- Existing questions are preserved; bulk-created questions are appended up to the existing 10-question limit.
- Bulk parsing runs in the browser and does not add database tables, AJAX requests, or site-wide scans.
- Fixed repeated settings-saved notices so only one success message appears after saving.
- Preserved all v1.3.0 settings, display styles, accessibility behavior, SEO/AEO output, and compatibility.

## 1.3.0
- Removed the confusing “Add question at top” button while retaining clear per-question up/down controls.
- Added lightweight opening animation choices with reduced-motion support.
- Added optional automatic question numbering.
- Added selectable H2, H3, or div section-title tags.
- Added Cards, Borders only, Simple, Compact, and current display presets.
- Added safe typography, spacing, and border-width controls with live preview.
- Preserved server-rendered FAQ HTML and matching FAQPage schema for search and answer engines.
- Preserved all v1.2.0 data and defaults.

## 1.2.0
- Added a live FAQ style preview on the settings page.
- Added optional custom colors while keeping theme colors as the default.
- Added an unsaved-changes notice and a warning before leaving the editor.
- Improved mobile reordering with accessible move up/down controls.
- Added an "Add question at top" button.
- Added duplicate-question detection inside the current post.
- Improved question copying by focusing and selecting the new copy immediately.
- Added a direct post preview button in the FAQ meta box.
- Organized settings into lightweight collapsible sections.
- Added a clearer settings-saved confirmation and visible plugin version.
- Kept all new features browser-side where possible, with no new database tables or site-wide scans.

## 1.1.1
- Added a direct Settings link on the Plugins screen.
- Added localized plugin description on Arabic dashboards.
- Added a live question counter, incomplete-field warning, delete confirmation, and shortcode copy button.

## 1.1.0
- Added per-post display and schema controls.
- Added accordion behavior options, copy question, accessibility improvements, and duplicate output prevention.

## 1.0.3
- Added security hardening for REST permissions, shortcodes, JSON imports, schema output, and uninstall cleanup.

## 1.0.2
- Fixed mobile accordion interaction, colors, and section title display.

## 1.0.1
- Added Arabic localization, plugin enable switch, tools help, and a ten-question limit.

## 1.0.0
- Initial release.
