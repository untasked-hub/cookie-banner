# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: onboarding.spec.ts >> signup with a domain produces a ready-to-install banner
- Location: tests/Browser/onboarding.spec.ts:36:1

# Error details

```
Test timeout of 30000ms exceeded.
```

```
Error: locator.fill: Test timeout of 30000ms exceeded.
Call log:
  - waiting for getByRole('dialog').getByLabel(/^email/i)

```

# Page snapshot

```yaml
- generic [ref=e3]:
  - banner [ref=e4]:
    - generic [ref=e5]:
      - generic [ref=e10]:
        - generic [ref=e11]:
          - heading "CookieBanner" [level=1] [ref=e12]
          - generic [ref=e13]: MIT Open Core + SaaS
        - paragraph [ref=e14]: Configurable cookie consent banners, script blocking & privacy-first analytics
      - generic [ref=e15]:
        - combobox [ref=e16]:
          - option "OpenCore Docs & SaaS Demo (demo.cookiebanner.dev) — Demo" [selected]
        - button "Sign In" [ref=e17]
        - button "Create account" [active] [ref=e21]
  - main [ref=e25]:
    - region [ref=e26]:
      - generic [ref=e27]:
        - generic [ref=e35]:
          - heading "Get started in three steps" [level=2] [ref=e36]
          - paragraph [ref=e37]: From zero to a working consent banner for demo.cookiebanner.dev — no credit card, no config files.
        - button "Dismiss checklist" [ref=e38]
      - generic [ref=e42]:
        - generic [ref=e43]:
          - generic [ref=e44]:
            - generic [ref=e45]: "1"
            - paragraph [ref=e46]: Create your workspace
          - paragraph [ref=e47]: Email and password only — an agent can also POST /api/v1/register.
          - button "Create account" [ref=e48]
        - generic [ref=e52]:
          - generic [ref=e53]:
            - generic [ref=e54]: "2"
            - paragraph [ref=e55]: Add the site you are building
          - paragraph [ref=e56]: Just the domain. We derive the name, copy and category defaults.
          - button "Add my site" [ref=e57]
        - generic [ref=e61]:
          - generic [ref=e62]:
            - generic [ref=e63]: "3"
            - paragraph [ref=e64]: Paste one script tag
          - paragraph [ref=e65]: The banner renders on load and records consent choices for you.
      - generic [ref=e66]:
        - generic [ref=e67]:
          - paragraph [ref=e68]: Embed tag — paste inside <head>
          - button "Copy" [ref=e69]
        - generic [ref=e73]: <script src="http://8080-i3xc011oi7k4d1tr873ef.e2b.app/embed/cb_opencore_demo.js" defer></script>
        - group [ref=e74]:
          - generic "Building with an agent? Use the JSON API instead of the browser" [ref=e75] [cursor=pointer]
        - list [ref=e76]:
          - listitem [ref=e77]: "Paste this tag in the <head> of demo.cookiebanner.dev: <script src=\"http://8080-i3xc011oi7k4d1tr873ef.e2b.app/embed/cb_opencore_demo.js\" defer></script>"
          - listitem [ref=e78]: Reload the page — the consent banner appears for visitors with no saved choice.
          - listitem [ref=e79]: "Optional: mark third-party scripts with type=\"text/plain\" data-cookie-category=\"analytics\" so they stay blocked until consent."
          - listitem [ref=e80]: "Change copy, colours and categories any time in the studio: http://8080-i3xc011oi7k4d1tr873ef.e2b.app/?site=cb_opencore_demo"
    - generic [ref=e81]:
      - generic [ref=e82]:
        - generic [ref=e83]:
          - button "Configure Banner" [ref=e84]
          - button "Consent Analytics (11)" [ref=e86]
          - button "SaaS Embed & Self-Host" [ref=e89]
        - generic [ref=e95]:
          - generic [ref=e96]:
            - generic [ref=e97]:
              - generic [ref=e98]: Site Name
              - textbox [ref=e99]: OpenCore Docs & SaaS Demo
            - generic [ref=e100]:
              - generic [ref=e101]: Domain
              - textbox "example.com" [ref=e102]: demo.cookiebanner.dev
          - generic [ref=e103]:
            - generic [ref=e104]:
              - generic [ref=e105]: Compliance Mode
              - combobox [ref=e106]:
                - option "Opt-in (GDPR / ePrivacy)" [selected]
                - option "Opt-out (CCPA / CPRA)"
                - option "Notice Only"
            - generic [ref=e107]:
              - generic [ref=e108]: Position
              - combobox [ref=e109]:
                - option "Bottom Left Card"
                - option "Bottom Right Card" [selected]
                - option "Bottom Bar"
                - option "Center Modal"
            - generic [ref=e110]:
              - generic [ref=e111]: Theme
              - combobox [ref=e112]:
                - option "Light" [selected]
                - option "Dark"
                - option "Slate"
                - option "Emerald"
            - generic [ref=e113]:
              - generic [ref=e114]: Accent Color
              - generic [ref=e115]:
                - textbox [ref=e116] [cursor=pointer]: "#059669"
                - textbox [ref=e117]: "#059669"
          - generic [ref=e118]:
            - generic [ref=e119]:
              - generic [ref=e120]: Banner Heading
              - textbox [ref=e121]: Your privacy choices matter
            - generic [ref=e122]:
              - generic [ref=e123]: Banner Message
              - textbox [ref=e124]: We use strictly necessary cookies to operate this service and optional analytics cookies to understand aggregate usage. No personal data is sold.
            - generic [ref=e125]:
              - generic [ref=e126]:
                - generic [ref=e127]: Accept Label
                - textbox [ref=e128]: Accept all
              - generic [ref=e129]:
                - generic [ref=e130]: Reject Label
                - textbox [ref=e131]: Reject non-essential
              - generic [ref=e132]:
                - generic [ref=e133]: Customize Label
                - textbox [ref=e134]: Customize
              - generic [ref=e135]:
                - generic [ref=e136]: Save Label
                - textbox [ref=e137]: Save preferences
          - generic [ref=e138]:
            - generic [ref=e139]:
              - generic [ref=e140]: Privacy Policy URL
              - textbox "https://example.com/privacy" [ref=e141]
            - generic [ref=e142]:
              - generic [ref=e143]: Consent Expiry (days)
              - spinbutton [ref=e144]: "180"
          - generic [ref=e145]:
            - generic [ref=e146] [cursor=pointer]:
              - checkbox "Show Reject All button" [checked] [ref=e147]
              - text: Show Reject All button
            - generic [ref=e148] [cursor=pointer]:
              - checkbox "Show Close (dismiss) button" [checked] [ref=e149]
              - text: Show Close (dismiss) button
            - generic [ref=e150] [cursor=pointer]:
              - checkbox "Respect Global Privacy Control (GPC)" [checked] [ref=e151]
              - text: Respect Global Privacy Control (GPC)
            - generic [ref=e152] [cursor=pointer]:
              - checkbox "Respect Do Not Track (DNT)" [checked] [ref=e153]
              - text: Respect Do Not Track (DNT)
            - generic [ref=e154] [cursor=pointer]:
              - checkbox "Auto-block tagged scripts until consent" [checked] [ref=e155]
              - text: Auto-block tagged scripts until consent
          - generic [ref=e156]:
            - generic [ref=e157]:
              - heading "Cookie Categories" [level=3] [ref=e158]
              - button "+ Add Category" [ref=e159]
            - generic [ref=e160]:
              - generic [ref=e161]:
                - generic [ref=e162]:
                  - textbox "Category name" [ref=e163]: Strictly Necessary
                  - textbox "key_slug" [disabled] [ref=e164]: necessary
                  - generic [ref=e165]:
                    - generic [ref=e166]:
                      - checkbox "Default on" [checked] [disabled] [ref=e167]
                      - text: Default on
                    - generic [ref=e168]: Required
                - textbox "Describe what cookies in this category do" [ref=e169]: Essential for security, session integrity, and storing your consent choice.
              - generic [ref=e170]:
                - generic [ref=e171]:
                  - textbox "Category name" [ref=e172]: Analytics & Telemetry
                  - textbox "key_slug" [ref=e173]: analytics
                  - generic [ref=e174]:
                    - generic [ref=e175]:
                      - checkbox "Default on" [ref=e176]
                      - text: Default on
                    - button "Remove" [ref=e177]
                - textbox "Describe what cookies in this category do" [ref=e178]: Aggregated pageview and performance measurements to improve site reliability.
              - generic [ref=e179]:
                - generic [ref=e180]:
                  - textbox "Category name" [ref=e181]: Functional Preferences
                  - textbox "key_slug" [ref=e182]: preferences
                  - generic [ref=e183]:
                    - generic [ref=e184]:
                      - checkbox "Default on" [ref=e185]
                      - text: Default on
                    - button "Remove" [ref=e186]
                - textbox "Describe what cookies in this category do" [ref=e187]: Remembers interface settings like theme, region, and dismissed notices.
              - generic [ref=e188]:
                - generic [ref=e189]:
                  - textbox "Category name" [ref=e190]: Marketing & Attribution
                  - textbox "key_slug" [ref=e191]: marketing
                  - generic [ref=e192]:
                    - generic [ref=e193]:
                      - checkbox "Default on" [ref=e194]
                      - text: Default on
                    - button "Remove" [ref=e195]
                - textbox "Describe what cookies in this category do" [ref=e196]: Measures campaign attribution and limits repetitive ad impressions.
          - generic [ref=e197]:
            - paragraph [ref=e198]: Editing the live demo sandbox. Saving creates your own hosted site copy.
            - generic [ref=e199]:
              - button "Reset" [ref=e200]
              - button "Save as My Site" [ref=e201]
      - generic [ref=e203]:
        - generic [ref=e204]:
          - generic [ref=e205]: demo.cookiebanner.dev
          - button "Reset banner" [ref=e214]
        - generic [ref=e218]:
          - generic [ref=e219]:
            - generic [ref=e220]:
              - generic [ref=e221]: OpenCore Docs & SaaS Demo
              - generic [ref=e226]: "Mode: OPT IN"
            - paragraph [ref=e238]: "Interactive preview: click any button below to record a live anonymized consent event to Postgres and watch the Analytics tab update."
          - generic [ref=e239]:
            - generic [ref=e240]:
              - heading "Your privacy choices matter" [level=3] [ref=e244]
              - button "Dismiss banner" [ref=e245]
            - paragraph [ref=e249]:
              - text: We use strictly necessary cookies to operate this service and optional analytics cookies to understand aggregate usage. No personal data is sold.
              - link "Privacy Policy" [ref=e250] [cursor=pointer]:
                - /url: https://example.com/privacy
            - generic [ref=e251]:
              - button "Customize" [ref=e252]
              - button "Reject non-essential" [ref=e254]
              - button "Accept all" [ref=e255]
  - dialog [ref=e257]:
    - generic [ref=e258]:
      - heading "Create your workspace" [level=2] [ref=e259]
      - button [ref=e260]
    - paragraph [ref=e264]: Email and password is all we need. Add your domain now and the embed tag is ready immediately.
    - generic [ref=e265]:
      - generic [ref=e266]:
        - generic [ref=e267]: Email *
        - textbox "Email *" [ref=e268]:
          - /placeholder: you@example.com
      - generic [ref=e269]:
        - generic [ref=e270]: Password *
        - textbox "Password *" [ref=e271]:
          - /placeholder: At least 8 characters
      - generic [ref=e272]:
        - generic [ref=e273]: Site you are building (optional)
        - textbox "Site you are building (optional)" [ref=e275]:
          - /placeholder: docs.acme.io
        - paragraph [ref=e276]: We create a ready banner with sensible GDPR defaults for it. Leave blank to add sites later.
      - generic [ref=e277]:
        - generic [ref=e278]: Display name (optional)
        - textbox "Display name (optional)" [ref=e279]:
          - /placeholder: Acme Docs
      - button "Create workspace & banner" [ref=e280]
    - generic [ref=e281]:
      - text: Already have an account?
      - button "Sign in" [ref=e282]
    - paragraph [ref=e283]:
      - text: Automating this? Skip the browser entirely with the
      - link "JSON API" [ref=e284] [cursor=pointer]:
        - /url: /api/v1
      - text: —
      - code [ref=e285]: POST /api/v1/register
      - text: with an email and a domain returns a token and a finished script tag.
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
  24 |   await expect(page.getByText(/demo\.cookiebanner\.dev/).first()).toBeVisible()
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
> 49 |   await dialog.getByLabel(/^email/i).fill(email)
     |                                      ^ Error: locator.fill: Test timeout of 30000ms exceeded.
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