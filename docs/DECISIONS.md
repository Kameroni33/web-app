# Decisions

Settled choices, newest first, one line each with the reason. Add a line when a choice is made; don't reopen one without new information. Detail lives in the linked doc.

| Date | Decision | Why |
| --- | --- | --- |
| 2026-11-29 | Categories and accounts can be deleted only when archived and unused (no expense or bill points at them); the default "Fun" is now "Leisure"; Insights cards are ordered by dragging too | Purge mistakes without ever losing the label on past expenses |
| 2026-11-29 | Categories and accounts keep a hand-picked order, set by dragging a handle (replaces A–Z accounts and the ↑ button) | Same ordering everywhere; the most-used ones go on top |
| 2026-11-29 | Money: carry-over removed for now (replaces the per-category carry-over and starting-reserve decisions below); finished periods show how far under or over budget they ended. Savings is no longer a default category | Carry-over raised too many questions and edge cases; under/over shows the same information simply |
| 2026-11-29 | Money categories say what money is for (Housing, Utilities, Groceries…); "bills" and "subscriptions" are kinds of recurring cost, not categories | A bill or subscription still belongs to a purpose, like rent to Housing |
| 2026-11-29 | Agents are self-documenting: Boost's "only create docs when asked" rule is replaced (`backend/.ai/guidelines/foundation.blade.php`) | Docs must stay current without the user asking each time |
| 2026-11-29 | `playwright-core` is a frontend dev dependency, driving the installed Chrome (`npm run screens`) | Screens get checked at phone size the same way every time, without downloading browsers |
| 2026-11-29 | Agent conventions: short CLAUDE.md as an index, one fact in one place, changelog per user-visible change, decision log, architecture doc of shared pieces | Keep long-term work consistent without bloating every session's context |
| 2026-11-29 | UI uses as little text as possible; titles are title case ([STYLE_GUIDE](STYLE_GUIDE.md)) | Explanation text was overwhelming; the controls should explain themselves |
| 2026-11-29 | "Monthly" means a calendar month (12 a year); "Every 4 weeks" is a separate option (13 a year), for bills, income and budget periods | They set aside different amounts; pay every 4 weeks isn't monthly |
| 2026-11-29 | Bills keep a hand-picked order, or sort A–Z, by date or by category; the choice is saved per member | Different people scan bills differently |
| 2026-11-29 | Pages can't be pinched smaller than the screen (`minimum-scale=1`); zooming in still works | A too-wide page let iPhone zoom out; zooming in stays for accessibility |
| 2026-11-28 | ~~Money: a new budget assumes each bill has been saved for since its last due date~~ (removed 2026-11-29 with carry-over) | Otherwise a bill due right after starting shows as a shortfall; only affects the first period |
| 2026-11-28 | Money: bills count as spent automatically on their due date; estimated bills can be given the real amount per date | No double counting, and no logging the same bills every month |
| 2026-11-28 | ~~Money: unspent money carries over or resets per category~~ (removed 2026-11-29) | Groceries should carry over; fun money shouldn't |
| 2026-11-28 | Money: bills set aside an even share every period (amount × times a year ÷ periods a year) | A monthly bill in a 2-week budget must not leave one period empty and the next double |
| 2026-11-28 | Money: CAD and USD with Bank of Canada daily rates, fetched automatically; expenses keep the day's converted amount | No typing rates; history never changes when rates do |
| 2026-11-28 | Money: tax is left out for now | Only ever informational; not worth the fields yet |
| 2026-11-28 | Money: no extra access gate (Cloudflare Access) for now | Same sign-in as the other apps; revisit later |
| 2026-11-28 | Money data belongs to a space, not a profile; sharing adds a member with full access | Sharing with a partner is just membership; nothing to copy |
| 2026-11-28 | Money: never tracks account balances | Banks' apps do that; this plans and records spending |
| 2026-11-28 | Receipts and profile photos are stored in Postgres (WebP, base64) | The nightly database backup covers them; no second storage to back up |
| 2026-11-15 | Production runs on AWS Lightsail behind a Cloudflare Tunnel, deployed from `main` with `scripts/deploy.sh` | Replaced the home-box plan; see [AWS.md](AWS.md) |
| 2026-11-14 | History behaves like a native app: tabs replace, back returns to where you came from, going home clears the stack | The back gesture shouldn't walk through every page visited |
| 2026-11-12 | Gift claims are anonymous and never shown to the list's owner, enforced in the API | A surprise must survive a curious recipient with dev tools |
| 2026-11-11 | Versions are calendar based (`YEAR.M.P`), cut with `scripts/release.sh` | Easy to tell how old a build is |
| 2026-11-11 | A login is not a person: one email can have several profiles; profiles own data; families share it | Parents sharing one email, a child managed by a parent |
| 2026-11-11 | Passwordless sign-in (emailed code and link), sessions in Postgres | Simple for family; the code path works inside an installed iPhone app |
| 2026-11-04 | One self-hosted modular monolith (Laravel API + Vue SPA) for all apps | One deployment, shared sign-in; see [archive/IMPLEMENTATION_PLAN.md](archive/IMPLEMENTATION_PLAN.md) |
