=== RIICT Servicedesk ===
Contributors: reteliriict
Tags: helpdesk, ticket, support, itil, change-management
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 4.2.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Service desk for WordPress: incidents, requests and changes with workflows, approvals, a service catalogue, inbound mail and reporting.

== Description ==

RIICT Servicedesk turns ordinary WordPress posts into a complete service desk.
Incidents, service requests and changes share one foundation, while their
status sets, workflows and extra fields differ. Records stay regular posts: no
custom table and no custom post type is introduced, so nothing disappears when
the plugin is deactivated.

= First steps =

1. Activate the plugin and save Settings → Permalinks once.
2. Open RIICT Servicedesk → Setup and follow the four steps. This creates one
   WordPress page per view; the plugin inserts the matching shortcode itself.
3. Give the helpdesk team one of the Servicedesk roles under Users, then open the
   generated "All records" page. Agents see every record, customers only their
   own. The German 15-minute guide in `docs/KURZANLEITUNG.de.md` explains each
   setting, and `docs/QUICKSTART-ANWENDER.de.md` is written for ordinary users.

= Three record types, one system =

* **Incident** — something is broken and needs restoring
* **Service request** — something is requested, usually from the service catalogue
* **Change** — a planned modification with risk assessment, time window and rollback plan

Optional problem management lets several incidents be collected under one known
cause, with a customer-visible workaround and a resolving change.

= Features =

* Status, priority and category as taxonomies, with per-type workflows enforced server side
* Service catalogue with freely definable form fields per entry (nine field types)
* Approvals per category or catalogue entry, with a mandatory reason on rejection, a full audit trail and a deputy rule for managers
* Change management with change kind, risk matrix, planned window, affected systems and implementation, test and rollback plans
* Change calendar with overlap detection and freeze periods
* Conversation with visible replies and internal notes
* File attachments in a protected directory, delivered only through an access check
* Inbound mail over IMAP: new records and replies straight from a dedicated mailbox
* Email notifications on creation, status change, assignment, approval and reply
* Due dates per priority with a daily digest for overdue records
* Dedicated roles (customer, agent, manager) instead of editor permissions
* Records kept out of the blog listing, feed, search, archives, REST API, sitemap and oEmbed
* Complete front-end administration, so customers never need wp-admin
* Signed guest links, honeypot and rate limiting
* REST interface for Zabbix, Checkmk and similar monitoring systems
* English source strings, translations via translate.wordpress.org

= Shortcodes =

One shortcode per page. The plugin can create all of these pages during setup and
marks them in the WordPress page list.

* `[riict_servicedesk_ticket_form type="incident"]` — submit a record
* `[riict_servicedesk_ticket_list show_filters="true"]` — record list with filters
* `[riict_servicedesk_ticket_single]` — record detail (usually not needed)
* `[riict_servicedesk_catalog]` — service catalogue
* `[riict_servicedesk_change_form]` — submit a change
* `[riict_servicedesk_change_calendar]` — change calendar
* `[riict_servicedesk_approvals]` — my approvals
* `[riict_servicedesk_admin]` — complete administration in the front end
* `[riict_servicedesk_docs]` — show a guide on a page

The full attribute reference ships as `docs/SHORTCODES.md` and is also available
inside the plugin under **RIICT Servicedesk → Documentation**.

= Front-end administration =

One page with `[riict_servicedesk_admin]` gives managers access to every setting,
taxonomy, catalogue entry, approver, freeze period, role, API key, the reporting
dashboard and a diagnostics tab. Back end and front end write the same options,
so they cannot drift apart. The page checks permissions itself and is
deliberately not added to any menu.

= Reporting =

The reporting view is a dashboard: KPI tiles with comparison to the previous
period, an incoming-versus-resolved chart, a backlog breakdown by due date,
distributions by type, status, category and priority, and a median/mean
resolution-time table. Periods are 30 days, 90 days, 12 months and all time.
A plain-language insight sits above the charts. The CSV export contains one row
per record, semicolon separated with a byte order mark for Excel.

Layouts use the full available width up to 1824px on Servicedesk pages only and
adapt to smaller screens.

= Dark mode =

All service desk views support a dark colour scheme. It follows the system
setting by default; a small toggle in the corner switches between System, Light
and Dark and remembers the choice locally. No account is required. The rest of
the site keeps the colours of its theme. Site owners can disable the feature
with the `riict_servicedesk_dark_mode` filter.

= Directory services =

The plugin does not ship its own LDAP connector. It builds on the WordPress
accounts your directory plugin creates: new accounts can receive a service desk
role automatically, and inbound mail is matched to the account with the same
email address. Alias handling is possible through a filter.

