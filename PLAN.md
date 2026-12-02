# Contributor Hub: plan

Last updated: 2026-12-02

## Goal

Make it easier for anyone to contribute to WordPress by putting three things in one wp-admin screen:

1. Which Make team meetings are coming up, in your own time zone.
2. Which beginner-friendly tasks are open, across every team.
3. Where to start with each team.

## Principles

- **Don't duplicate existing tools.** Check for an existing tool before building any feature. If one exists, link to it or contribute to it.
- **Read-only, public data only.** The hub needs no wordpress.org or GitHub login and never posts anything.
- **Ask the community early.** Share working prototypes, not finished products.
- **Follow WordPress standards.** That means WPCS, i18n, escaping, an "External services" section in the readme, and Plugin Check.

## What's already done (v0.1)

- [x] Researched existing tools:
  - The [Contributor Toolkit](https://github.com/WordPress/contributor-toolkit) is a desktop app that takes newcomers from a ticket to a patch.
  - The [Contributor Dashboard pilot](https://make.wordpress.org/handbook/contributor-dashboard/) covers recognition and the contributor ladder only.
  - [Test Reports](https://wordpress.org/plugins/test-reports/) by afragen generates test report templates.
  - None of them lists meetings or open tasks across teams.
- [x] Checked the data sources:
  - **make.wordpress.org meeting API:** works. Its `future_occurrences` field gives the official dates.
  - **GitHub search across `org:WordPress`:** works without a token and found 176 tasks in 22 repos on 2026-12-01.
  - **Core Trac:** blocks automated requests (HTTP 403), so the hub links to it instead of listing tickets.
- [x] Built the plugin:
  - Meetings tab, Starter tasks tab, Teams tab and Dashboard widget.
  - A cache that keeps the last good data if a source goes down.
- [x] Tested:
  - WPCS clean and PHP 7.4+ compatible.
  - 19 smoke-test checks pass on the wp-beta-test site (WordPress 7.2-RC3).
- [x] Confirmed the `contributor-hub` slug is free in the wordpress.org plugin directory.

---

## Step-by-step plan

### Phase 1: Publish the prototype (Dec 1–2)

1. [x] **Initialize git** in `c:\xampp\htdocs\contributor-hub`.
   - Before committing, check that the author is `rvpatel <ravipatelb07272@gmail.com>`.
   - Add a `.gitignore` that ignores `vendor/`, `node_modules/` and `*.zip`.
2. [x] **Create a public GitHub repo** at `rvpatel/contributor-hub` and push to the `trunk` branch.
3. [x] **Add `blueprint.json`** so anyone can try the plugin in WordPress Playground:
   - Install the plugin from the GitHub repo. Check the current resource type, such as `git:directory`, in the Playground docs.
   - Set `"login": true`.
   - Set `"landingPage": "/wp-admin/admin.php?page=contributor-hub"`.
   - Enable networking (`"features": { "networking": true }`) so the plugin can reach the APIs.
4. [x] **Test the Playground link.** Done 2026-12-02: both APIs allow Playground (CORS), and all three tabs load live data there.
5. [x] **Take screenshots** of each tab (the widget is empty on a fresh Playground site, by design), and save them as `.github/screenshots/`.
6. [x] **Write `README.md` for GitHub.** It's separate from `readme.txt`, which is for wordpress.org. It should include:
   - what the plugin does,
   - the Playground link,
   - the screenshots,
   - how to run it locally,
   - how to give feedback.
7. [x] **Open every link** in the README and the Slack post, and fix any that don't work.

### Phase 2: Share it (Dec 2–4, 14:00–16:00 UTC)

8. [x] **Post in #meta.** Posted 2026-12-02: https://wordpress.slack.com/archives/C02QB8GMM/p1796220030972339 Use the draft in [SLACK-POST.md](SLACK-POST.md) and replace the link placeholders.
9. [x] **Post a short follow-up in #contributor-dashboard** (posted 2026-12-02) that links to the #meta post.
10. [x] **Optional:** opened https://github.com/WordPress/contributor-toolkit/discussions/804 on `WordPress/contributor-toolkit` (2026-12-02), asking whether meetings or starter tasks belong in the Toolkit.
11. [ ] **Before Dec 22, reply to everyone** who responds. Replies slow down over the holidays.

> **Lead (2026-12-02):** a WordCamp Asia 2027 Contributor Day organizer (Penang, 9–11 April 2027) is building an onboarding tool and offered to join forces. They are still defining scope and will get back to us. Possible fit: a Contributor Day mode that shows tasks for the teams at one event. Do not build this until they confirm what they need.

### Phase 3: Collect feedback and decide (Dec 4–18)

12. [ ] **Open a GitHub issue for each piece of feedback**, labelled `feedback`.
13. [ ] **Decide the direction on 2026-12-18**, from what people said:

| What we hear | What we do |
|---|---|
| "Useful, keep it separate" | Continue with Phase 4. Aim to publish it on wordpress.org. |
| "Put it in the Toolkit or Dashboard" | Offer this code and help that team. Stop new development here. |
| "Not needed" or no replies | Keep it as a personal tool. Ask again at the next Contributor Day. |

> Before contributing code to another team's project, read its CONTRIBUTING file and AI policy. Some WordPress teams don't accept AI-assisted contributions.

### Readiness work during the feedback window (done 2026-12-02)

This is not new features. It makes the plugin ready for the directory, or for handing over.

- [x] **CI on every push and PR:** PHP syntax on 7.4–8.4, WPCS, PHP compatibility and the official Plugin Check. The first run was all green, with no Plugin Check annotations.
- [x] **Accessibility:** axe-core (WCAG 2.2 AA plus best practices) found 0 violations on every tab and on the Dashboard widget. With real Tab key presses, all 14 stops show a visible focus indicator. Script: `tests/a11y.mjs`.
- [x] **Translation template:** `languages/contributor-hub.pot`, with 131 strings.

### Phase 4: v0.2 "My queue" (January)

Build this only if Phase 3 says to continue.

14. [ ] **Add a personal settings screen.** Store the user's GitHub username and followed teams in user meta.
15. [ ] **Meetings for followed teams.** Filter the Meetings tab and the widget to followed teams by default.
16. [ ] **Add a calendar export.** Make an `.ics` download of followed meetings so they can go into Google or Outlook Calendar.
17. [ ] **Show what's waiting on you on GitHub:**
    - your open pull requests that have new reviews or failing checks,
    - issues where you're mentioned.
18. [ ] **Link to Test Reports.** Point to the [Test Reports](https://wordpress.org/plugins/test-reports/) plugin instead of building a report generator. Send any improvements we'd want to its author as suggestions.
19. [ ] **Before any coding, check existing tools again**, including open PRs and plugins.

### Phase 5: v1.0 on wordpress.org (February)

20. [ ] **Run the [Plugin Check](https://wordpress.org/plugins/plugin-check/) plugin** and fix every error.
21. [ ] **Update `readme.txt`:**
    - Change "Tested up to" to the current release.
    - Add screenshots.
    - Keep the "External services" section complete.
22. [ ] **Build a clean zip.** The files in `.distignore` must stay out of it.
23. [ ] **Submit at <https://wordpress.org/plugins/developers/add/>**, then answer the plugin review team's emails.
24. [ ] **After approval, automate deploys.** Set up a GitHub Action that deploys to SVN on each GitHub release.

### Phase 6: Maintenance (ongoing)

25. [ ] **Check the data monthly:**
    - Do the meeting API fields still exist?
    - Have any new repos landed under the "Other" team?
26. [ ] **Test against each WordPress beta and RC**, for example at release parties.
27. [ ] **Keep the team links current.** Ask each team to check its row once a year.

---

## Known limits

| Limit | Why | Workaround |
|---|---|---|
| No Core Trac ticket list | Trac returns HTTP 403 to automated requests | Link to the Trac good-first-bugs report |
| Cancelled meetings still appear | The calendar API doesn't publish cancellations | A note on the screen. Each meeting links to its official page. |
| First load after the cache expires takes about 4 seconds | Three requests to the meeting API and one to GitHub | Happens at most once every 3–6 hours |
| GitHub rate limit (unauthenticated) | 10 search requests per minute | Results are cached for 3 hours. Optionally define `CONTRIBUTOR_HUB_GITHUB_TOKEN` in `wp-config.php`. |

## Development workflow

**Local site**

- WordPress: wp-beta-test, at <http://127.0.0.1:8899/wp-admin/admin.php?page=contributor-hub>. Log in as `admin` / `password`.
- The plugin is linked into `wp-beta-test/wp-content/plugins/contributor-hub` with a directory junction, so edits show up immediately.
- If the site is down, start it with `bash ~/wp-review-tools/wp-beta.sh start`.

**Check code style**

```bash
cd /c/xampp/htdocs/contributor-hub
/c/xampp/php/php.exe /c/xampp/htdocs/wordpress-develop/vendor/bin/phpcs --standard=phpcs.xml.dist .
```

**Check PHP 7.4 compatibility**

```bash
/c/xampp/php/php.exe /c/xampp/htdocs/wordpress-develop/vendor/bin/phpcs --standard=PHPCompatibilityWP --runtime-set testVersion 7.4- --ignore=tests .
```

**Run the smoke test** (this uses live data)

```bash
/c/xampp/php/php.exe tests/smoke-test.php C:/xampp/htdocs/wp-beta-test
```

## Files

| File | Purpose |
|---|---|
| `contributor-hub.php` | Plugin header and bootstrap |
| `includes/class-http.php` | JSON requests through the WordPress HTTP API |
| `includes/class-cache.php` | Keeps the last good data and retries after failures |
| `includes/class-meetings.php` | Meeting calendar: fetching and team names |
| `includes/class-starter-tasks.php` | GitHub good-first search and repo-to-team mapping |
| `includes/class-team-links.php` | Curated team starting points |
| `includes/class-admin-page.php` | The Contributor Hub screen |
| `includes/class-dashboard-widget.php` | "Next contributor meetings" widget |
| `assets/local-time.js` | Shows UTC times in the viewer's time zone |
| `tests/smoke-test.php` | End-to-end checks against a real site |

## Hooks

| Filter | Changes |
|---|---|
| `contributor_hub_team_links` | Teams tab rows |
| `contributor_hub_issue_labels` | GitHub labels for issues |
| `contributor_hub_review_labels` | GitHub labels for reviews |
| `contributor_hub_repo_team` | Which team a repo belongs to |
| `contributor_hub_meetings_ttl` | How long meeting data is cached, in seconds (default 6 hours) |
| `contributor_hub_starter_tasks_ttl` | How long task data is cached, in seconds (default 3 hours) |
| `contributor_hub_refresh_capability` | Who can click "Refresh now" (default `manage_options`) |
