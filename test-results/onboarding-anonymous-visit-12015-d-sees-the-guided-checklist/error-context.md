# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: onboarding.spec.ts >> anonymous visitor can explore the demo and sees the guided checklist
- Location: tests/Browser/onboarding.spec.ts:15:1

# Error details

```
Error: expect(locator).toBeVisible() failed

Locator:  getByText(/demo\.cookiebanner\.dev/).first()
Expected: visible
Received: hidden
Timeout:  5000ms

Call log:
  - Expect "toBeVisible" getByText(/demo\.cookiebanner\.dev/).first() with timeout 5000ms
  - waiting for getByText(/demo\.cookiebanner\.dev/).first()
    14 × locator resolved to <option value="1">OpenCore Docs & SaaS Demo (demo.cookiebanner.dev)…</option>
       - unexpected value "hidden"

```

```yaml
- banner:
  - img
  - heading "CookieBanner" [level=1]
  - text: MIT Open Core + SaaS
  - paragraph: Configurable cookie consent banners, script blocking & privacy-first analytics
  - combobox:
    - option "OpenCore Docs & SaaS Demo (demo.cookiebanner.dev) — Demo" [selected]
  - button "Sign In":
    - img
    - text: Sign In
  - button "Create account":
    - img
    - text: Create account
- main:
  - region "Get started in three steps":
    - img
    - heading "Get started in three steps" [level=2]
    - paragraph: From zero to a working consent banner for demo.cookiebanner.dev — no credit card, no config files.
    - button "Dismiss checklist":
      - img
    - text: "1"
    - paragraph: Create your workspace
    - paragraph: Email and password only — an agent can also POST /api/v1/register.
    - button "Create account":
      - img
      - text: Create account
    - text: "2"
    - paragraph: Add the site you are building
    - paragraph: Just the domain. We derive the name, copy and category defaults.
    - button "Add my site":
      - img
      - text: Add my site
    - text: "3"
    - paragraph: Paste one script tag
    - paragraph: The banner renders on load and records consent choices for you.
    - paragraph: Embed tag — paste inside <head>
    - button "Copy":
      - img
      - text: Copy
    - text: <script src="http://8080-i3xc011oi7k4d1tr873ef.e2b.app/embed/cb_opencore_demo.js" defer></script>
    - group: Building with an agent? Use the JSON API instead of the browser
    - list:
      - listitem: "Paste this tag in the <head> of demo.cookiebanner.dev: <script src=\"http://8080-i3xc011oi7k4d1tr873ef.e2b.app/embed/cb_opencore_demo.js\" defer></script>"
      - listitem: Reload the page — the consent banner appears for visitors with no saved choice.
      - listitem: "Optional: mark third-party scripts with type=\"text/plain\" data-cookie-category=\"analytics\" so they stay blocked until consent."
      - listitem: "Change copy, colours and categories any time in the studio: http://8080-i3xc011oi7k4d1tr873ef.e2b.app/?site=cb_opencore_demo"
  - button "Configure Banner":
    - img
    - text: Configure Banner
  - button "Consent Analytics (11)":
    - img
    - text: Consent Analytics (11)
  - button "SaaS Embed & Self-Host":
    - img
    - text: SaaS Embed & Self-Host
  - text: Site Name
  - textbox: OpenCore Docs & SaaS Demo
  - text: Domain
  - textbox "example.com": demo.cookiebanner.dev
  - text: Compliance Mode
  - combobox:
    - option "Opt-in (GDPR / ePrivacy)" [selected]
    - option "Opt-out (CCPA / CPRA)"
    - option "Notice Only"
  - text: Position
  - combobox:
    - option "Bottom Left Card"
    - option "Bottom Right Card" [selected]
    - option "Bottom Bar"
    - option "Center Modal"
  - text: Theme
  - combobox:
    - option "Light" [selected]
    - option "Dark"
    - option "Slate"
    - option "Emerald"
  - text: Accent Color
  - textbox: "#059669"
  - textbox: "#059669"
  - text: Banner Heading
  - textbox: Your privacy choices matter
  - text: Banner Message
  - textbox: We use strictly necessary cookies to operate this service and optional analytics cookies to understand aggregate usage. No personal data is sold.
  - text: Accept Label
  - textbox: Accept all
  - text: Reject Label
  - textbox: Reject non-essential
  - text: Customize Label
  - textbox: Customize
  - text: Save Label
  - textbox: Save preferences
  - text: Privacy Policy URL
  - textbox "https://example.com/privacy"
  - text: Consent Expiry (days)
  - spinbutton: "180"
  - checkbox "Show Reject All button" [checked]
  - text: Show Reject All button
  - checkbox "Show Close (dismiss) button" [checked]
  - text: Show Close (dismiss) button
  - checkbox "Respect Global Privacy Control (GPC)" [checked]
  - text: Respect Global Privacy Control (GPC)
  - checkbox "Respect Do Not Track (DNT)" [checked]
  - text: Respect Do Not Track (DNT)
  - checkbox "Auto-block tagged scripts until consent" [checked]
  - text: Auto-block tagged scripts until consent
  - heading "Cookie Categories" [level=3]
  - button "+ Add Category"
  - textbox "Category name": Strictly Necessary
  - textbox "key_slug" [disabled]: necessary
  - checkbox "Default on" [checked] [disabled]
  - text: Default on Required
  - textbox "Describe what cookies in this category do": Essential for security, session integrity, and storing your consent choice.
  - textbox "Category name": Analytics & Telemetry
  - textbox "key_slug": analytics
  - checkbox "Default on"
  - text: Default on
  - button "Remove"
  - textbox "Describe what cookies in this category do": Aggregated pageview and performance measurements to improve site reliability.
  - textbox "Category name": Functional Preferences
  - textbox "key_slug": preferences
  - checkbox "Default on"
  - text: Default on
  - button "Remove"
  - textbox "Describe what cookies in this category do": Remembers interface settings like theme, region, and dismissed notices.
  - textbox "Category name": Marketing & Attribution
  - textbox "key_slug": marketing
  - checkbox "Default on"
  - text: Default on
  - button "Remove"
  - textbox "Describe what cookies in this category do": Measures campaign attribution and limits repetitive ad impressions.
  - paragraph: Editing the live demo sandbox. Saving creates your own hosted site copy.
  - button "Reset"
  - button "Save as My Site"
  - img
  - text: demo.cookiebanner.dev
  - button "Reset banner":
    - img
    - text: Reset banner
  - img
  - text: "OpenCore Docs & SaaS Demo Mode: OPT IN"
  - paragraph: "Interactive preview: click any button below to record a live anonymized consent event to Postgres and watch the Analytics tab update."
  - img
  - heading "Your privacy choices matter" [level=3]
  - button "Dismiss banner":
    - img
  - paragraph:
    - text: We use strictly necessary cookies to operate this service and optional analytics cookies to understand aggregate usage. No personal data is sold.
    - link "Privacy Policy":
      - /url: https://example.com/privacy
  - button "Customize":
    - img
    - text: Customize
  - button "Reject non-essential"
  - button "Accept all"
```