The plugin never creates WordPress accounts or logs users in. Unknown senders
become guest tickets by default and can alternatively be discarded. Account
creation and sign-on remain the job of your directory or membership plugin.

= Editor =

If the companion plugin Frontend Page Builder is active, its drag and drop
editor is used for descriptions and replies. Without it the plugin falls back
to the classic editor or a plain text area. There is no hard dependency.

= Documentation =

The plugin ships a 15-minute setup guide (`docs/KURZANLEITUNG.de.md`), a quick
start for ordinary users (`docs/QUICKSTART-ANWENDER.de.md`), a complete user
manual (`docs/BEDIENUNG.de.md`), a configuration manual with every setting, hook
and shortcode (`docs/KONFIGURATION.de.md`), an installation guide
(`docs/INSTALLATION.de.md`) and a product description with copy-ready short texts
(`docs/BESCHREIBUNG.de.md`).

= Guides on pages =

`[riict_servicedesk_docs doc="quickstart"]` renders one of those guides directly
from the Markdown file in the plugin folder. The page itself stores only the
shortcode, not a copy of the text, so updating the plugin refreshes every page
that shows a guide. Use `doc="anwender"` for the user quick start,
`doc="beschreibung"` for the product description, plus `doc="bedienung"`,
`doc="konfiguration"`, `doc="installation"`, `doc="shortcodes"`,
`doc="uebersetzung"`, `doc="wordpress"` or `doc="all"`. Short forms such as
`[riict_servicedesk_anwender]`, `[riict_servicedesk_beschreibung]` and
`[riict_servicedesk_quickstart]` work as well. The optional `access` attribute
accepts `all`, `login`, `agent` and `manage`.

== Installation ==

1. Upload the plugin and activate it.
2. Open Settings → Permalinks once and save.
3. Follow the four-step setup (scope, pages, email, checklist). It creates one
   page per view; existing pages with the right shortcode are recognised and
   left alone. The setup can be reopened at any time under RIICT Servicedesk →
   Documentation → Getting started.
4. Set the sender address under Notifications to the same address as the
   inbound mailbox, and assign approvers per category or catalogue entry.
5. For inbound mail the PHP extension `imap` is required. Use a dedicated
   mailbox and a system cron on sites with few visitors.
6. Open RIICT Servicedesk → Reporting to confirm that records are counted.

German guides ship with the plugin: `docs/KURZANLEITUNG.de.md` for a 15-minute
start and `docs/INSTALLATION.de.md` for the full setup including LDAP and cron.
The full shortcode reference is `docs/SHORTCODES.md`.

== Frequently Asked Questions ==

= Are records visible in my blog? =

No, as long as the option "hide from blog" stays on, which is the default.
Records are removed from the blog listing, feed, search, category, tag, date
and author archives, from the REST API and from the sitemap. They remain
reachable through their permalink for anyone allowed to see them.

= Who can see which record? =

Agents see everything. Everyone else sees only their own records and those
assigned to them. Access is checked both in the shortcodes and on direct
access to a record URL.

= Do agents need the editor role? =

No. The plugin ships the roles Service Desk Customer, Agent and Manager. The
meta capabilities edit_post, read_post and delete_post are mapped to the
plugin's own capabilities for records, so an agent can work on records without
access to posts, pages or the media library. Administrators and editors keep
their previous permissions.

= How do approvals work? =

Approvers are configured per category; catalogue entries may carry their own
approver, which takes precedence. The resolved approver is frozen onto the
record when it is submitted, so later reconfiguration does not move pending
approvals. Rejection requires a reason, and both decisions are recorded in the
history.

= How does inbound mail find the right record? =

