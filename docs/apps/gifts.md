# Gifts

Wish lists for family, where people can say "I'm getting this" without the recipient ever finding out.

Settled choices and why are in [DECISIONS.md](../DECISIONS.md). Status is in [ROADMAP.md](../ROADMAP.md).

## Screens

| Screen | What it does |
| --- | --- |
| My list | Your items, drag to order (top = most wanted), filter by category. Mark received or delete from an item's page |
| Other lists | Links to wish lists kept elsewhere (Amazon, Etsy…), shown to people viewing your list |
| People | Everyone whose list you can open: other profiles on your account, then each family you're in |
| Their list | Someone's items with "I'm getting this", filter by category |

## Rules

- **Who sees whose list:** other profiles on your own account, and every profile of accounts you share a family with (`App\Gifts\GiftAccess`).
- **Secrecy:** claims are never shown to the list's owner, enforced in the API resources, not just the UI. Others see only "Someone's getting this" or "You're getting this"; claims are anonymous to everyone else too.
- **Same account:** opening the list of another profile on your own account asks "view anyway?" first, since it may be a surprise for someone sharing your login.
- **Received items** stay on your list until you clear them, and are hidden from everyone else.
- **Deleted items** stay visible, marked removed, only to whoever had claimed them, so they know to stop.

## Data model

```
gift_items       profile_id, title, links (json, up to 5), category, notes, position, received_at, deleted_at
gift_wishlists   profile_id, label, url
gift_claims      gift_item_id (one claim per item), profile_id (the claimer)
```
