# Thunay Audit Trail Monitor

Audit log plugin for WordPress. Tracks content, user, system and security events
and protects the records against unauthorized access.

Thunay Audit Trail Monitor records *who* did *what*, to *which resource*, *when* and with
*which metadata* — without depending on WordPress inside the domain layer.

## Requirements

- PHP 8.2+
- WordPress 6.0+
- MySQL 5.5.5+ / MariaDB 10.0+ (a dedicated table is created on activation)

## Installation

1. Copy the `thunay-audit-trail-monitor` folder into `wp-content/plugins/`, or upload the
   release ZIP through *Plugins > Add New > Upload Plugin*.
2. Activate the plugin. The audit table, the custom capabilities and the daily
   retention job are created automatically.
3. Open **Thunay Audit Trail Monitor** in the admin menu to browse the log.
4. Open **Thunay Audit Trail Monitor > Settings** to choose the retention period (default:
   90 days).

Administrators receive the `view_thunay_audit_trail_logs` and
`manage_thunay_audit_trail_settings` capabilities on activation. Grant them to other
roles with any capability management plugin.

## Features

- **Audit log screen** — paginated list with filters by date range, user, event
  type, resource type and free-text search.
- **Entry detail** — full metadata plus a before/after diff for content and role
  changes.
- **Export** — CSV or JSON export of the current filtered result.
- **REST API** — read-only endpoints under `thunay-audit-trail-monitor/v1/logs`.
- **Retention** — keep forever, 7, 30, 90, 180 or 365 days, enforced by a daily
  WP-Cron job.
- **Redaction** — passwords, tokens and cookies are masked before persistence.
- **Read-only by design** — entries cannot be edited or deleted from the admin
  UI or the REST API.

## Events

- **Content** — post/page creation, updates (title/author/slug diff), status
  transitions (publish, draft, trash, restore), deletion, term
  (category/tag) changes and a curated allowlist of post meta.
- **Users** — creation, profile updates, deletion, login, logout, failed
  logins and role changes.
- **Roles** — creation, capability edits and deletion of role definitions,
  including the built-in roles and custom roles.
- **System** — plugin activation/deactivation/install/update/removal, theme
  switches, WordPress core updates, and custom post type/taxonomy
  registration.
- **Security** — failed login attempts, privilege changes and the origin
  (context, IP, user agent) of every event.

## REST API

| Method | Route | Description |
| ------ | ----- | ----------- |
| `GET` | `/wp-json/thunay-audit-trail-monitor/v1/logs` | List entries (supports `page`, `per_page`, `date_from`, `date_to`, `actor_id`, `event_type`, `resource_type`, `resource_id`, `search`, `orderby`, `order`). |
| `GET` | `/wp-json/thunay-audit-trail-monitor/v1/logs/{id}` | Retrieve a single entry. |

Both routes require the `view_thunay_audit_trail_logs` capability.

## Hooks

| Filter | Default | Description |
| ------ | ------- | ----------- |
| `thunay_audit_trail_post_type` | `true` | Whether changes to a given post type are audited. Receives the post type name. |
| `thunay_audit_trail_taxonomy` | `true` | Whether term changes in a given taxonomy are audited. Receives the taxonomy name. |
| `thunay_audit_trail_meta_keys` | `_thumbnail_id`, `_wp_page_template` | Post meta keys that are audited. |

Example:

```php
add_filter(
	'thunay_audit_trail_meta_keys',
	static function ( array $keys ): array {
		$keys[] = '_my_custom_field';

		return $keys;
	}
);
```

## Architecture

The plugin follows Clean Architecture with four layers and PSR-4 namespaces
(`ThunayAuditTrailMonitor\`):

```
src/
├── Domain/            Entities, value objects, repository port. No WordPress.
├── Application/       Use cases, DTOs, services (sensitive data filter, clock).
├── Infrastructure/    WordPress hooks, $wpdb repository, cron, providers.
├── Presentation/      Admin UI, REST API, views.
└── Shared/            Service container.
```

The rule of dependency: `Presentation → Application → Domain ← Infrastructure`.
The Domain layer never calls WordPress functions such as `get_current_user_id()`,
`wp_insert_post()` or `$wpdb`.

## Database

A dedicated table `{prefix}thunay_audit_trail_logs` is created with `dbDelta()`:

| Column         | Type          |
| -------------- | ------------- |
| id             | BIGINT        |
| event_uuid     | CHAR(36)      |
| actor_id       | BIGINT        |
| event_type     | VARCHAR(100)  |
| resource_type  | VARCHAR(100)  |
| resource_id    | BIGINT        |
| description    | TEXT          |
| metadata       | LONGTEXT (JSON) |
| ip_address     | VARCHAR(45)   |
| user_agent     | TEXT          |
| created_at     | DATETIME      |

## Security

- Records are immutable from the admin UI (read-only).
- Access is protected by the `view_thunay_audit_trail_logs` capability; settings by
  `manage_thunay_audit_trail_settings`.
- Every input is validated and every output is escaped.
- All SQL uses `$wpdb->prepare()`; dynamic identifiers are allowlisted.
- Admin actions verify capabilities and nonces.
- Sensitive values (passwords, tokens, cookies…) are redacted before persistence.
- A retention policy removes old entries via a daily WP-Cron job (default 90 days).

## Development

```sh
composer install
composer test      # PHPUnit
composer analyse   # PHPStan
composer lint      # PHP_CodeSniffer (WordPress Coding Standards)
composer build     # Build the production ZIP in build/
```

Unit tests for the Domain and Application layers run without a WordPress
installation.

## Deploy to WordPress.org

Pushing a version tag (for example `v0.1.1`) triggers the
`.github/workflows/deploy.yml` workflow, which validates the version in the
plugin header and `readme.txt` and deploys the release to the WordPress.org
plugin SVN repository.

Before the first deployment, add these repository secrets under
*Settings > Secrets and variables > Actions*:

- `SVN_USERNAME` — your WordPress.org username.
- `SVN_PASSWORD` — your WordPress.org password or application password.

The workflow uses the `.distignore` rules to exclude development files and
uploads `.wordpress-org` as the plugin `assets` directory. To publish a new
release:

```sh
git tag v0.1.1
git push origin v0.1.1
```

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
