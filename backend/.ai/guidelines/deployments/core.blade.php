# Deployment

- This app is self-hosted: the Docker Compose stack in `../compose.yaml` runs on an AWS Lightsail instance and is reachable only through a Cloudflare Tunnel. It is not deployed to Laravel Cloud, Forge, Vapor or any PaaS; do not suggest them.
- Production runs `main`. A deploy is `ssh kam-apps '~/web-app/scripts/deploy.sh'`, which backs up the database, pulls `main`, rebuilds the images, restarts and runs migrations. Cut a release with `scripts/release.sh` first; the full steps are in `../docs/DEVELOPMENT.md`.
- Migrations must be safe to run against existing data. Never assume a fresh database outside tests.
- State that must survive a move to a new host lives only in Postgres, the `storage` volume and the root `.env` (including `APP_KEY`). Do not write state anywhere else (no host paths, no local files outside `storage/`).
