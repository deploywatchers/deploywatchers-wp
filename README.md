# DeployWatchers for WordPress

WordPress plugin that tells [DeployWatchers](https://deploywatchers.com/?utm_source=github&utm_medium=referral&utm_campaign=wp_plugin_2026_12&utm_content=github_readme) when plugins, themes or WordPress core are updated, so your site is checked right away: uptime, SSL, redirects, security headers, robots.txt, sitemap, DNS and more. If an update broke something, you get an alert and see which update it followed.

- Reports plugin, theme and core updates, including automatic updates.
- Optionally reports plugin activation, deactivation and theme switches.
- Groups changes made within 30 seconds into one deployment.
- Sends from WP-Cron, so updates are never slowed down or blocked.
- Settings page with a test button and the last 10 reports.

## Install

1. Download `deploywatchers` from this repository (or the release zip) and upload it to `wp-content/plugins/`, then activate it.
2. In DeployWatchers, open your website's page, find **Deploy hook** and click **Create deploy token**.
3. In WordPress, go to **Settings > DeployWatchers**, paste the token and enter the website ID from the deploy hook URL (`/api/v1/websites/<ID>/deployments`).
4. Click **Send a test deployment**.

No account yet? [Sign up for free](https://deploywatchers.com/register?utm_source=github&utm_medium=referral&utm_campaign=wp_plugin_2026_12&utm_content=github_readme_signup), the free plan covers one website.

To keep the token out of the database, put it in `wp-config.php`:

```php
define( 'DEPLOYWATCHERS_TOKEN', 'your-deploy-token' );
```

## What is sent

`POST https://deploywatchers.com/api/v1/websites/{id}/deployments` with the deploy token, a short description of the change (plugin or theme slugs and versions, or the WordPress version) and the environment label. Nothing else: no content, users or visitor data. Nothing is sent until a token and website ID are set.

For a self-hosted or test instance, override the API base URL with the `DEPLOYWATCHERS_API_URL` constant or the `deploywatchers_api_url` filter. It must use https (plain http is allowed only when `WP_ENVIRONMENT_TYPE` is `local` or `development`).

## Requirements

WordPress 6.0+, PHP 7.4+.

## Related

- [deploywatchers/deploy-action](https://github.com/deploywatchers/deploy-action) - GitHub Action for the same deploy hook.

## License

GPL-2.0-or-later.
