# Feature release statement

**Platform:** My Leader Kenya — admin area (myleader.co.ke/admin)
**Released:** October 2026

---

## In one minute

This release gives the team a handbook of its own, a proper way to send email and SMS campaigns,
and clear numbers on what the public is actually reading. The public pages got calmer and more
predictable — news, polls, aspirant profiles and county pages all behave the way a reader expects
— and access is now something you shape yourself, in the admin area, without waiting for a
developer.

It also clears three things that were getting in the way: some staff being refused entry to the
coalition and party screens they were allowed to use, a broken "Create Message" page, and deleting
an item dropping you onto a page of machine text instead of back on your list.

---

## 1. A guide for the team — Coordinators Guide

There is a new **Coordinators Guide** at the top of the admin menu, under **Team**.

- It explains the work in plain language: what each part of the admin area is for, how roles and
  permissions work, what a good day looks like, and where to look when something seems wrong.
- It comes with a ready-made outline covering every module, so it is useful from day one.
- **Everyone who can sign in can read it** — clerks included, no extra access needed.
- **Admins can rewrite it in the page itself.** Open "Edit this guide", type in plain text, save.
  Your version replaces the built-in one immediately, with no deployment and no developer.

Treat it as the team handbook: it is the first thing a new coordinator reads.

## 2. Email and SMS campaigns, from the platform

Two new screens under **Communications**: **Send Emails** and **Send SMS**.

- **Choose who it reaches** — a group you define once and reuse, or a targeted audience.
- **Write one message** and personalise it with placeholders that fill themselves in for each
  person: `{name}`, `{county}`, `{constituency}`, `{ward}`, `{position}`, `{party}`, `{email}`,
  `{phone}` and `{aspirant_profile_link}`.
- **Preview before you send**, so nobody receives a message with an empty bracket in it.
- **See exactly what happened afterwards.** Every campaign keeps a per-person report: who received
  it, who did not, and why.

The voter message centre also works properly now. Its **Create Message** page — the one that used
to show an error — is live, with a county picker, a constituency picker and a character counter.
The "Send New Message" button only appears for people who are allowed to use it.

## 3. Know what people are actually reading

Every public news story, aspirant profile, political party page and poll now counts its own
readers.

- One visit per person per day is counted, so numbers stay honest. Staff visits and search engines
  do not inflate them.
- A new **Popular Content** page under Public Content shows what is trending right now — by
  stories, profiles, parties and polls.
- The marketing and measurement tools (analytics, advertising, verification code) can now be
  managed from **System Settings** instead of a developer edit.

## 4. News that reads the way people expect

- Comments now appear **newest first**, so a live discussion starts at the top.
- The side rail is narrower, so the story is the main thing on the page.

## 5. Polls that behave predictably

- Ballot options appear **in the order you set them**, not shuffled.
- Live **standings are always ordered by votes**, most popular first.
- Voting **keeps you on the polls page** instead of throwing you elsewhere.
- Each poll can carry a hero image, so a poll looks like part of the site rather than a form.

## 6. A dashboard that tells the whole story

The dashboard now reports the **aspirant and public content** numbers alongside the voter numbers:
candidates, content published, and what is moving — in one view, when you sign in.

## 7. Pages & Links reach further

- **National links** can now be attached to presidential aspirants, without forcing a county onto
  something that belongs to the whole country.
- Community links are reserved for **verified members**; staff can still see and review everything.
- Approved links appear **beside the county positions, profiles and polls they relate to**, so a
  voter looking at their ward also finds the groups and pages for it.
- The candidates list was tidied up, and imported aspirants are listed **after** those who
  registered themselves, so real sign-ups are not buried.

## 8. Access you control yourself

- **Roles are yours to create.** Name a role, describe it, decide whether it may sign in to the
  admin area at all, and tick exactly what it can do — from **System Settings › Admins, Roles &
  Permissions**. No code, no deployment.
- **Public Content is no longer all-or-nothing.** It is split into specific rights per module —
  view, add, edit and delete for news, polls, events, links, tags, frontend pages, the sitemap and
  Public Pulse — so a clerk can add a link without also being able to publish news or run polls.
- **Role Allocation** gained a search box and a role filter, so finding a person to promote is a
  few keystrokes instead of scrolling.
- Clerks can run the Public Content module end to end once granted the parts they need.

---

## Fixed in this release

- **Coalition and political party screens** refused staff who had permission to work on them but
  not to browse the whole list — they saw a blank "Forbidden" page on creating and editing.
  Each action now checks its own permission: whoever may edit a coalition can edit it.
- **Create Message** in Communications showed an error page instead of a form. It works now.
- **Deleting** an item no longer replaces the page with machine text. You stay on your list, the
  item disappears, and a confirmation message confirms what happened.
- **Popular Content** was reachable only by super admins. Anyone with Public Content access can
  now open it.

---

## Suggested first steps

1. Open **Coordinators Guide** and read it with the team; rewrite anything that does not match how
   you actually work.
2. Create the roles you really need — for example a news desk, a link moderator, a communications
   clerk — and grant only what each one does.
3. Send yourself a test email and a test SMS to see the placeholder and reporting flow.
4. Look at **Popular Content** at the end of the week to decide what to publish more of.

---

## What's next

The next round of work focuses on the voter-facing side: richer county pages, quicker sign-up, and
content that gets in front of the right people without anyone having to hunt for it.
