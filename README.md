# Contributor Hub

Upcoming Make WordPress team meetings and beginner-friendly tasks from across the WordPress project, in one wp-admin screen.

**[▶ Try it in WordPress Playground](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/rvpatel/contributor-hub/trunk/blueprint.json)**. Nothing to install. It opens a temporary WordPress site in your browser.

> This is an early prototype (v0.1), shared to get feedback from contributor teams. See [PLAN.md](PLAN.md) for what comes next.

## What it does

**Meetings**

- Every upcoming meeting from the [make.wordpress.org meeting calendar](https://make.wordpress.org/meetings/).
- Times are shown in your own time zone.
- Filter by team and by how far ahead to look.
- The next five meetings also appear on the Dashboard.

**Starter tasks**

- Open issues labelled "Good First Issue" and pull requests labelled "Good First Review" from every repository in the [WordPress GitHub organization](https://github.com/WordPress).
- Grouped by team.
- Tasks someone is already working on are hidden by default.

**Teams**

- Where to start with each Make WordPress team, the skills it needs, and its handbook.

The plugin is read-only. It uses only public APIs and needs no wordpress.org or GitHub account.

## Screenshots

**Meetings**, shown in your own time zone:

![Meetings tab listing upcoming Make WordPress meetings with team, recurrence and Slack channel](.github/screenshots/meetings.png)

**Starter tasks** from across the WordPress GitHub organization:

![Starter tasks tab listing good first issues with team, type and last update](.github/screenshots/starter-tasks.png)

**Teams**, with where each team starts:

![Teams tab listing each Make WordPress team with skills, a starting link and its handbook](.github/screenshots/teams.png)

## How it relates to other contributor tools

| Tool | What it does |
|---|---|
| [Contributor Toolkit](https://github.com/WordPress/contributor-toolkit) | Desktop app that takes you from a Core or Gutenberg ticket to a patch |
| [Contributor Dashboard pilot](https://make.wordpress.org/handbook/contributor-dashboard/) | Shows contributor activity and the contributor ladder |
| [Test Reports](https://wordpress.org/plugins/test-reports/) | Generates test report templates with your environment details |
| **Contributor Hub** | Shows which meetings to join and which tasks to pick up, across all teams |

## Known limits

- **Core Trac tickets are not listed.** Core Trac blocks automated requests, so the Teams tab links to the [good first bugs report](https://core.trac.wordpress.org/tickets/good-first-bugs) instead.
- **Cancelled meetings can still appear.** The meeting calendar's API doesn't publish cancellations. Check the meeting page before joining.

## Run it locally

1. Copy or clone this folder into `wp-content/plugins/contributor-hub`.
2. Activate **Contributor Hub**.
3. Open **Contributor Hub** in the admin menu.

Requires WordPress 6.5+ and PHP 7.4+.

The GitHub search allows 10 unauthenticated requests a minute, and results are cached for three hours. To raise the limit, add a GitHub token to `wp-config.php`:

```php
define( 'CONTRIBUTOR_HUB_GITHUB_TOKEN', 'your-token' );
```

## Development

Every push and pull request runs these checks on GitHub:
- PHP syntax on 7.4–8.4
- [WPCS](https://github.com/WordPress/WordPress-Coding-Standards)
- PHP compatibility
- [Plugin Check](https://github.com/WordPress/plugin-check-action)

To run the coding checks locally:

```bash
composer install
composer lint     # WordPress Coding Standards
composer compat   # PHP 7.4+ compatibility
```

Run the smoke test against a local WordPress install. It makes live requests:

```bash
php tests/smoke-test.php /path/to/wordpress
```

Run the accessibility check, which uses axe-core and real Tab key presses in headless Chrome. It expects a local site at `127.0.0.1:8899`, with the login `admin` / `password`:

```bash
node tests/a11y.mjs /path/to/chrome /tmp/chrome-profile
```

To update the translation template after changing strings:

```bash
wp i18n make-pot . languages/contributor-hub.pot --exclude=tests,build,vendor,.github
```

## Feedback

[Open an issue](https://github.com/rvpatel/contributor-hub/issues) or reply in the #meta channel on [WordPress Slack](https://make.wordpress.org/chat/).

## License

GPL-2.0-or-later
