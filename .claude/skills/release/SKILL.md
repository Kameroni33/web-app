---
name: release
description: Cut a Kam Apps release - bump the YEAR.M.P version, turn the changelog's Unreleased notes into the version section and tag. Use when the user asks to release, cut a version, bump the version or write release notes, and before any deploy that ships user-visible changes.
---

# Release

Only release when the user asked for it (a release, or a deploy of new changes).

1. Be on `main`, up to date with `origin/main`, with a clean tree (`git status --porcelain` empty; untracked ignored files are fine).
2. Read `CHANGELOG.md`. The **Unreleased** section must list every user-visible change since the last tag: compare with `git log --oneline $(git describe --tags --abbrev=0)..HEAD`. Add missing lines in plain words (no file names), then commit them with the changes they describe.
3. Node comes from nvm: `source ~/.nvm/nvm.sh` (the script runs `npm version`).
4. Run `scripts/release.sh` (or `scripts/release.sh YEAR.M.P` for an explicit version). It bumps `frontend/package.json` and `backend/config/app.php`, moves Unreleased into `## <version> · <date>`, commits `Release v<version>` and creates an annotated tag whose message is the notes.
5. Show the user the new version and notes (`git tag -n50 v<version>`), then ask before `git push --follow-tags`.
6. Deploying is a separate step: the `deploy` skill.
