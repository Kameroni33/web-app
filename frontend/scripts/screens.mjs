#!/usr/bin/env node
// Phone-size screenshots of app pages, for checking screens without a phone.
//
//   npm run screens -- [options] /money /money/budget …
//
//   --base URL     where the app runs (default http://127.0.0.1:23417, the local stack)
//   --email ADDR   sign in as this account first; the code is read from the log
//   --log FILE     log file holding sign-in codes (default: `docker compose logs app`)
//   --out DIR      where PNGs go (default screenshots/, git-ignored)
//
// Uses the Chrome already installed (CHROME_PATH, default /usr/bin/google-chrome).
// Prints any console errors and failed API calls, and exits 1 if there were any.
import { execSync } from 'node:child_process'
import { existsSync, mkdirSync, readFileSync } from 'node:fs'
import { join } from 'node:path'
import { parseArgs } from 'node:util'
import { chromium } from 'playwright-core'

const { values: opts, positionals: paths } = parseArgs({
  allowPositionals: true,
  options: {
    base: { type: 'string', default: 'http://127.0.0.1:23417' },
    email: { type: 'string' },
    log: { type: 'string' },
    out: { type: 'string', default: 'screenshots' },
  },
})

const codesIn = () => {
  const text = opts.log
    ? existsSync(opts.log)
      ? readFileSync(opts.log, 'utf8')
      : ''
    : execSync('docker compose logs app', {
        cwd: '..',
        stdio: ['ignore', 'pipe', 'ignore'],
      }).toString()
  return [...text.matchAll(/\b(\d{6})\b/g)].map((m) => m[1])
}

const browser = await chromium.launch({
  executablePath: process.env.CHROME_PATH ?? '/usr/bin/google-chrome',
  headless: true,
})
const page = await browser.newPage({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2 })
const problems = []
page.on('pageerror', (e) => problems.push(String(e)))
page.on(
  'console',
  (m) => m.type() === 'error' && !m.text().includes('401') && problems.push(m.text()),
)
page.on('response', (r) => {
  const signedOutCheck = r.status() === 401 && r.url().endsWith('/api/me')
  if (r.url().includes('/api/') && r.status() >= 400 && !signedOutCheck) {
    problems.push(`${r.status()} ${r.request().method()} ${r.url()}`)
  }
})

if (opts.email) {
  await page.goto(opts.base + '/')
  await page.waitForTimeout(1500)
  if (await page.locator('input[type=email]').count()) {
    const before = codesIn().length
    await page.fill('input[type=email]', opts.email)
    await page.click('button[type=submit]')
    let code
    for (let i = 0; i < 20 && !code; i++) {
      await page.waitForTimeout(500)
      code = codesIn().slice(before).pop()
    }
    if (!code) throw new Error('No sign-in code showed up in the log.')
    await page.fill('input[autocomplete="one-time-code"], input[inputmode="numeric"]', code)
    await page.waitForTimeout(2500)
    if (await page.locator('.profile-tile').count()) {
      await page.locator('.profile-tile').first().click()
      await page.waitForTimeout(1500)
    }
  }
}

mkdirSync(opts.out, { recursive: true })
for (const path of paths) {
  await page.goto(opts.base + path)
  await page.waitForTimeout(1500)
  const file = join(opts.out, `${path.replace(/^\//, '').replace(/[^\w-]+/g, '_') || 'home'}.png`)
  await page.screenshot({ path: file, fullPage: true })
  console.log(file)
}

await browser.close()
if (problems.length) {
  console.error('Problems:\n' + problems.map((p) => `  ${p}`).join('\n'))
  process.exit(1)
}
