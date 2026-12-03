// Creates one Stage-1 incident through the app's own New incident form (Zean approved, Dec 3, 2026),
// so screen 20 has a record to open. Prints the new incident id.
//   set CLINIQ_CAPTURE_PASSWORD_STAFF=...   node prepare-stage1.mjs
import { chromium } from 'playwright'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { fileURLToPath } from 'node:url'

const here = dirname(fileURLToPath(import.meta.url))
const config = JSON.parse(readFileSync(join(here, 'config.json'), 'utf8'))
const browser = await chromium.launch()
const ctx = await browser.newContext({ viewport: { width: 1536, height: 960 }, locale: 'en-PH', timezoneId: 'Asia/Manila' })
await ctx.clock.setSystemTime(new Date(config.clock))
const page = await ctx.newPage()
page.on('response', (r) => { if (r.url().startsWith(config.apiUrl) && r.status() >= 400) console.log('API', r.status(), r.url()) })
await page.goto(`${config.baseUrl}/login`)
await page.locator('input[autocomplete="username"]').fill(config.users.staff)
await page.locator('input[autocomplete="current-password"]').fill(process.env.CLINIQ_CAPTURE_PASSWORD_STAFF)
await page.getByRole('button', { name: /sign in/i }).click()
await page.waitForURL((u) => !u.pathname.startsWith('/login'), { timeout: 20000 })
// The student's own "Record an incident" link (the top bar search is also a combobox).
await page.goto(`${config.baseUrl}/students/${config.ids.student}`)
await page.getByRole('link', { name: 'Record an incident' }).or(page.getByRole('button', { name: 'Record an incident' })).first().click()
await page.waitForURL(/incidents\/new/, { timeout: 15000 })
await page.waitForTimeout(2000)
const symptom = page.locator('main button[aria-haspopup="listbox"]').filter({ hasText: /select/i }).first()
await symptom.focus()
await page.keyboard.press('Enter')
await page.getByRole('option').first().waitFor({ timeout: 15000 })
const fall = page.getByRole('option', { name: /fall/i }).first()
await ((await fall.count()) ? fall : page.getByRole('option').first()).dispatchEvent('click')
await page.waitForTimeout(1000)
await page.getByRole('button', { name: 'Save Stage 1' }).click()
await page.waitForTimeout(4000)
console.log('url after save:', page.url())
await browser.close()