# Test source

```ts
  1  | import { test, expect } from '@playwright/test'
  2  | 
  3  | test.use({
  4  |   launchOptions: {
  5  |     executablePath: process.env.CHROME_PATH || '/usr/bin/google-chrome',
  6  |   },
  7  | })
  8  | 
  9  | const baseUrl = process.env.APP_URL || 'http://127.0.0.1:8080/'
  10 | 
  11 | /**
  12 |  * First-time use must work before an account exists: the demo site renders the
  13 |  * banner preview, the three-step checklist, and a copyable embed tag.
  14 |  */
  15 | test('anonymous visitor can explore the demo and sees the guided checklist', async ({ page }) => {
  16 |   const pageErrors: string[] = []
  17 |   page.on('pageerror', (error) => pageErrors.push(error.message))
  18 | 
  19 |   await page.goto(baseUrl)
  20 | 
  21 |   await expect(page.getByRole('heading', { name: 'CookieBanner' })).toBeVisible()
  22 |   await expect(page.getByRole('heading', { name: 'Get started in three steps' })).toBeVisible()
  23 |   await expect(page.getByRole('button', { name: 'Create account' }).first()).toBeVisible()
> 24 |   await expect(page.getByText(/demo\.cookiebanner\.dev/).first()).toBeVisible()
     |                                                                   ^ Error: expect(locator).toBeVisible() failed
  25 | 
  26 |   // The demo tag is available immediately, without signing up.
  27 |   await expect(page.getByText(/embed\/cb_.*\.js/).first()).toBeVisible()
  28 | 
  29 |   expect(pageErrors, `page errors: ${pageErrors.join('; ')}`).toEqual([])
  30 | })
  31 | 
  32 | /**
  33 |  * The journey an agent (or a builder) takes: land on the studio, open signup,
  34 |  * give an email plus the domain being built, and receive a paste-ready tag.
  35 |  */
  36 | test('signup with a domain produces a ready-to-install banner', async ({ page }) => {
  37 |   const pageErrors: string[] = []
  38 |   page.on('pageerror', (error) => pageErrors.push(error.message))
  39 | 
  40 |   await page.goto(baseUrl)
  41 | 
  42 |   await expect(page.getByRole('heading', { level: 1 })).toBeVisible()
  43 | 
  44 |   await page.getByRole('button', { name: 'Create account' }).first().click()
  45 | 
  46 |   const email = `browser.${Date.now()}@example.com`
  47 |   const dialog = page.getByRole('dialog')
  48 |   await expect(dialog.getByRole('heading', { name: /create your workspace/i })).toBeVisible()
  49 |   await dialog.getByLabel(/^email/i).fill(email)
  50 |   await dialog.getByLabel(/^password/i).fill('browser-test-password')
  51 |   await dialog.getByLabel(/site you are building/i).fill('docs.browser-test.dev')
  52 |   await dialog.getByRole('button', { name: /create workspace/i }).click()
  53 | 
  54 |   // The studio should now be showing the freshly created, owned site.
  55 |   await expect(page.getByText('docs.browser-test.dev').first()).toBeVisible({ timeout: 15_000 })
  56 |   await expect(page.getByText(/embed\/cb_.*\.js/).first()).toBeVisible()
  57 | 
  58 |   // ...and the checklist turns into install instructions for that site.
  59 |   await expect(page.getByRole('heading', { name: /^Install / })).toBeVisible()
  60 |   await expect(page.getByRole('heading', { name: 'Get started in three steps' })).toHaveCount(0)
  61 |   await expect(page.getByRole('link', { name: /API guide/i })).toBeVisible()
  62 |   await expect(page.getByRole('button', { name: 'Sign Out' })).toBeVisible()
  63 | 
  64 |   expect(pageErrors, `page errors: ${pageErrors.join('; ')}`).toEqual([])
  65 | })
  66 | 
  67 | /**
  68 |  * Signing up without naming a site yet must not dead-end: the checklist keeps
  69 |  * the "Add my site" action and creating a site completes the second step.
  70 |  */
  71 | test('signup without a domain continues into adding a site', async ({ page }) => {
  72 |   const pageErrors: string[] = []
  73 |   page.on('pageerror', (error) => pageErrors.push(error.message))
  74 | 
  75 |   await page.goto(baseUrl)
  76 |   await page.getByRole('button', { name: 'Create account' }).first().click()
  77 | 
  78 |   const dialog = page.getByRole('dialog')
  79 |   await dialog.getByLabel(/^email/i).fill(`browser.nosite.${Date.now()}@example.com`)
  80 |   await dialog.getByLabel(/^password/i).fill('browser-test-password')
  81 |   await dialog.getByRole('button', { name: /create workspace/i }).click()
  82 | 
  83 |   await expect(page.getByRole('button', { name: 'Sign Out' })).toBeVisible({ timeout: 15_000 })
  84 |   await expect(page.getByText('Add the site you are building')).toBeVisible()
  85 | 
  86 |   await page.getByRole('button', { name: 'Add my site' }).first().click()
  87 | 
  88 |   const siteDialog = page.getByRole('dialog')
  89 |   await siteDialog.getByLabel(/^domain/i).fill('shop.browser-test.dev')
  90 |   await siteDialog.getByRole('button', { name: /create banner/i }).click()
  91 | 
  92 |   await expect(page.getByText('shop.browser-test.dev').first()).toBeVisible({ timeout: 15_000 })
  93 |   await expect(page.getByRole('heading', { name: /^Install / })).toBeVisible()
  94 | 
  95 |   expect(pageErrors, `page errors: ${pageErrors.join('; ')}`).toEqual([])
  96 | })
  97 | 
```