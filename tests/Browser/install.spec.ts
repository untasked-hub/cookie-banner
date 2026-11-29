import { createServer, type Server } from 'node:http'
import { expect, test, type Page } from '@playwright/test'

test.use({ launchOptions: { executablePath: process.env.CHROME_PATH } })

async function checkFooter(page: Page, labels: string[], stacked: boolean) {
  const accept = page.getByRole('button', { name: labels[0], exact: true })
  const reject = page.getByRole('button', { name: labels[1], exact: true })
  const customize = page.getByRole('button', { name: labels[2], exact: true })
  const footer = page.locator('.cb-decisions')
  await expect(accept).toBeVisible()
  await expect(footer).toHaveCSS('flex-direction', stacked ? 'column' : 'row')
  const [a, r, c, group, message] = await Promise.all(
    [accept, reject, customize, footer, page.locator('#cb-message')].map(locator => locator.boundingBox()),
  )
  expect(a!.width).toBeCloseTo(r!.width)
  expect(a!.y).toBeLessThanOrEqual(r!.y)
  if (stacked) {
    expect(a!.width).toBeCloseTo(group!.width)
    expect(r!.y).toBeGreaterThanOrEqual(a!.y + a!.height)
  } else {
    expect(a!.y).toBe(r!.y)
    expect(r!.x).toBeGreaterThanOrEqual(a!.x + a!.width)
  }
  expect(c!.y).toBeGreaterThanOrEqual(r!.y + r!.height)
  expect(group!.y - (message!.y + message!.height)).toBeCloseTo(16)
  for (const button of [accept, reject, customize]) {
    await expect(button).toHaveCSS('font-size', '14px')
    expect(await button.evaluate(el => {
      const range = document.createRange()
      range.selectNodeContents(el)
      const label = range.getBoundingClientRect()
      const box = el.getBoundingClientRect()
      return label.width > 0 && label.left >= box.left && label.right <= box.right
        && label.top >= box.top && label.bottom <= box.bottom
        && box.left >= 0 && box.right <= innerWidth && box.top >= 0 && box.bottom <= innerHeight
    })).toBe(true)
  }
  await expect(accept).toHaveCSS('font-weight', await reject.evaluate(el => getComputedStyle(el).fontWeight))
  await expect(accept).toHaveCSS('background-color', await reject.evaluate(el => getComputedStyle(el).backgroundColor))
  await expect(customize.locator('svg')).toHaveCount(0)
}

let fixtureServer: Server | undefined

test.afterEach(async () => {
  if (fixtureServer) {
    fixtureServer.closeAllConnections()
    await new Promise<void>(resolve => fixtureServer!.close(() => resolve()))
    fixtureServer = undefined
  }
})

test('default and pinned embeds load published changes and fit English and French labels', async ({ page, context }) => {
  await page.goto('/')
  await page.getByRole('button', { name: 'Set up my site' }).click()
  const setup = page.getByRole('dialog', { name: 'Add a site' })
  await setup.getByLabel(/^Domain/).fill('install-fixture.example.test')
  await setup.getByRole('button', { name: /create banner/i }).click()
  await expect(page.getByLabel('Active site').locator('option:checked')).toContainText('install-fixture.example.test')

  const openInstall = async () => {
    await page.getByRole('button', { name: 'Install', exact: true }).click()
    await page.getByText('Installation checklist', { exact: true }).click()
    const advanced = page.getByText('Advanced installation options', { exact: true })
    await expect(page.getByRole('button', { name: 'Copy integrity-pinned tag' })).toBeHidden()
    await advanced.click()
    await expect(page.getByText(/replace the entire pinned tag/)).toBeVisible()
    return {
      standard: await page.getByRole('button', { name: 'Copy embed tag' }).locator('../..').locator('pre').first().innerText(),
      pinned: await advanced.locator('..').locator('pre').innerText(),
    }
  }

  const before = await openInstall()
  expect(before.standard).not.toContain('integrity=')
  expect(before.pinned).toMatch(/integrity="sha384-[^"]+" crossorigin="anonymous"/)
  await page.getByText('Embed and self-host instructions', { exact: true }).click()
  await expect(page.getByRole('button', { name: 'Copy tag' }).locator('../..').locator('pre').first()).toHaveText(before.standard)

  const host = await context.newPage()
  let pinnedTag = before.pinned
  const server = createServer((request, response) => {
    const tag = request.url === '/install-fixture?pinned' ? pinnedTag : before.standard
    response.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' })
    response.end(`<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">${tag}</head><body>Install fixture</body></html>`)
  })
  fixtureServer = server
  await new Promise<void>(resolve => server.listen(0, '127.0.0.1', resolve))
  const address = server.address()
  if (address === null || typeof address === 'string') throw new Error('Missing fixture server port')
  const fixture = `http://127.0.0.1:${address.port}/install-fixture`

  const english = ['Accept all', 'Reject optional', 'Customize preferences']
  await host.goto(fixture + '?pinned')
  await expect(host.getByRole('button', { name: english[0], exact: true })).toBeVisible()
  const originalHeading = await host.locator('#cb-heading').innerText()
  for (const width of [320, 375, 800]) {
    await host.setViewportSize({ width, height: 640 })
    await host.goto(fixture)
    await expect(host.locator('#cb-heading')).toHaveText(originalHeading)
    await checkFooter(host, english, width < 400)
  }

  const french = ['Tout accepter', 'Refuser les cookies facultatifs', 'Personnaliser les préférences']
  await page.getByRole('button', { name: 'Configure', exact: true }).click()
  await page.getByLabel('Banner Heading').fill('Vos choix de confidentialité')
  await page.getByLabel('Accept Label').fill(french[0])
  await page.getByLabel('Reject Label').fill(french[1])
  await page.getByLabel('Customize Label').fill(french[2])
  await page.getByRole('button', { name: 'Save Configuration' }).click()
  await expect(page.getByText('Banner settings saved.')).toBeVisible()
  const after = await openInstall()
  expect(after.standard).toBe(before.standard)
  expect(after.pinned).not.toBe(before.pinned)

  const integrityError = host.waitForEvent('console', {
    predicate: msg => msg.type() === 'error' && /integrity/i.test(msg.text()),
  })
  await host.goto(fixture + '?pinned')
  await integrityError
  await expect(host.locator('#cb-heading')).toHaveCount(0)

  pinnedTag = after.pinned
  for (const width of [320, 375]) {
    await host.setViewportSize({ width, height: 640 })
    for (const url of [fixture, fixture + '?pinned']) {
      await host.goto(url)
      await expect(host.locator('#cb-heading')).toHaveText('Vos choix de confidentialité')
      await checkFooter(host, french, true)
    }
  }
})
