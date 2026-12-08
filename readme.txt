=== Password Protection for Maintenance ===
Contributors: andreamusso
Tags: maintenance mode, under construction, coming soon, password protect, maintenance
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show visitors a simple maintenance page with your logo and a message. Anyone with the password you set sees the whole site.

== Description ==

Password Protection for Maintenance closes your site while you build or fix it, and lets the right people in with a password.

While maintenance mode is on, every page of the site redirects to the home page, which shows:

* your logo (or the site title if you haven't chosen one),
* a short message, such as "Website under construction",
* a password field.

Anyone who enters the password you set sees the whole site for 30 days on that browser. Send the password to your client, your team or anyone else who needs to look around.

The password is the only way in. Signed-in users see the maintenance page too until they enter it. The dashboard, the login page, password reset and logout always keep working, so you can't lock yourself out.

= What keeps working while maintenance mode is on =

* The dashboard (`wp-admin`) and the login page.
* The REST API, admin-ajax, admin-post and WP-Cron, so the block editor, forms and payment webhooks still work.
* `robots.txt` and the favicon.

= Search engines =

The maintenance page is sent with HTTP status 503 and a `Retry-After` header. Search engines then treat the site as temporarily down and keep it in their index. Other URLs redirect to the home page with a temporary (302) redirect, never a permanent one, so nothing lingers after launch.

= Features =

* Settings → Maintenance Password: an on/off switch, logo, message and password.
* A red "Maintenance mode: ON" warning in the admin bar while the site is closed.
* "Preview what visitors see", available even while maintenance mode is off.
* Changing the password locks out everyone who used the old one.
* Wrong passwords are limited to 5 attempts per 15 minutes from one IP address.
* No settings in your theme, no external requests, no tracking.

= For developers =

Filters:

* `ppfm_bypass` (bool, default false): return true to let a request through, for example from an allowlisted IP address or for a user role.
* `ppfm_access_duration` (int seconds, default 30 days): how long a visitor keeps access.
* `ppfm_max_attempts` (int, default 5) and `ppfm_lockout_duration` (int seconds, default 15 minutes): the failed-attempt limit.
* `ppfm_client_ip` (string): the IP address used for that limit. Only `REMOTE_ADDR` is used by default. Return the real address if the site sits behind a trusted proxy.
* `ppfm_status_code` (int, default 503) and `ppfm_retry_after` (int seconds, default 3600): the maintenance page's HTTP status and Retry-After header.

Actions:

* `ppfm_holding_page_head`: fires in the `<head>` of the maintenance page. Use it to print extra styles.

Example: let administrators through without the password.

`add_filter( 'ppfm_bypass', fn() => current_user_can( 'manage_options' ) );`

== Installation ==

1. Upload the `password-protection-for-maintenance` folder to `/wp-content/plugins/`, or install the plugin from the Plugins screen.
2. Activate the plugin. Maintenance mode starts switched off.
3. Go to Settings → Maintenance Password. Choose a logo, write a message and set a password.
4. Tick "Send visitors to the maintenance page" and save.

== Frequently Asked Questions ==

= Can I lock myself out? =

No. The dashboard and the login page are never blocked. Sign in as usual and untick "Send visitors to the maintenance page".

= Why do I see the maintenance page while signed in? =

The password is the only way past it, for everyone. Enter it once and your browser remembers it for 30 days. To let signed-in administrators through automatically, use the `ppfm_bypass` filter shown under "For developers".

= What happens if I don't set a password? =

Nobody can get past the maintenance page while it is on. The settings screen warns you about this.

= Is the password stored securely? =

It is stored as plain text, so you can copy it from the settings screen and send it to people. It only guards an unfinished site, not anyone's account. Don't reuse a password you use anywhere else.

= Does it work with caching plugins? =

The maintenance page, the redirects and every page shown to visitors who entered the password are sent with no-cache headers and the `DONOTCACHEPAGE` constant. Pages cached before you switched maintenance mode on can still be served by a caching plugin or host cache, so clear your cache after switching it on or off.

= Does it work on multisite? =

Yes. Each site has its own settings.

== Screenshots ==

1. The maintenance page visitors see.
2. The settings screen.

== Changelog ==

= 1.0.0 =
* First release.
