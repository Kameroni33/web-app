# Docs

| Doc | Read it when |
| --- | --- |
| [ARCHITECTURE.md](ARCHITECTURE.md) | Writing code: stack, module layout, conventions, shared pieces to reuse |
| [STYLE_GUIDE.md](STYLE_GUIDE.md) | Building or changing any screen: wording, title case, forms, navigation |
| [DEVELOPMENT.md](DEVELOPMENT.md) | Running it locally, checking a change, releasing and deploying |
| [ROADMAP.md](ROADMAP.md) | Where each app stands and what's next |
| [DECISIONS.md](DECISIONS.md) | Settled choices and why |
| [apps/](apps/) | One spec per app: [gifts](apps/gifts.md), [money](apps/money.md) |
| [AWS.md](AWS.md) | Server operations: logs, backups and restores, resizing, troubleshooting |
| [FIRST_DEPLOYMENT.md](FIRST_DEPLOYMENT.md) | Setting up the AWS server for the first time, or rebuilding it from scratch |
| [CLOUDFLARE.md](CLOUDFLARE.md) | DNS, the tunnel, who can reach the site (Access), email, caching |
| [archive/](archive/) | The original implementation plan, kept for history |

Release notes are in [`../CHANGELOG.md`](../CHANGELOG.md).

Scripts mentioned in these docs live in [`../scripts`](../scripts):

| Script | Where it runs | What it does |
| --- | --- | --- |
| `server-setup.sh` | Server, once | Swap, Docker, log caps, AWS CLI, auto-updates, backup cron job |
| `deploy.sh` | Server | Back up, pull `main`, rebuild, restart, migrate |
| `backup.sh` | Server (cron, 03:15 UTC) | `pg_dump` → `backups/` (14 days) → S3 |
| `db-dump.sh` / `db-restore.sh` | Either | Portable Postgres dump and restore |
| `release.sh` | Laptop | Bump the version, move the changelog's Unreleased notes into it, commit and tag |
