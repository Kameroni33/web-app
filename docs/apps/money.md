# Money

A personal budget and spending tracker. It plans money (income, bills, a budget per pay period) and records spending (quick expense entry, receipts), then compares the two on an Insights home. It never tracks account balances; banks' apps do that.

Settled choices and why are in [DECISIONS.md](../DECISIONS.md). Status and what's next are in [ROADMAP.md](../ROADMAP.md).

## Concepts

| Thing | What it is |
| --- | --- |
| Space | Where all money data lives. Each profile gets one automatically; the owner can share it with people they already know (same account or a shared family). Every member can view and edit everything |
| Category | What the money is for (Housing, Utilities, Groceries…). Unique to a space; in a hand-picked order; archived, and deletable only once archived and unused |
| Account | Optional label for where money came from (Chequing, Mastercard, Cash). Unique to a space; in a hand-picked order; archived, and deletable only once archived and unused |
| Recurring item | Income, or a bill or subscription: name, amount, currency, category, schedule, optional start and end dates |
| Budget | The period length (weekly, every 2 weeks, every 4 weeks, twice a month, monthly), the date or day periods line up with, and an amount allocated to each category |
| Expense | Description, amount, currency, date, optional account, one or more category splits, optional receipt photo |

## Schedules

One schedule engine produces every pay date and due date, for the budget, Insights and (later) reminders.

- Frequencies: weekly, every 2 weeks, every 4 weeks (13 a year), twice a month (two days of the month, e.g. 1st and 15th), monthly (a calendar month, 12 a year), quarterly, every 6 months, yearly.
- Monthly and longer: on a day of the month (clamped, so "the 31st" is the last day in shorter months), on the last day, or on the nth weekday (e.g. 2nd Tuesday).
- Weekly and every 2 weeks: from a first date, which sets the weekday.
- The schedule can be left unknown. The item still counts toward the budget; it just has no due dates.
- Each item has optional `starts_on` and `ends_on`.

## Setting money aside

The budget spreads each recurring item evenly across periods, so a monthly bill in a two-week budget never leaves one period empty and the next one double.

`per-period amount = amount × times per year ÷ periods per year`

Rent of $1,500 a month in a two-week budget sets aside $1,500 × 12 ÷ 26 = $692.31 every period. A category's budget for a period is that set-aside plus whatever is allocated to it by hand. On the due date the full bill counts as spent.

Every period starts fresh; nothing carries over (carry-over is planned for later, see [ROADMAP.md](../ROADMAP.md)). So a period with a monthly bill due ends over budget and the periods between end under, and finished periods show by how much.

Income works the same way: the budget plans against evened-out income, and Insights also shows the paydays that actually land in the period. Income not allocated to any category shows as **Unallocated**.

## Currency

- Amounts are integer cents plus a currency code.
- Each space has a home currency (CAD by default).
- An expense saves its original amount and the home-currency amount at that day's rate, so history never changes.
- Projections for recurring items in the other currency use the latest rate.
- A daily scheduled job fetches USD/CAD from the Bank of Canada Valet API. A missing day uses the most recent earlier rate.

## Expenses

- Quick entry first: amount, description, today's date and the space's currency are filled or focused for you. Typing a description suggests earlier ones and fills in their category and account.
- Splits: every expense has one or more `(category, amount)` lines. Percentages are only a way of entering them; amounts are stored, and the last line takes the rounding.
- Receipts: the browser shrinks the photo before uploading; the server re-encodes it to WebP (which also drops location data) and stores it in Postgres, so the nightly backup covers it.
- "Look at later": an expense missing its amount, description or category is incomplete, and incomplete expenses are listed in a queue. A photo-only capture is an expense with nothing but a receipt. OCR later fills these in from a background job.
- Descriptions are encrypted at rest. Amounts, dates and category IDs stay plain so totals can be calculated in the database.

## Insights

The Money home is a column of cards. Each member chooses which cards are shown and in what order; the choice is saved per space.

First cards:

- **Next up:** the next bill or payday.
- **This period:** income, spent, still to come, and what's left, as a stacked bar. Stepping back to a finished period shows how far under or over budget it ended.
- **Categories:** each category's spending against its budget.
- **Past periods:** the last six finished periods, each under or over budget.
- **Coming up:** bills and paydays in the rest of the period.
- **Look at later:** how many expenses are incomplete.
- **Recent:** the last few expenses.

The server returns one summary of a period (any period, so Insights can step back and forward), and every card reads from it.

## Data model

```
money_spaces            id, name, owner_profile_id, home_currency
money_space_members     space_id, profile_id, settings (json: insight cards, bills_sort), last_opened_at
money_categories        space_id, name, position, archived_at   (rollover: unused until carry-over returns)
money_accounts          space_id, name, position, archived_at
money_recurring_items   space_id, direction (income|expense), name, amount, currency,
                        category_id, account_id, is_estimate, schedule (json), starts_on, ends_on,
                        position (hand-picked order)
money_occurrences       recurring_item_id, due_on, amount, skipped   (only dates that were changed)
money_budgets           space_id, period, anchor_on   (one per space for now)
money_allocations       budget_id, category_id, amount
money_expenses          space_id, description*, amount, currency, home_amount, spent_on,
                        account_id, created_by_profile_id
money_expense_splits    expense_id, category_id, amount
money_receipts          expense_id, mime_type, image
money_exchange_rates    currency, rate_on, rate_to_cad
```
`*` encrypted

The last-used space is the membership with the latest `last_opened_at`, so it follows the person between devices.

## Later

- Reminders and notifications (bill due, category spent) from the scheduler, by web push or email. They read the same schedule engine and occurrences.
- Budget versions that take effect from a date, so changing allocations doesn't rewrite past periods. Same for changing a recurring item's amount (today: end the old item, start a new one).
- OCR for receipts, offline capture, bank CSV import.
- Moving payday off weekends and holidays.
