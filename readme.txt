=== Contributor Hub ===
Contributors: ravipatel, mavlers
Tags: contributors, community, meetings, make wordpress, good first issue
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Upcoming Make WordPress team meetings and beginner-friendly tasks from across the WordPress project, in one place.

== Description ==

Contributing to WordPress means keeping track of many teams, many meeting times, and many places where work is listed. Contributor Hub brings them together in your WordPress admin.

**Meetings**

* Every upcoming meeting from the make.wordpress.org meeting calendar.
* Times shown in your own time zone.
* Filter by team and by how far ahead to look.
* The next five meetings on your Dashboard.

**Starter tasks**

* Open issues labelled "Good First Issue" and pull requests labelled "Good First Review" from every repository in the WordPress organization on GitHub.
* Filter by team and by type.
* Hides tasks that someone is already working on, unless you ask to see them.

**Teams**

* Where to start with each Make WordPress team, the skills it needs, and its handbook.

Contributor Hub is read-only. It does not post anything, does not need a WordPress.org or GitHub account, and does not change how contributions are credited.

== External services ==

This plugin reads public data from two services. It sends no personal data and no information about your site, other than what every web request contains (such as your server's IP address). Requests are made only when someone with access to WP Admin opens the Contributor Hub screen and the cached copy is out of date. The Dashboard widget never makes a request.

**make.wordpress.org meeting calendar**

Used to list upcoming meetings. The plugin requests `https://make.wordpress.org/wp-json/wp/v2/meeting`, at most once every six hours by default.

* Service: WordPress.org
* Terms of service and privacy policy: https://wordpress.org/about/privacy/

**GitHub search API**

Used to list beginner-friendly issues and pull requests. The plugin requests `https://api.github.com/search/issues`, at most once every three hours by default. If you define `CONTRIBUTOR_HUB_GITHUB_TOKEN` in `wp-config.php`, that token is sent to GitHub to raise the rate limit.

* Service: GitHub
* Terms of service: https://docs.github.com/en/site-policy/github-terms/github-terms-of-service
* Privacy policy: https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement

== Frequently Asked Questions ==

= Why are Core Trac tickets not listed? =

Core Trac blocks automated requests, so the plugin cannot read it. The Teams tab links to the Core Trac good first bugs report instead.

= A meeting is shown but it was cancelled. Why? =

The meeting calendar does not publish cancellations through its API. Check the meeting page or the team's blog before joining.

= Who can see the screen and refresh the data? =

Any logged-in user can see the Contributor Hub screen. Only administrators can force a refresh. Use the `contributor_hub_refresh_capability` filter to change that.

= Can I add teams, labels, or links? =

Yes. These filters are available:

* `contributor_hub_team_links` changes the Teams tab.
* `contributor_hub_issue_labels` and `contributor_hub_review_labels` change which GitHub labels are searched.
* `contributor_hub_repo_team` changes which team a repository belongs to.
* `contributor_hub_meetings_ttl` and `contributor_hub_starter_tasks_ttl` change how long data is cached, in seconds.

== Changelog ==

= 0.1.0 =

* First version: meetings, starter tasks, team links, and a Dashboard widget.