Outgoing notifications carry a reference such as [#REQ-42] in the subject. A
reply lands on that record. If the reference is missing, the plugin matches
In-Reply-To and References against stored message IDs. Only then is a new
record created. Autoresponders, bounces and newsletters are skipped.

= Can the plugin be renamed? =

Yes. Under Appearance → Display name you set how the plugin is labelled in the
admin menu and on the administration pages. The filter `riict_servicedesk_brand_name` does the
same in code.

= In which languages is the plugin available? =

The interface follows the language of the site, or of the logged-in user when
they have set one of their own. English is the source language; translations are
provided through translate.wordpress.org and delivered by WordPress like any
other translation. Additional languages need no code change: copy
`languages/riict-servicedesk.pot`, translate it and place the compiled file at
`wp-content/languages/plugins/riict-servicedesk-<locale>.mo`.
`docs/UEBERSETZUNG.de.md` walks through the process. The German guides in
`docs/` are plain Markdown and are not affected by translations.

= I used the plugin's filters or actions. Do they still work? =

Yes. Every hook carries the prefix `riict_servicedesk_` from version 4.0.0 on.
The old `sd_` names keep firing through `apply_filters_deprecated()` and
`do_action_deprecated()`, so existing code goes on working and WordPress notes
the old name in the debug log. Classes, functions and constants were renamed as
well and have no such bridge — code calling those directly needs editing. The
stored data set is migrated automatically on activation; the full mapping is in
`docs/SHORTCODES.md` and in `docs/KONFIGURATION.de.md`.

= What does the reporting dashboard show? =

It answers the five questions a manager actually asks: how much came in, how
much was resolved, what is still open, where did it come from and how long did
it take. KPI tiles include a comparison with the previous period; the charts
show the trend, the backlog by due date and the distributions by type, status,
category and priority. The median is shown next to the mean because one old
record distorts the mean far more than the median. A CSV export is available.

= Where is the documentation? =

Short excerpts are in the admin under RIICT Servicedesk → Documentation. The
complete German set ships in `docs/`: `KURZANLEITUNG.de.md`,
`BEDIENUNG.de.md`, `KONFIGURATION.de.md`, `INSTALLATION.de.md`,
`SHORTCODES.md` and `UEBERSETZUNG.de.md`.

= Do the pages use the full width of my theme? =

Yes, up to 1824px on Servicedesk pages, and they adapt to smaller screens. The
theme's content area is widened only where a Servicedesk shortcode is present;
other pages are untouched. The value can be changed in CSS with
`--riict-servicedesk-layout-max`.

== Screenshots ==

1. Record list with type, status and quick actions
2. Record detail with approval block and change data
3. Service catalogue
4. Change calendar with freeze periods
5. Front end administration
6. Reporting dashboard with KPIs, trend, backlog and resolution times

== Changelog ==

= 4.2.9 =
* Fixed: role changes now also require the promote_user capability for the target account
* Fixed: attachment downloads require a valid nonce; requests without one are rejected

= 4.2.8 =
* Fixed: inbound-mail attachments now use randomized filenames so the protected directory cannot be bypassed
* Fixed: each frontend admin action checks its own capability; taxonomy values are validated before terms are deleted
* Fixed: role assignment requires the WordPress user-edit capability and accepts Servicedesk roles only
* Fixed: ticket lists exclude unpublished records and apply per-ticket access checks
* Fixed: attachment downloads also respect internal-note visibility
* Fixed: rendered ticket content is escaped at the point of output

= 4.2.7 =
* Fixed: the plugin header description is one complete sentence again
* Fixed: the early dark-mode script is now added with wp_add_inline_script() instead of printing a <script> tag on wp_head
* Fixed: public registrations can no longer be upgraded to a privileged service desk role; managers cannot assign administrator roles
* Fixed: the monitoring API may only reply to and resolve incidents, not arbitrary record types
* Fixed: nested Markdown lists in the documentation now close with the correct tag instead of causing an array-to-string warning
* Fixed: remaining Plugin Check findings for SQL placeholders, nonce annotations and readme length limits
* Fixed: removed the inbound-mail option that created WordPress accounts; unknown senders are only guest tickets or discarded
* Changed: the admin menu no longer claims a fixed position; translations are delivered via translate.wordpress.org and development scripts are no longer shipped

= 4.2.6 =
* Added: a dark mode for all service desk views, following the system setting by default with a three-state toggle (System, Light, Dark) whose choice is stored locally
* Added: the riict_servicedesk_dark_mode filter to disable the feature and an own dark stylesheet that leaves the rest of the site untouched

= 4.2.5 =
* Added: a product description with copy-ready short texts (docs/BESCHREIBUNG.de.md) and a quick start written for ordinary users (docs/QUICKSTART-ANWENDER.de.md)
* Added: both can be shown on pages with [riict_servicedesk_docs doc="beschreibung"] and [riict_servicedesk_docs doc="anwender"], or the short forms [riict_servicedesk_beschreibung] and [riict_servicedesk_anwender]

= 4.2.4 =
* Added: the guides can be shown on WordPress pages through [riict_servicedesk_docs] and short forms such as [riict_servicedesk_quickstart]; the Markdown is read from the plugin folder at every page view, so a plugin update refreshes the pages automatically
* Added: optional access restriction for guide pages (all, login, agent, manage), a wrapper class and the filter riict_servicedesk_doc_files for own documents

= 4.2.3 =
* Added: the reporting view is now a real dashboard — KPI tiles with period comparison, an intake-versus-resolution chart, a backlog breakdown by due date, distributions by type, status, category and priority, and a median/mean resolution-time table
* Added: the dashboard shows a short plain-language insight above the charts and keeps the CSV export and all previously reported figures
* Added: a complete German documentation set in docs/ — 15-minute quick start, user manual, configuration manual with all settings, hooks and shortcodes — and an expanded WordPress.org description

= 4.2.2 =
* Changed: the front-end views now use the full available content width up to 1824px and adapt to smaller screens instead of being capped at 700–1000px; the theme content area is widened only on Servicedesk pages
* Added: body class riict-servicedesk-page plus one class per shortcode, so themes and custom CSS can target Servicedesk views precisely

= 4.2.1 =
* Fixed: the title of a record appeared twice on its own page — the theme prints the post title above the content and the template printed it again. It is now printed only where nothing else prints it, which is the [riict_servicedesk_ticket_single] shortcode on a page of its own
* Changed: WordPress comments are switched off on records. They are regular posts, so the theme offered its comment form under every record; a comment there bypasses the reporter, the notifications and the split between internal notes and visible replies. The conversation belongs to the plugin's replies
* Added: filters riict_servicedesk_show_single_title and riict_servicedesk_suppress_post_comments for the rare theme that needs the opposite

= 4.2.0 =
* Added: the plugin creates its pages itself — one per view, published with the shortcode as their content; a page that already carries the right shortcode is recognised and left alone, never overwritten
* Added: those pages are marked in the WordPress page list and can be filtered there with a link of their own above the list, so they stay apart from whatever else the site runs
* Added: a setup in four steps for a new installation — scope, pages, email, and a closing checklist of what is still optional; reachable again at any time and never mandatory
* Added: the documentation in the back end is now one page with tabs — getting started, shortcodes, statuses, roles, due dates and reporting, problems, the monitoring interface and the diagnosis
* Changed: the back-end page "Shortcodes & pages" became "Documentation"; "Roles & permissions" is a tab there now instead of a menu entry of its own, and its old address keeps working
* Changed: the settings sections carry anchors, so a link can point straight at the due dates, the mailbox or the interface
* Added: filters riict_servicedesk_pages and riict_servicedesk_doc_tabs

= 4.1.0 =
* Added: REST interface for monitoring systems — Zabbix, Checkmk and the like open, append to and resolve incidents themselves, authenticated with an API key; repeated events with the same external_id append to the open record instead of creating a second one
* Added: reporting — intake, resolutions and the resulting backlog, open and overdue counts, distribution by record type, status, category and priority, median and mean time to resolution, CSV export; in the back end and as a tab in the front-end administration
* Added: due dates — a resolution target in hours per priority, applied automatically on creation and on a change of priority, overdue records marked in the list, optional daily digest per assignee
* Added: problem management — several incidents collected under one common cause with root cause, workaround and fixing change; the workaround becomes visible to reporters once the problem is a known error; one button resolves every linked record with an explanation
* Added: filters riict_servicedesk_sla_targets and riict_servicedesk_sla_due for anyone who needs business hours or a paused clock
* Fixed: settings were read and written under the old sd_ prefix while the 4.0 migration moved them to the new one — an install upgraded from 3.x fell back to defaults. Settings written under the old prefix are reclaimed automatically on update
* Fixed: a negative number in a numeric setting was turned into its positive counterpart instead of zero

= 4.0.0 =
* Changed: every identifier carries the prefix riict_servicedesk_ / riict-servicedesk- / RIICT_Servicedesk_ — classes, functions, constants, hooks, option names, meta keys, capabilities, roles, shortcodes, form fields, CSS classes, data attributes, nonces, AJAX actions, taxonomies, scheduled tasks and the admin menu slug
* Changed: the plugin folder and main file are now riict-servicedesk/riict-servicedesk.php, the text domain is riict-servicedesk
* Changed: source strings are English; German ships as a translation in languages/riict-servicedesk-de_DE.mo
* Changed: shortcodes are now [riict_servicedesk_ticket_form] and so on — pages holding the old names need editing
* Changed: CSS classes are now riict-servicedesk-* — a child theme with its own styles needs editing
* Added: includes/class-migrate.php migrates an existing 3.x install on activation — options, meta keys, comment types, the catalogue post type, taxonomies, roles, capabilities, scheduled tasks and the encrypted mailbox password
* Added: backward compatibility for all 19 filters and 10 actions under their old sd_ names, with a deprecation notice
* Added: languages/riict-servicedesk.pot as the template for further languages
* Added: bin/makepot.php, bin/po2mo.php and bin/i18n-status.php — POT generation, MO compilation and a completeness check, PHP only
* Added: docs/UEBERSETZUNG.de.md, the translation guide
* Fixed: the "this post is a ticket" checkbox in the post editor never saved, because the field name and the name read on save had drifted apart
* Fixed: the admin stylesheet and script did not load on the plugin's own admin pages — the screen names were hard-coded, but WordPress derives them from the menu title, which is renamable
* Fixed: the uninstall routine missed the display-name option
* Note: comment types (riict_sd_*) and the catalogue post type (riict_sd_catalog) keep a shorter prefix, because comment_type and post_type are varchar(20) in WordPress

= 3.3.0 =
* Fixed: missing translators comments on two strings with placeholders
* Fixed: unguarded access to a POST index when deleting an attachment
* Changed: load_plugin_textdomain() removed, WordPress loads translations by itself since 4.6
* Changed: Plugin URI header removed until a real address is available
* Changed: uninstall routine wrapped in a function so it defines no global variables
* Changed: documentation moved to docs/, readme translated to English
* Changed: tested up to WordPress 7.1
* Added: precise phpcs annotations where nonce checks and sanitising happen in a helper rather than inline

= 3.2.0 =
* Changed: admin menu renamed to RIICT Servicedesk, freely renamable under Appearance
* Changed: status, priorities and categories moved out of the Posts menu into their own section
* Changed: ticket columns and status filter in the post list are off by default
* Changed: the record data box only appears on posts that already are records
* Changed: term management now requires riict_servicedesk_manage_settings instead of manage_categories
* Added: admin page "Shortcodes & Pages" with the complete reference
* Added: the same reference in the front end administration, exportable as Markdown
* Added: change calendar and approvals as admin pages

= 3.1.2 =
* Added: actions column in the record list with open and edit
* Added: the edit link jumps straight into the expanded quick edit
* Added: clickable table rows, with links and form controls keeping their own behaviour
* Added: quick edit and change edit are recognisable controls with an arrow

= 3.1.1 =
* Fixed: the creation form could not submit because the JavaScript did not send the spam protection fields
* Fixed: the spam protection rejected forms older than 24 hours, which broke replies behind a page cache
* Fixed: quick edit validated status transitions against the incident workflow for every record type
* Fixed: service requests without a configured approver were stuck awaiting approval
* Added: record type selector in the creation form, with change fields shown inline

= 3.1.0 =
* Added: record types incident, service request and change with per-type workflows
* Added: service catalogue with freely definable form fields
* Added: approvals per category and catalogue entry
* Added: change management with risk matrix, time window and rollback plan
* Added: change calendar with overlap detection and freeze periods

= 3.0.0 =
* Added: inbound mail over IMAP
* Added: complete administration in the front end
* Added: directory service integration through automatic role assignment and email matching

= 2.2.0 =
* Fixed: records and attachments are excluded from the REST API, sitemap and oEmbed
* Added: own roles with capability mapping
* Added: signed guest access links, honeypot and rate limiting

= 2.1.0 =
* Added: file attachments in a protected directory with type and size validation

= 2.0.0 =
* Fixed: several security issues around permissions, term injection and workflow enforcement
* Added: conversation, email notifications and permission separation

== Upgrade Notice ==

= 4.2.3 =
Nothing to do. The reporting view is rebuilt as a dashboard; all figures and the CSV export are still available.

= 4.2.2 =
Nothing to do. Servicedesk pages take the full available width after the update; clear any theme or server cache if the old width remains visible.

= 4.2.1 =
Removes the duplicated record title and switches off WordPress comments on
records. Both take effect for existing records at once, with no migration.

= 4.2.0 =
Nothing to do. On a fresh installation the setup opens by itself and offers to
create the pages; an existing installation is left alone and only gains the
page markers and the new documentation tabs. The reminder about the setup can be
dismissed with one click.

= 4.1.0 =
Adds the monitoring interface, reporting, due dates and problem management, and
repairs a 4.0.0 defect that reset settings on upgrade. Old settings are reclaimed
automatically. Enable the interface and create a key under Settings before using Zabbix.

= 4.0.0 =
Back up the database first: this release renames the data set and the plugin
folder. Deactivate the old version, activate this one, then remove the old folder.
Settings migrate automatically; records stay untouched. Old shortcodes and sd-
styles need manual attention.

= 3.3.0 =
Housekeeping release for the WordPress plugin check. No changes to data or
settings. The German documentation moved to the docs folder.

= 3.2.0 =
Separates the plugin from the Posts menu. Editors lose the right to change
statuses and categories; that now belongs to the Service Desk Manager role.

= 3.1.1 =
Fixes two defects that prevented creating and replying to records. Strongly
recommended.
