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

  const response = await page.goto(process.env.APP_URL || 'http://127.0.0.1:8080/')
  expect(response?.status()).toBe(200)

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

for (const width of [1700, 375]) {
  test(`the Studio footer paints edge to edge at ${width}px`, async ({ page }) => {
    await page.setViewportSize({ width, height: 850 })
    await page.goto('/')

    const footer = page.getByRole('contentinfo')
    const links = footer.getByRole('navigation', { name: 'Studio resources' }).getByRole('link')
    await expect(links).toHaveCount(3)
    const workspace = await page.getByRole('navigation', { name: 'Workspace' }).boundingBox()
    const [first, second, third] = await Promise.all(
      (await links.all()).map(link => link.boundingBox()),
    )
    expect(first!.x).toBeCloseTo(workspace!.x)
    for (const link of [first!, second!, third!]) {
      expect(link.x + link.width).toBeLessThanOrEqual(workspace!.x + workspace!.width)
    }
    if (width === 375) {
      expect(third!.y).toBeGreaterThan(first!.y)
    } else {
      expect(third!.y).toBeCloseTo(first!.y)
    }

    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(width)
    const screenshot = await footer.screenshot({ scale: 'css' })
    const paint = await page.evaluate(async (base64) => {
      const image = new Image()
      image.src = `data:image/png;base64,${base64}`
      await image.decode()
      const canvas = document.createElement('canvas')
      canvas.width = image.width
      canvas.height = image.height
      const context = canvas.getContext('2d')!
      context.drawImage(image, 0, 0)
      // Sample a full row in the padding above the links.
      const pixels = context.getImageData(0, 8, image.width, 1).data
      const colors = new Set<string>()
      for (let offset = 0; offset < pixels.length; offset += 4) {
        colors.add(pixels.slice(offset, offset + 4).join(','))
      }
      return { width: image.width, colors: [...colors] }
    }, screenshot.toString('base64'))
    expect(paint).toEqual({ width, colors: ['229,236,231,255'] })
  })
}

test('the footer Quickstart link is keyboard accessible and copies the registration request', async ({ page, context }) => {
  await context.grantPermissions(['clipboard-read', 'clipboard-write'])
  await page.goto('/')
  const origin = new URL(page.url()).origin

  const link = page.getByRole('contentinfo').getByRole('link', { name: 'Agent Quickstart', exact: true })
  await link.focus()
  await expect(link).toBeFocused()
  await page.keyboard.press('Enter')
  await expect(page).toHaveURL(origin + '/docs/agent-quickstart')

  const quickstart = page.getByRole('region', { name: 'Agent Quickstart' })
  await quickstart.getByRole('button', { name: 'Copy request' }).press('Enter')
  await expect(quickstart.locator('[aria-live=polite]')).toHaveText('Registration request copied.')

  const request = await page.evaluate(() => navigator.clipboard.readText())
  expect(request).toBe(await quickstart.locator('pre').first().innerText())
  expect(request).toContain(origin + '/api/v1/register')
  expect(request).toContain('"email":"agent@example.com","domain":"www.example.com"')
})

test('public docs load directly and from the footer on mobile', async ({ page }) => {
  await page.setViewportSize({ width: 375, height: 812 })
  await page.goto('/')
  const footer = page.getByRole('contentinfo')
  await expect(footer.getByRole('link', { name: 'Open-source repository on GitHub' }))
    .toHaveAttribute('href', 'https://github.com/untasked-hub/cookie-banner')
  await expect(page.getByRole('region', { name: 'Agent Quickstart' })).toHaveCount(0)

  for (const [title, path] of [
    ['API Reference', '/docs/api'],
    ['Agent Quickstart', '/docs/agent-quickstart'],
  ]) {
    await footer.getByRole('link', { name: title, exact: true }).click()
    await expect(page).toHaveURL(new RegExp(path + '$'))
    await expect(page.getByRole('heading', { level: 1, name: title })).toBeVisible()

    expect((await page.goto(path))?.status()).toBe(200)
    await expect(page.getByRole('heading', { level: 1, name: title })).toBeVisible()
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(375)
  }

  const machineDocs = await page.request.get('/api/v1')
  expect(machineDocs.ok()).toBe(true)
  expect(await machineDocs.json()).toMatchObject({ service: 'CookieBanner Studio API', version: 'v1' })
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

test('the homepage demo blocks a real tagged script and can be reset', async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 900 })
  await page.goto('/')

  await page.getByRole('button', { name: 'Set up my site' }).click()
  const setup = page.getByRole('dialog', { name: 'Add a site' })
  await expect(setup.getByLabel(/^Domain/)).toBeFocused()
  await setup.getByRole('button', { name: 'Close dialog' }).click()

  await expect(page.getByLabel('Banner Heading')).toBeVisible()
  await expect(page.getByLabel('Theme', { exact: true })).toBeVisible()
  await expect(page.getByLabel('Consent log retention (days)')).toBeHidden()
  await page.getByText('Advanced settings', { exact: true }).click()
  await expect(page.getByLabel('Consent log retention (days)')).toBeVisible()
  await expect(page.getByLabel(/Global Privacy Control/)).toBeVisible()
  await expect(page.getByLabel(/Do Not Track/)).toBeVisible()

  const preview = page.locator('main iframe[title="Cookie banner preview"]')
  const frame = preview.contentFrame()
  const tagged = frame.locator('script[type="text/plain"][data-cookie-category="analytics"]')
  const status = frame.getByRole('status')
  const reset = page.getByRole('main').getByRole('button', { name: 'Reset banner' })
  const accept = frame.locator('#cb-accept')
  const reject = frame.locator('#cb-reject')

  await expect(status).toHaveText('Analytics blocked')
  await expect(accept).toBeVisible()
  await expect(frame.locator('.cb-decisions')).toHaveCSS('flex-direction', 'row')
  await preview.evaluate(el => { el.style.width = '320px' })
  await expect(frame.locator('.cb-decisions')).toHaveCSS('flex-direction', 'column')
  await reject.click()
  await expect(reject).toHaveCount(0)
  await expect(status).toHaveText('Analytics blocked')
  expect(await tagged.getAttribute('data-cb-loaded')).toBeNull()

  await reset.click()
  await expect(status).toHaveText('Analytics blocked')
  await accept.click()
  await expect(tagged).toHaveAttribute('data-cb-loaded', '1')
  await expect(status).toHaveText('Analytics loaded')
  await reset.click()
  await expect(accept).toBeVisible()
  await expect(status).toHaveText('Analytics blocked')
  expect(await tagged.getAttribute('data-cb-loaded')).toBeNull()
})
