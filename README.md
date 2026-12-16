# Under Construction Password

A WordPress plugin that closes your site while you build or fix it and lets the right people in with a password.

Visitors see a minimal page with your logo, a short message and a password field. Anyone who enters the password sees the whole site for 30 days on that browser, so you can send it to a client or your team.

The plugin is meant to be published in the WordPress.org plugin directory as `under-construction-password`. [`readme.txt`](readme.txt) is the directory listing.

## Features

- Settings → Under Construction: an on/off switch, logo (from the media library), message and password.
- Every URL shows the maintenance page, with HTTP 503 and `Retry-After`, so search engines treat the site as temporarily down. Nothing is redirected: after the password, visitors stay on the page they opened (block editor previews included).
- The access cookie holds an HMAC, never the password. Changing the password locks out everyone who used the old one.
- Wrong passwords are limited to 5 attempts per 15 minutes per IP address.
- Multisite ready: activate it per site or network-wide. Each site has its own settings, password and access cookie (named per site, signed for that site, host-only), so unlocking one site never opens or locks another, and sites on mapped domains work.
- The dashboard, login, admin-ajax, admin-post, WP-Cron, `robots.txt` and the favicon keep working, so you can't lock yourself out.
- The REST API keeps working for signed-in users and apps (so the block editor works) and for other plugins' routes (so webhooks work). WordPress's own content routes (`/wp-json/wp/v2/…`, oEmbed) are closed to visitors who haven't entered the password.
- Comments, trackbacks and pingbacks are refused from visitors who haven't entered the password.
- A red "Under construction: ON" item in the admin bar, and a preview of the page that works even while the plugin is off.
- No external requests, no tracking, no theme changes.

## Requirements

- WordPress 6.0 or later
- PHP 8.0 or later

## Installation

From the WordPress.org directory (once published): Plugins → Add New → search "Under Construction Password".

From this repository:

```sh
cd wp-content/plugins
git clone https://github.com/amusso01/Under-construction-password.git under-construction-password
wp plugin activate under-construction-password
```

The folder must be named `under-construction-password`: it is the plugin slug and the text domain.

## Hooks for developers

| Hook | Type | Default | Purpose |
|---|---|---|---|
| `ucpw_bypass` | filter (bool) | `false` | Return `true` to let a request through without the password, e.g. for an allowlisted IP or a role. Also applies to the REST API content routes, comments, trackbacks and pingbacks. |
| `ucpw_access_duration` | filter (int, seconds) | 30 days | How long a visitor keeps access. |
| `ucpw_max_attempts` | filter (int) | 5 | Wrong passwords allowed before the form is blocked. |
| `ucpw_lockout_duration` | filter (int, seconds) | 15 minutes | How long failed attempts are remembered. |
| `ucpw_client_ip` | filter (string) | `REMOTE_ADDR` | The IP address used for the attempt limit. Return the real address if the site sits behind a trusted proxy. |
| `ucpw_status_code` | filter (int) | 503 | HTTP status of the maintenance page. |
| `ucpw_retry_after` | filter (int, seconds) | 3600 | `Retry-After` header sent with a 503. |
| `ucpw_holding_page_head` | action | | Fires in the `<head>` of the maintenance page, e.g. to print extra styles. |

Example: let administrators through without the password.

```php
add_filter( 'ucpw_bypass', fn() => current_user_can( 'manage_options' ) );
```

## Building the release zip

Files marked `export-ignore` in [`.gitattributes`](.gitattributes) (this README and the Git files) are left out of the archive:

```sh
git archive --format=zip --prefix=under-construction-password/ -o ../under-construction-password.zip HEAD
```

Check the zip with the [Plugin Check](https://wordpress.org/plugins/plugin-check/) plugin before uploading it:

```sh
wp plugin install plugin-check --activate
wp plugin check under-construction-password
```

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
