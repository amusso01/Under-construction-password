=== Under Construction Password ===
Contributors: andreamusso
Tags: under construction, maintenance mode, coming soon, password protect, private site
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Under construction and maintenance mode page with a password. Visitors see your logo and a message; people with the password see the whole site.

== Description ==

Under Construction Password closes your site while you build or fix it, and lets the right people in with a password.

While maintenance mode is on, every page of the site shows a maintenance page with:

* your logo (or the site title if you haven't chosen one),
* a short message, such as "Website under construction",
* a password field.

Anyone who enters the password you set sees the whole site for 30 days on that browser. Send the password to your client, your team or anyone else who needs to look around. If you send someone a link to a page, they land on that page once they've entered the password.

The password is the only way in. Signed-in users see the maintenance page too until they enter it. The dashboard, the login page, password reset and logout always keep working, so you can't lock yourself out.

= What keeps working while maintenance mode is on =

* The dashboard (`wp-admin`) and the login page.
* The REST API for signed-in users and apps, so the block editor works. WordPress's own content routes (`/wp-json/wp/v2/…` and oEmbed) are closed to everyone else until they enter the password.
* Other plugins' REST API routes, admin-ajax, admin-post and WP-Cron, so forms and payment webhooks still work.
* `robots.txt` and the favicon.

Comments, trackbacks and pingbacks are refused from visitors who haven't entered the password, so spam bots can't post to your hidden pages.

= Search engines =

The maintenance page is sent with HTTP status 503 and a `Retry-After` header. Search engines then treat the site as temporarily down and keep it in their index. Every URL answers this way and nothing is redirected, so nothing lingers after launch.

= Features =

* Settings → Under Construction: an on/off switch, logo, message and password.
* A red "Under construction: ON" warning in the admin bar while the site is closed.
* "Preview what visitors see", available even while maintenance mode is off.
* Changing the password locks out everyone who used the old one.
* Wrong passwords are limited to 5 attempts per 15 minutes from one IP address.
* Multisite ready: activate it on one site or for the whole network. Each site has its own switch and password, and entering the password on one site doesn't open the others.
* No settings in your theme, no external requests, no tracking.

= For developers =

Development happens on GitHub: https://github.com/amusso01/Under-construction-password. Bug reports and pull requests are welcome.

Filters:

* `ucpw_bypass` (bool, default false): return true to let a request through, for example from an allowlisted IP address or for a user role. It also applies to the REST API content routes, comments, trackbacks and pingbacks.
* `ucpw_access_duration` (int seconds, default 30 days): how long a visitor keeps access.
* `ucpw_max_attempts` (int, default 5) and `ucpw_lockout_duration` (int seconds, default 15 minutes): the failed-attempt limit.
* `ucpw_client_ip` (string): the IP address used for that limit. Only `REMOTE_ADDR` is used by default. Return the real address if the site sits behind a trusted proxy.
* `ucpw_status_code` (int, default 503) and `ucpw_retry_after` (int seconds, default 3600): the maintenance page's HTTP status and Retry-After header.

Actions:

* `ucpw_holding_page_head`: fires in the `<head>` of the maintenance page. Use it to print extra styles.

Example: let administrators through without the password.

`add_filter( 'ucpw_bypass', fn() => current_user_can( 'manage_options' ) );`

== Installation ==

1. Upload the `under-construction-password` folder to `/wp-content/plugins/`, or install the plugin from the Plugins screen.
2. Activate the plugin. Maintenance mode starts switched off.
3. Go to Settings → Under Construction. Choose a logo, write a message and set a password.
4. Tick "Send visitors to the maintenance page" and save.

== Frequently Asked Questions ==

= Can I lock myself out? =

No. The dashboard and the login page are never blocked. Sign in as usual and untick "Send visitors to the maintenance page".

= Why do I see the maintenance page while signed in? =

The password is the only way past it, for everyone. Enter it once and your browser remembers it for 30 days. You stay on the page you opened, so the block editor's Preview shows your post as soon as you've entered it. To let signed-in administrators through automatically, use the `ucpw_bypass` filter shown under "For developers".

= What happens if I don't set a password? =

You can't switch maintenance mode on without one: the settings screen keeps it off and tells you why. If you empty the password field while maintenance mode is on, the current password is kept, so the site never opens by accident.

= Is my content completely hidden? =

Visitors without the password can't see your pages, posts, feeds, sitemaps or search results, and WordPress's own REST API content routes and oEmbed answer them with an error. Two things stay reachable:

* Files in your media library, for anyone who knows their exact address. The web server sends them without asking WordPress.
* Other plugins' REST API routes and AJAX actions, so their forms and webhooks keep working.

= Is the password stored securely? =

It is stored as plain text, so you can copy it from the settings screen and send it to people. It only guards an unfinished site, not anyone's account. Don't reuse a password you use anywhere else.

= Does it work with caching plugins? =

The maintenance page and every page shown to visitors who entered the password or were let through by `ucpw_bypass` are sent with no-cache headers and the `DONOTCACHEPAGE` constant. Pages cached before you switched maintenance mode on can still be served by a caching plugin or host cache, so clear your cache after switching it on or off.

= Does it work behind Cloudflare or another proxy? =

Yes, but check one thing. Wrong passwords are counted per IP address, and behind a proxy WordPress may see the proxy's address for every visitor. Five wrong passwords from anyone would then block the form for everyone for 15 minutes.

Many hosts already pass on the visitor's real address. If yours doesn't, supply it with the `ucpw_client_ip` filter, in a small plugin of your own or your theme's `functions.php`. For Cloudflare:

`add_filter( 'ucpw_client_ip', fn( $ip ) => $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $ip );`

Only do this if your server accepts traffic from Cloudflare alone. Otherwise anyone can put a false address in that header and get round the limit.

= My host shows its own error page instead of the maintenance page =

Some hosts and CDNs replace every page sent with status 503 with an error page of their own. You can send the maintenance page with status 200 instead:

`add_filter( 'ucpw_status_code', fn() => 200 );`

Only do this on a site that search engines don't list yet. The maintenance page asks not to be indexed, and without the 503 they can take that as final and drop your pages from their results.

= Does it work on multisite? =

Yes. You can activate it on single sites or for the whole network. Each site has its own settings, password and on/off switch, and maintenance mode stays off on a site until someone switches it on in that site's dashboard.

Access is per site too: a visitor who enters the password on one site can't see any other site of the network, even one that uses the same password, until they enter it there. Subdirectory, subdomain and mapped-domain sites are all supported.

== Screenshots ==

1. The maintenance page visitors see.
2. The settings screen.

== Changelog ==

= 1.0.0 =
* First release.
