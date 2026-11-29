# Roadmap

Where each app stands and what's next. Keep it short: update the status when something ships, and move finished items to [CHANGELOG.md](../CHANGELOG.md).

## Status

| App | Status | Spec |
| --- | --- | --- |
| Platform | Live: passwordless sign-in, profiles, families and invites, admin, installable PWA, native-style navigation | [ARCHITECTURE.md](ARCHITECTURE.md) |
| Gifts | Live | [apps/gifts.md](apps/gifts.md) |
| Money | Live since v2026.11.1; fixes in progress | [apps/money.md](apps/money.md) |
| Food | Placeholder tile (recipes and grocery lists) | — |

## Next

**Money**
- Carry-over: unspent (or overspent) money moving into the next period, per category. Open questions first: what carries for bills vs everyday spending, where it starts, what happens when amounts change.
- Reminders and notifications: bill due, category spent (web push or email, from the scheduler).
- A clearer way to skip a bill's date or enter its real amount (the API already supports it; the old Dates section was confusing).
- Budget and bill amounts that change from a date, so edits don't rewrite past periods.
- Receipt OCR to fill in "look at later" expenses.
- Bank CSV import; offline capture.
- Move paydays that land on weekends or holidays.

**Platform**
- Consolidate the duplicated pieces listed in [ARCHITECTURE.md](ARCHITECTURE.md#worth-consolidating).
- Passkeys.

**Food**
- Recipes, grocery lists, sharing to a household.

## Open questions

- Cloudflare Access in front of Money?
- Show release notes in the app ("What's new")?
