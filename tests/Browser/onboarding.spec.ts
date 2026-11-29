import { test, expect, type Page } from '@playwright/test'

test.use({
  launchOptions: {
    executablePath: process.env.CHROME_PATH,
  },
})

const baseUrl = process.env.APP_URL || 'http://127.0.0.1:8080/'

async function openChecklist(page: Page) {
  await page.getByRole('button', { name: 'Install', exact: true }).click()
  const summary = page.getByText('Installation checklist', { exact: true })
  if (await summary.locator('..').getAttribute('open') === null) await summary.click()
}

/**
 * First-time use must work before an account exists: the demo site renders the
 * banner preview, the three-step checklist, and a copyable embed tag.
 */
test('anonymous visitor can explore the demo and sees the guided checklist', async ({ page }) => {
  const pageErrors: string[] = []
  page.on('pageerror', (error) => pageErrors.push(error.message))

  await page.goto(baseUrl)

  await openChecklist(page)
  await expect(page.getByRole('heading', { name: 'CookieBanner Studio' })).toBeVisible()
  await expect(page.getByRole('heading', { name: 'Get started in three steps' })).toBeVisible()
  await expect(page.getByRole('button', { name: 'Create account' }).first()).toBeVisible()
  await expect(page.getByText(/From zero to a working consent banner for demo\.cookiebanner\.dev/)).toBeVisible()

  // The demo tag is available immediately, without signing up.
  await expect(page.getByText(/embed\/cb_.*\.js/).first()).toBeVisible()

  expect(pageErrors, `page errors: ${pageErrors.join('; ')}`).toEqual([])
})

/**
 * The journey an agent (or a builder) takes: land on the studio, open signup,
 * give an email plus the domain being built, and receive a paste-ready tag.
 */
test('signup with a domain produces a ready-to-install banner', async ({ page }) => {
  const pageErrors: string[] = []
  page.on('pageerror', (error) => pageErrors.push(error.message))

  await page.goto(baseUrl)

  await expect(page.getByRole('heading', { level: 1 })).toBeVisible()

  await page.getByRole('button', { name: 'Create account' }).first().click()

  const email = `browser.${Date.now()}@example.com`
  const dialog = page.getByRole('dialog')
  await expect(dialog.getByRole('heading', { name: /create your workspace/i })).toBeVisible()
  await dialog.getByLabel(/^email/i).fill(email)
  await dialog.getByLabel(/^password/i).fill('browser-test-password')
  await dialog.getByLabel(/site you are building/i).fill('docs.browser-test.dev')
  await dialog.getByRole('button', { name: /create workspace/i }).click()

  await expect(page.getByRole('button', { name: 'Sign Out' })).toBeVisible()
  await openChecklist(page)
  // The studio should now be showing the freshly created, owned site.
  await expect(page.getByRole('main').getByText('docs.browser-test.dev').first()).toBeVisible({ timeout: 15_000 })
  await expect(page.getByText(/embed\/cb_.*\.js/).first()).toBeVisible()

  // ...and the checklist turns into install instructions for that site.
  await expect(page.getByRole('heading', { name: 'Install Docs' })).toBeVisible()
  await expect(page.getByRole('heading', { name: 'Get started in three steps' })).toHaveCount(0)
  const checklist = page.getByRole('main')
  await expect(checklist.getByRole('link', { name: 'Agent Quickstart' })).toHaveAttribute('href', '/docs/agent-quickstart')
  await expect(checklist.getByRole('link', { name: 'API Reference' })).toHaveAttribute('href', '/docs/api')
  await expect(page.getByRole('button', { name: 'Sign Out' })).toBeVisible()

  expect(pageErrors, `page errors: ${pageErrors.join('; ')}`).toEqual([])
})

/**
 * Signing up without naming a site yet must not dead-end: the checklist keeps
 * the "Add my site" action and creating a site completes the second step.
 */
test('signup without a domain continues into adding a site', async ({ page }) => {
  const pageErrors: string[] = []
  page.on('pageerror', (error) => pageErrors.push(error.message))

  await page.goto(baseUrl)
  await page.getByRole('button', { name: 'Create account' }).first().click()

  const dialog = page.getByRole('dialog')
  await dialog.getByLabel(/^email/i).fill(`browser.nosite.${Date.now()}@example.com`)
  await dialog.getByLabel(/^password/i).fill('browser-test-password')
  await dialog.getByRole('button', { name: /create workspace/i }).click()

  await expect(page.getByRole('button', { name: 'Sign Out' })).toBeVisible({ timeout: 15_000 })
  await openChecklist(page)
  await expect(page.getByText('Add the site you are building', { exact: true })).toBeVisible()

  await page.getByRole('button', { name: 'Add my site' }).first().click()

  const siteDialog = page.getByRole('dialog')
  await siteDialog.getByLabel(/^domain/i).fill('shop.browser-test.dev')
  await siteDialog.getByRole('button', { name: /create banner/i }).click()

  await expect(page.getByLabel('Active site').locator('option:checked')).toContainText('shop.browser-test.dev')
  await openChecklist(page)
  await expect(page.getByRole('main').getByText('shop.browser-test.dev').first()).toBeVisible({ timeout: 15_000 })
  await expect(page.getByRole('heading', { name: 'Install Shop' })).toBeVisible()

  const selector = page.getByLabel('Active site')
  const siteKey = await selector.inputValue()
  await selector.selectOption({ label: 'OpenCore Docs & SaaS Demo (demo.cookiebanner.dev) — Demo' })
  await expect(page.getByLabel('Site Name', { exact: true })).toHaveValue('OpenCore Docs & SaaS Demo')
  await openChecklist(page)
  await expect(page.getByRole('heading', { name: 'Get started in three steps' })).toBeVisible()
  await selector.selectOption(siteKey)
  await expect(page.getByLabel('Site Name', { exact: true })).toHaveValue('Shop')
  await openChecklist(page)
  await expect(page.getByRole('heading', { name: 'Install Shop' })).toBeVisible()

  expect(pageErrors, `page errors: ${pageErrors.join('; ')}`).toEqual([])
})

test('signup dialog fits a narrow screen and returns keyboard focus on Escape', async ({ page }) => {
  await page.setViewportSize({ width: 360, height: 640 })
  await page.goto(baseUrl)
  const trigger = page.getByRole('button', { name: 'Create account' }).first()
  await trigger.focus()
  await page.keyboard.press('Enter')

  const dialog = page.getByRole('dialog')
  await expect(dialog.getByLabel(/^email/i)).toBeFocused()
  const bounds = await dialog.boundingBox()
  expect(bounds).not.toBeNull()
  expect(bounds!.x).toBeGreaterThanOrEqual(0)
  expect(bounds!.x + bounds!.width).toBeLessThanOrEqual(360)
  await dialog.getByRole('button', { name: 'Close dialog' }).focus()
  await page.keyboard.press('Shift+Tab')
  await page.keyboard.press('Tab')
  await expect(dialog.getByRole('button', { name: 'Close dialog' })).toBeFocused()

  await page.keyboard.press('Escape')
  await expect(dialog).toHaveCount(0)
  await expect(trigger).toBeFocused()
})
