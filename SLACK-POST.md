# Slack posts for Contributor Hub

## Before posting

- [x] The GitHub repo is public and `README.md` has screenshots.
- [x] The Playground link opens the plugin and all tabs load data (checked 2026-12-02).
- [x] Links filled in and checked (2026-12-02).
- [ ] Update the task count if it has changed a lot. The Starter tasks tab shows the current number.

## When

- Tuesday to Thursday, **14:00–16:00 UTC** (19:30–21:30 IST), when Europe and the Americas are both online.
- First choice: 2–4 December 2026.
- Avoid 22 December to 2 January, when many people are away.
- The Meta team has no scheduled meeting in the calendar, so post as a normal channel message.

## Where

1. **#meta**: the main post, below.
2. **#contributor-dashboard**: the short follow-up, below. Post it after the #meta post so you can link to it.

---

## Main post: #meta

```
Hi Meta team 👋 I've built a small plugin prototype and would love feedback before I take it further.

*Contributor Hub* shows, in one wp-admin screen:
• *Meetings*: every upcoming meeting from the make.wordpress.org calendar, in your local time, filterable by team
• *Starter tasks*: open "Good First Issue" / "Good First Review" items from across the WordPress GitHub org (around 170 today), grouped by team, with already-claimed ones hidden
• *Teams*: where to start with each Make team, plus its handbook

It's read-only and uses only public APIs. Core Trac blocks automated requests, so Trac is linked rather than listed.

Try it in Playground (no install): https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/rvpatel/contributor-hub/trunk/blueprint.json
Code: https://github.com/rvpatel/contributor-hub

I know about the Contributor Toolkit and the Contributor Dashboard pilot, and I don't want to duplicate them. Two questions:
1. Is this useful to you or to newcomers you mentor?
2. Should it stay a standalone plugin, or would these features fit better inside an existing tool?

Thanks!
```

## Follow-up: #contributor-dashboard

```
Hi all, I shared a small prototype in #meta that lists upcoming Make meetings and good-first tasks across teams: [LINK TO YOUR #meta POST]
Your pilot focuses on recognition, so this may complement it rather than overlap, but I'd value your view on whether it fits the dashboard's direction.
```

## After posting

- Answer replies in the thread, not in the channel.
- Open a GitHub issue for each piece of feedback, labelled `feedback`.
- Decide the direction on 18 December 2026. See PLAN.md, Phase 3.
