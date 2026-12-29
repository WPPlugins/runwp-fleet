=== RunWP Fleet ===
Contributors: TigrouMeow
Tags: management, multiple sites, monitoring, security, ai
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

All your WordPress sites in one place: health, versions and known vulnerabilities, read only, with your AI assistants looking through it.

== Description ==

RunWP Fleet connects this site to your Run WP fleet on [runwp.ai](https://runwp.ai), where you see all your WordPress sites at once:

* **Health**, checked from outside every five minutes, and a screenshot of the page you choose.
* **Versions** of WordPress, PHP, the theme and every plugin.
* **Known vulnerabilities**, matched against the installed versions every day.
* **Your AI assistants** (Claude, ChatGPT, Claude Code, Codex) can look at your fleet through Run WP, once you approve them, with only the sites you choose.

The plugin is small and careful:

* It only reads: it never updates, installs or changes anything on the site.
* It never runs code sent from outside.
* It only answers while the administrator who connected the site still is one, checked on every call.
* Leaving the fleet stops Run WP's access at once.

== Installation ==

1. Install and activate RunWP Fleet.
2. Go to Settings → Run WP and click "Connect to Run WP".
3. Sign in on runwp.ai and confirm. You are back on your site, connected.

== Frequently Asked Questions ==

= Do I need an account? =

Yes, on runwp.ai. You sign in with a code sent to your email, no password.

= Can Run WP change my site? =

Not through this plugin: it only reads versions and health. It can't update, install, edit content, settings or files.

== Screenshots ==

1. Your fleet on runwp.ai: what needs you, health, versions and known vulnerabilities for every site.
2. Settings → Run WP: connect the site in one click.
3. Connected: read only, and you can leave the fleet at any time.

== External services ==

This plugin connects your site to Run WP (runwp.ai), a service made by Meow Apps, so you can manage it with your other sites.

* **When you click "Connect to Run WP"**, your browser goes to runwp.ai with your site's address, name and REST API address. Your site then sends runwp.ai a one-time code and a random key that lets Run WP call this site.
* **While the site is connected**, runwp.ai calls this site's REST API (/wp-json/runwp/v1/mcp) to read the versions of WordPress, PHP and the database, the names and versions of your theme and plugins (active or not) with the updates waiting, the memory limit, and whether debug mode, HTTPS and search engines are on. It also loads your public pages from outside to check that the site answers and to take a screenshot.
* **runwp.ai never receives** your posts, pages, users or passwords through this plugin.

Run WP's terms: https://runwp.ai/terms
Run WP's privacy policy: https://runwp.ai/privacy

== Changelog ==

= 0.1.0 =
* First version: connect to Run WP, health, versions and known vulnerabilities, read only.
