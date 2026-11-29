# Architecture

How Kam Apps is built, the conventions every app follows, and the shared pieces to reuse before writing new ones. Keep this current: when you add a shared helper or change a convention, update it here in the same change.

## Stack

One Laravel API and one Vue 3 SPA served from the same origin, backed by PostgreSQL and Redis, run as a Docker Compose stack. A modular monolith: one module per app (Gifts, Money, Food…).

```
phone / browser ─HTTPS─ Cloudflare (TLS, WAF) ─tunnel─ cloudflared ─ nginx ─┬─ Vue build (static)
                                                                             └─ /api → php-fpm (Laravel)
                                                                                    ├─ Postgres
                                                                                    └─ Redis ─ Horizon (mail queue), scheduler
```

| Part | Notes |
| --- | --- |
| Backend | Laravel 13, PHP 8.4, Sanctum SPA cookie auth, Horizon queues, scheduler (`routes/console.php`) |
| Frontend | Vue 3 + Vite + Pinia + vue-router, installable PWA (`vite-plugin-pwa`) |
| Hosting | AWS Lightsail, reached only through a Cloudflare Tunnel; see [AWS.md](AWS.md), [CLOUDFLARE.md](CLOUDFLARE.md) |
| State | Postgres, the `storage` volume and the root `.env` (including `APP_KEY`). Nothing else survives a host move |
| Versions | `YEAR.M.P` calendar versions, cut with `scripts/release.sh`; every API response sends `X-App-Version` |

## Identity

A login is not a person. Logins receive sign-in codes; profiles own data; groups ("families") decide what's shared.

| Model | What it is |
| --- | --- |
| `User` | An email address that signs in (passwordless code or link, `App\Auth\PasswordlessLogin`) |
| `Profile` | A person using that login; owns app data. One login can have several (a shared family email) |
| `Group` / `GroupMembership` | A family. Accounts in the same family can see each other's shared things |
| `GroupInvite` | An expiring invite link into one family (`App\Groups\GroupInvites`) |

The profile chosen on a device lives in the session: inject `App\Auth\ActiveProfile` and call `get()`. Routes that need a profile sit in the `profile` middleware group. Access rules (who sees whose list, gift secrecy, Money space membership) are enforced on the server, never only in the UI.

## Adding an app

1. **Register it:** a key in `backend/config/apps.php` and an entry (icon, home route, accent colours) in `frontend/src/apps/registry.ts`.
2. **Backend** (`backend/app/…`, namespaced by app):
   - `Http/Controllers/<App>/` thin controllers; `Http/Requests/<App>/` form requests; `Http/Resources/<App>/` API resources.
   - `Models/<App>Thing.php` models, named with the app prefix (`GiftItem`, `MoneyExpense`).
   - `<App>/` plain classes for domain logic (`App\Money\Schedule`, `App\Gifts\GiftAccess`).
   - Routes in a `Route::prefix('<app>')` group inside the `profile` group in `routes/api.php`.
   - `tests/Feature/<App>/` for endpoints, `tests/Unit/<App>/` for domain logic.
3. **Frontend** (`frontend/src/apps/<app>/`): `api.ts` (types + calls), `store.ts` (Pinia, cleared when the profile changes), `routes.ts` (spread into the router, `meta.app` set), `views/`, `components/`.

## Conventions

- **Money** is integer cents plus a currency code; never floats.
- **Images** (profile photos, receipts) are re-encoded to WebP on the server, which strips location data, and stored base64 in Postgres with the `Base64Image` cast, so backups cover them. Shrink on the device first.
- **Sensitive free text** (expense descriptions) uses Laravel's `encrypted` cast. Amounts, dates and ids stay plain so the database can total them.
- **Lookups by id inside a parent** use scoped route bindings (`->scopeBindings()`), plus a membership middleware for the parent (`money.member`).
- **Migrations** only add things, and must run safely against existing data.
- **Validation** lives in form requests (or `$request->validate` for one or two fields); resources decide what each viewer may see.
- **Navigation** feels like an app: tabs replace history; back links and "after saving" return to where you came from; new pages open at the top and Back restores the scroll position. See `frontend/src/router/navigation.ts`.
- **Wording and layout** follow [STYLE_GUIDE.md](STYLE_GUIDE.md).

## Shared pieces to reuse

Frontend:

| Piece | Use it for |
| --- | --- |
| `api/http.ts`: `http`, `ensureCsrfCookie()`, `errorMessage()` | Every API call; call `ensureCsrfCookie()` before writes; show `errorMessage(e)` on failure |
| `composables/useAppNavigation` | `startAt` (clear history: home, profile switch), `back(to)` (parent page), `backOr(fallback)` (wherever you came from) |
| `components/BackLink.vue` | "‹ Parent" link that pops history when the parent is the previous page |
| `components/ProfileAvatar.vue` | A profile's photo or initial |
| `components/DeleteButton.vue` | Full-width delete button that asks once ("Delete for good") |
| `components/DragHandle.vue` | The grip for dragging rows into order with `VueDraggable` (`handle=".handle"`) |
| `components/PhotoViewer.vue` | A photo full screen with a close button (pair it with a `?photo=1` history entry so back closes it) |
| `select.plain` (in `main.css`) | A dropdown without arrows, for short obvious choices like a currency |
| `components/HomeLink.vue` | Back to the app picker, clearing history |
| `utils/shrinkPhoto.ts` | Shrink a photo on the device before uploading |
| `stores/auth.ts` | The signed-in account and active profile; watch `auth.profile?.id` to clear per-profile state |
| `apps/gifts/components/CategoryFilter.vue` | A row of pill buttons choosing one of several options |
| `apps/money/components/StackedBar.vue` | A progress bar split into spent / still to come |

Backend:

| Piece | Use it for |
| --- | --- |
| `Auth\ActiveProfile` | The profile making this request |
| `Gifts\GiftAccess` | Which profiles a profile "knows": same account, or a shared family (also used for Money sharing) |
| `Casts\Base64Image` | Binary image columns |
| `Money\ExchangeRates` | Converting between CAD and USD at a day's rate |
| `Money\Schedule`, `Money\Period` | Repeating dates and budget periods; reuse for reminders |

### Worth consolidating

Duplication that crept in; tidy it up the next time you touch the area:

- `apps/money/components/MoneyBackLink.vue` does what a general "back to wherever you came from" `BackLink` should: move it to `components/` for every app.
- Pill-button rows are restyled in several Money views (expense filter tabs, bill sorts, category chips) and in `CategoryFilter`: make one shared component.
- Gifts' My List draws its own drag handle; use `components/DragHandle.vue`.
- `apps/money/format.ts` has its own `shrinkImage`; use `utils/shrinkPhoto.ts` with a size option instead.
- `GiftAccess` now serves Money too: rename it (e.g. `Profiles\KnownProfiles`) when next changed.
