import { test, expect } from '@playwright/test'

test.use({
  launchOptions: {
    executablePath: process.env.CHROME_PATH,
  },
})

test('home loads with styling and a clean console', async ({ page }) => {
  const consoleErrors: string[] = []
  const pageErrors: string[] = []

  page.on('console', (msg) => {
    if (msg.type() === 'error') {
      consoleErrors.push(msg.text())
    }
  })
  page.on('pageerror', (error) => {
    pageErrors.push(error.message)
  })

  await page.goto(process.env.APP_URL || 'http://127.0.0.1:8080/')

  const heading = page.locator('h1')
  await expect(heading).toBeVisible()

  const styleProof = await page.evaluate(() => {
    const sheets = [...document.styleSheets]
    let ruleCount = 0
    for (const sheet of sheets) {
      try {
        ruleCount += sheet.cssRules.length
      } catch {
        // Cross-origin sheets throw; count them as present but empty.
      }
    }
    const h1 = document.querySelector('h1')
    const fontSize = h1 ? window.getComputedStyle(h1).fontSize : '0px'

    return { ruleCount, fontSize }
  })

  expect(styleProof.ruleCount, 'at least one stylesheet should expose CSS rules').toBeGreaterThan(10)
  expect(styleProof.fontSize).not.toBe('16px')
  expect(consoleErrors, `console errors: ${consoleErrors.join('; ')}`).toEqual([])
  expect(pageErrors, `page errors: ${pageErrors.join('; ')}`).toEqual([])
})

test('the homepage Quickstart is keyboard accessible and copies the registration request', async ({ page, context }) => {
  await context.grantPermissions(['clipboard-read', 'clipboard-write'])
  await page.goto('/')
  const origin = new URL(page.url()).origin

  await page.keyboard.press('Tab')
  await expect(page.getByText('Skip to workspace navigation')).toBeFocused()
  await page.keyboard.press('Tab')
  await expect(page.getByRole('link', { name: 'Agent Quickstart', exact: true })).toBeFocused()
  await page.keyboard.press('Enter')
  await expect(page).toHaveURL(origin + '/#agent-quickstart')

  const quickstart = page.getByRole('region', { name: 'Agent Quickstart' })
  await expect(quickstart).toBeFocused()
  await quickstart.getByRole('button', { name: 'Copy request' }).press('Enter')
  await expect(quickstart.locator('[aria-live=polite]')).toHaveText('Registration request copied.')

  const request = await page.evaluate(() => navigator.clipboard.readText())
  expect(request).toBe(await quickstart.locator('pre').first().innerText())
  expect(request).toContain(origin + '/api/v1/register')
  expect(request).toContain('"email":"agent@example.com","domain":"www.example.com"')
})

test('the embed restores consent before enabling marked scripts on reload', async ({ page }) => {
  const publicKey = 'cb_opencore_demo'
  const fixture = '/embed-browser-fixture'

  // The demo is created by Studio on its first visit.
  await page.goto('/')
  await page.route(`**${fixture}`, (route) => route.fulfill({
    contentType: 'text/html',
    body: `<!doctype html><title>Embed fixture</title>
      <script src="/embed/${publicKey}.js"></script>
      <body>
        <p id="status">Analytics blocked</p>
        <script type="text/plain" data-cookie-category="analytics">
          document.getElementById('status').textContent = 'Analytics enabled'
        </script>
      </body>`,
  }))

  await page.goto(fixture)
  await expect(page.getByText('Analytics blocked')).toBeVisible()

  const consent = page.waitForResponse((response) =>
    response.url().endsWith(`/api/consent/${publicKey}`) && response.status() === 201,
  )
  await page.getByRole('button', { name: 'Accept all', exact: true }).click()
  await consent
  await expect(page.getByText('Analytics enabled')).toBeVisible()

  await page.reload()
  await expect(page.getByText('Analytics enabled')).toBeVisible()
  await expect(page.getByRole('button', { name: 'Accept all', exact: true })).toHaveCount(0)
})
