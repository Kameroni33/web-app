---
name: deploy
description: Deploy Kam Apps to production (AWS Lightsail) and verify it. Use when the user asks to deploy, ship, or put changes live.
---

# Deploy

Production runs whatever is on `origin/main`. Deploy only when the user asked.

1. Make sure what should go live is merged to `main` and pushed. If it contains user-visible changes that aren't in a release yet, run the `release` skill first.
2. Deploy: `ssh kam-apps '~/web-app/scripts/deploy.sh'`. It backs up the database, pulls `main`, rebuilds the images, restarts what changed and runs migrations. It refuses if the server's checkout has local changes; report that rather than forcing it.
3. Verify:
   - The script ends with `Deployed <commit>` and every service `Up`.
   - The live version matches: `curl -sI -H 'Accept: application/json' https://app.network-kam.com/api/me | grep -i x-app-version`.
   - Migrations listed as `DONE`, or `Nothing to migrate`.
4. Tell the user the version and commit that are live, and to tap "Reload to update" in the app if it appears.

Logs, restores and troubleshooting: `docs/AWS.md`.
