=== DeployWatchers ===
Contributors: deploywatchers
Tags: monitoring, uptime, ssl, updates, deployment
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Checks SSL, DNS, redirects, security headers, robots.txt, sitemap and noindex from outside your server after plugin, theme and core updates.

== Description ==

An update can leave every page looking fine and still break something around it: a security header disappears, a redirect changes, robots.txt starts blocking search engines, the sitemap returns an error, or a page is suddenly marked noindex. You do not see that by opening the site after an update.

This plugin tells [DeployWatchers](https://deploywatchers.com/?utm_source=wordpress&utm_medium=referral&utm_campaign=wp_plugin_2026_12&utm_content=readme) when plugins, themes or WordPress core are updated, including automatic updates. DeployWatchers then checks the site from its own servers, the way visitors and search engines reach it, and compares the result with the previous check.

**What is checked after an update**

* Uptime and SSL certificate
* DNS records, including the DMARC record
* Redirects
* Security headers and security.txt
* robots.txt and sitemap
* SEO tags of the monitored page: noindex, canonical, title and Open Graph

If something changed for the worse, you get an alert that also names the last reported update, for example `akismet 5.3.1 (production), 6 minutes before detection`.

**When another plugin fits better**

The plugin does not roll back updates, and the free plan does not compare screenshots or look for JavaScript errors (paid DeployWatchers plans do). If you want checks of page layout or content that run entirely on your own server, choose a plugin made for that. The two approaches work well together.

**What the plugin does**

* Reports plugin, theme and core updates (manual, bulk and automatic).
* Optionally reports plugin activation, deactivation and theme switches.
* Groups changes made within 30 seconds into one deployment, so a bulk update is one report.
* Describes the change, for example `akismet 5.3.1 + theme twentytwentyfive 1.2`.
* Shows the last 10 reports and their results on the settings page.
* Has a "Send a test deployment" button to check the setup.

**What you need**

A DeployWatchers account with your site added. The free plan covers one website. [Create a free account](https://deploywatchers.com/register?utm_source=wordpress&utm_medium=referral&utm_campaign=wp_plugin_2026_12&utm_content=readme_signup).

== External services ==

This plugin connects to the DeployWatchers API (https://deploywatchers.com) to report that your site was updated. Nothing is sent until you enter a deploy token and website ID.

When an enabled update happens, or when you click "Send a test deployment", the plugin sends a POST request to `https://deploywatchers.com/api/v1/websites/{website ID}/deployments` with:

* your deploy token (in the Authorization header),
* a short description of the change: plugin or theme slugs and their versions, or the WordPress version,
* the environment label from the settings (default "production").

No personal data, user accounts, content or visitor data is sent.

DeployWatchers is operated by DeployWatchers S.R.L. [Terms of Service](https://deploywatchers.com/terms), [Privacy Policy](https://deploywatchers.com/privacy).

== Installation ==

1. Install and activate the plugin.
2. In DeployWatchers, open your website's page, find **Deploy hook** and click **Create deploy token**. The token can only report deployments for that one website.
3. In WordPress, go to **Settings > DeployWatchers**, paste the token and enter the website ID (the number in the deploy hook URL `/api/v1/websites/<ID>/deployments`).
4. Click **Send a test deployment**. You should see "Deployment recorded" and the deployment in DeployWatchers.

To keep the token out of the database, define it in `wp-config.php` instead:

`define( 'DEPLOYWATCHERS_TOKEN', 'your-deploy-token' );`

== Frequently Asked Questions ==

= Does it slow down updates? =

No. The report is sent from WP-Cron about 30 seconds after the update, not during it.

= My site has little traffic. Will reports be late? =

WP-Cron runs on page visits. If the site gets few visits, run WP-Cron from a real system cron job so reports go out on time.

= Which checks run after an update? =

Every check enabled for the website in DeployWatchers. The checks and alert channels are configured in DeployWatchers, not in this plugin.

= Can I use it on a staging site? =

Yes. Add the staging site as its own website in DeployWatchers, use its deploy token and set the environment to "staging".

= What happens if DeployWatchers is unreachable? =

The update itself is never affected. The failure is shown in the Recent reports list on the settings page.

== Screenshots ==

1. Settings page with the deploy token, website ID and which changes to report.
2. Recent reports after a plugin update.

== Changelog ==

= 1.0.1 =
* The WordPress version is now read when the report is sent, without loading core files.
* Clearer description of what is checked.

= 1.0.0 =
* First release.
