=== Thunay Audit Trail Monitor ===
Contributors: thunay
Tags: audit log, activity log, security, user activity, audit trail
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 0.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Audit log plugin for WordPress. Tracks content, user, system and security events and protects the records against unauthorized access.

== Description ==

Thunay Audit Trail Monitor records *who* did *what*, to *which resource*, *when* and with *which metadata*. Every entry captures the actor, the resource, a human-readable description, the request context (IP address and user agent) and a structured metadata payload.

The plugin is self-contained: it creates its own database table, sends no data to external services and does not require an account or an API key.

= What is tracked =

* **Content** — post and page creation, updates (title, author and slug diff), status transitions (publish, draft, trash, restore), deletion, term (category/tag) changes and a curated allowlist of post meta keys.
* **Users** — creation, profile updates, deletion, login, logout, failed logins and role changes.
* **Roles** — creation, capability edits and deletion of role definitions, including the built-in and custom roles.
* **System** — plugin activation, deactivation, installation, update and removal, theme switches and WordPress core updates, plus custom post type and taxonomy registration.
* **Security** — failed login attempts, privilege changes and the origin of every event.

= Features =

* Read-only audit log screen with filters by date range, user, event type, resource type and free-text search.
* Entry detail view with a before/after diff for content and role changes.
* CSV and JSON export of the filtered results.
* Read-only REST API at `thunay-audit-trail-monitor/v1/logs`.
* Configurable retention policy (keep forever, 7, 30, 90, 180 or 365 days) enforced by a daily WP-Cron job.
* Sensitive values such as passwords, tokens and cookies are redacted before they are stored.
* Dedicated capabilities for viewing logs and managing settings, so access can be delegated without granting full administrator rights.
* Translation ready.

= Privacy =

Thunay Audit Trail Monitor does not contact any external server. Audit data stays in your own database. When the plugin is deleted through the WordPress admin, its table, options and scheduled job are removed as well.

== Installation ==

1. Install the plugin through *Plugins > Add New* or upload the ZIP file through *Plugins > Add New > Upload Plugin*.
2. Activate the plugin. The audit table and the required capabilities are created automatically.
3. Open *Thunay Audit Trail Monitor* in the admin menu to browse the log.
4. Open *Thunay Audit Trail Monitor > Settings* to choose how long entries are kept. The default is 90 days.

== Frequently Asked Questions ==

= Where are the entries stored? =

In a dedicated table named `{prefix}thunay_audit_trail_logs`, created on activation with `dbDelta()`.

= Can entries be edited or deleted from the admin? =

No. The admin screens and the REST API are read-only by design, so the audit trail cannot be tampered with from inside WordPress. A configurable retention job removes old entries automatically.

= Does the plugin slow down my site? =

Each tracked action performs a single insert into the audit table. The table is indexed for the fields used by the log screen and the REST API.

= Does it send data to any external service? =

No. The plugin makes no outbound HTTP requests and does not collect telemetry.

= How do I keep entries forever? =

Set the retention period to *Keep forever* in *Thunay Audit Trail Monitor > Settings*.

= Can I choose which post types, taxonomies or meta keys are audited? =

Yes. Use the `thunay_audit_trail_post_type`, `thunay_audit_trail_taxonomy` and `thunay_audit_trail_meta_keys` filters. By default, post meta is limited to `_thumbnail_id` and `_wp_page_template` to avoid noise.

= Who can see the log? =

Administrators receive the `view_thunay_audit_trail_logs` and `manage_thunay_audit_trail_settings` capabilities on activation. You can grant them to other roles with any capability management plugin.

== Screenshots ==

1. The audit log lists every tracked event with its date, actor, event type, resource and IP address.
2. Filter entries by user, event type, resource type, date range or free-text search.
3. Open an entry to see the before/after changes and the full metadata payload.
4. Choose how long entries are kept; the daily cleanup job enforces the retention period.

== Changelog ==

= 0.1.1 =
* Hardened input validation in admin screens and REST API.
* Added composite database indexes for faster filtered queries.
* Prevented role capabilities from being left behind on uninstall.
* Improved single plugin/theme upgrade detection.
* Reduced unnecessary queries, asset loading and autoloaded options.

= 0.1.0 =
* Initial release.

== Upgrade Notice ==

= 0.1.1 =
Security, performance and reliability fixes. Update recommended.

= 0.1.0 =
Initial release.
