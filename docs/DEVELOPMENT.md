# Development

How to work on Kam Apps on the laptop: branches, running it, checking a change, releasing and deploying.

## Branches

- `main` is what production runs. Work on a feature branch off `main`, merge back with a fast-forward.
- Agents work in a git worktree under `.claude/worktrees/`. A fresh worktree has no `backend/vendor` or `frontend/node_modules`. Run `composer install` in `backend/` (don't symlink `vendor`: Composer's autoloader would load the main checkout's classes instead of the worktree's). `frontend/node_modules` can be symlinked from the main checkout, or installed with `npm ci`.
- Stage files by name; never `git commit -a`. Ask before pushing, merging to `main` or deploying.

## Run it locally

The laptop runs the same Compose stack as production, plus `compose.dev.yaml` (enabled by `COMPOSE_FILE` in the root `.env`), which bind-mounts `backend/` so PHP changes apply immediately.

| To | Run |
| --- | --- |
| Start or rebuild | `docker compose up -d --build` (the frontend is built into the nginx image, so frontend changes need `--build nginx`) |
| Migrate | `docker compose exec -T app php artisan migrate --force` |
| Open | http://127.0.0.1:23417 (loopback only) |
| Read a sign-in code | Mail goes to the log locally: `docker compose logs app \| grep -oE '\b[0-9]{6}\b' \| tail -1` |
| Frontend with hot reload | `cd frontend && npm run dev` (proxies `/api` to the stack; set `BACKEND_URL` for another backend) |

Whatever branch the main checkout has is what the local stack serves.

## Check a change

The definition of done in [CLAUDE.md](../CLAUDE.md) lists what must pass. The commands:

**Backend** (PHP 8.4 and Composer are on the host; tests use in-memory SQLite):

```
cd backend
vendor/bin/pint --dirty
php artisan test --compact
```

**Frontend** (Node comes from nvm and isn't on the default PATH: `source ~/.nvm/nvm.sh` first):

```
cd frontend
npm run type-check
npm run lint
npx vitest run
npm run format
```

**Screens:** look at every changed screen at phone size (390×844). `npm run screens` drives the installed Chrome with Playwright and saves full-page screenshots to `frontend/screenshots/`:

```
cd frontend
npm run screens -- --email you@example.com /money /money/budget     # local stack; the code comes from `docker compose logs app`
npm run screens -- --base http://127.0.0.1:5199 --email demo@example.com --log /tmp/demo-storage/logs/laravel.log /money
```

It exits non-zero if the pages logged errors or an API call failed. For multi-step flows (filling forms, tapping through), write a short Playwright script in the same style.

To click around without touching the dev database, run a throwaway backend on SQLite next to the stack:

```
touch /tmp/demo.sqlite && mkdir -p /tmp/demo-storage/{logs,app,framework/{cache,sessions,views}}
docker run -d --name demo-api -u "$(id -u):$(id -g)" -p 127.0.0.1:28001:8000 \
  -e APP_KEY=base64:$(head -c32 /dev/urandom | base64) -e APP_ENV=local -e DB_CONNECTION=sqlite \
  -e DB_DATABASE=/demo/demo.sqlite -e MAIL_MAILER=log -e LOG_CHANNEL=single -e QUEUE_CONNECTION=sync \
  -e APP_CONFIG_CACHE=/tmp/c.php -e APP_ROUTES_CACHE=/tmp/r.php -e APP_EVENTS_CACHE=/tmp/e.php \
  -e APP_SERVICES_CACHE=/tmp/s.php -e APP_PACKAGES_CACHE=/tmp/p.php \
  -v "$PWD/backend:/var/www/html:ro" -v /tmp/demo-storage:/var/www/html/storage -v /tmp:/demo \
  -w /var/www/html web-app-app php artisan serve --host=0.0.0.0 --port=8000
docker exec demo-api php artisan migrate --force
docker exec demo-api php artisan accounts:create demo@example.com --name=Demo --admin
cd frontend && BACKEND_URL=http://127.0.0.1:28001 npm run dev -- --port 5199
```

Sign-in codes land in `/tmp/demo-storage/logs/laravel.log` (pass it to `npm run screens --log`). Remove it with `docker rm -f demo-api`.

## Release and deploy

1. Every user-visible change adds a line under **Unreleased** in [CHANGELOG.md](../CHANGELOG.md), in the same branch.
2. Merge to `main`, then run `scripts/release.sh`. It bumps the version, moves Unreleased into a new version section, commits, and tags with those notes.
3. `git push --follow-tags`
4. `ssh kam-apps '~/web-app/scripts/deploy.sh'`: it backs up the database, pulls `main`, rebuilds, restarts and migrates.
5. Check the live version: `curl -sI -H 'Accept: application/json' https://app.network-kam.com/api/me | grep -i x-app-version`

The `release` and `deploy` project skills (`.claude/skills/`) walk through the same steps. Server operations, logs and restores are in [AWS.md](AWS.md).
