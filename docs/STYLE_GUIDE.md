# UI Style Guide

Rules for every app in Kam Apps. Check new screens against them.

## Less text

The UI explains itself; text doesn't explain the UI.

- No explanation paragraphs or helper sentences under headings or fields. If a screen needs one, simplify the screen instead.
- Empty states are a few words or just the action ("+ Bill", "No expenses yet").
- Labels are one or two words: "Date", "Ends", "Payday", not "A date it happens" or "Ends on (optional)".
- Buttons say what they do in one word where possible: "Save", "Add", "Split".
- Keep screens uncluttered: one main action, few controls per row, nothing crowded.

## Capitalisation

- **Titles are title case**: page titles (`h1`), section and card titles (`h2`, `h3`), and anything that names a screen or card. "New Bill", "Coming Up", "Look at Later", "Install the App".
  - Short words stay lowercase unless first: a, an, the, and, but, or, for, nor, at, by, in, of, on, to. A word that's part of a verb stays capitalised ("Coming Up", "Sign In").
- Everything else is sentence case: labels, buttons, options, messages. "Save", "Amount varies", "Every 2 weeks".

## Forms

- Text boxes, date pickers and dropdowns share one height, so fields side by side line up. Put side-by-side fields in a two-column grid with `align-items: start`.
- Nothing may be wider than its column or the screen. A page wider than the phone lets iPhone pinch it smaller.
- Prefer a control that can't be filled in wrong (a day-of-month dropdown) over a free-form one (a full date when only the day matters).

## Navigation

- Tabs inside an app replace the history entry instead of adding one.
- Back links and "after saving" go back to the page the user came from (`MoneyBackLink`, `useAppNavigation().backOr`), so the back gesture never walks through pages twice.
