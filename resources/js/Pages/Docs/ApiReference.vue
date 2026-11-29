<script setup lang="ts">
import DocsLayout from '../../Components/DocsLayout.vue'

const workspaceEndpoints = [
  ['GET', '/api/v1', 'Public', 'No inputs. Returns machine-readable API documentation (200).'],
  ['POST', '/api/v1/register', 'Public', 'Requires a unique email (up to 160 characters). Optional name (2–80 characters), password (at least 8 characters, up to 72 bytes, no NUL bytes), and domain (3–255 characters, hostname or HTTP(S) URL). Returns workspace and token (201). If the password is omitted, the response includes the generated password. If domain is supplied, the response also includes site and install details.'],
  ['POST', '/api/v1/token', 'Public', 'Requires email and password. Returns workspace and a new token (200).'],
  ['GET', '/api/v1/me', 'Workspace', 'No inputs. Returns workspace details and site summaries (200).'],
  ['POST', '/api/v1/token/rotate', 'Workspace', 'No body. Returns a new token (200).'],
]

const siteEndpoints = [
  ['GET', '/api/v1/sites', 'Lists the workspace’s sites (200).'],
  ['POST', '/api/v1/sites', 'Requires domain (3–255 characters, hostname or HTTP(S) URL). Optional name (2–120 characters) and compliance_mode (opt_in, opt_out, or notice_only). Returns site, install details, and next_steps (201).'],
  ['GET', '/api/v1/sites/{public_key}', 'Returns site details with config and install information (200).'],
  ['PATCH', '/api/v1/sites/{public_key}', 'Accepts the optional settings below. Returns the updated site with config, install information, and a note (200).'],
  ['DELETE', '/api/v1/sites/{public_key}', 'Deletes the site and returns its public key in deleted (200).'],
  ['POST', '/api/v1/sites/{public_key}/verify', 'Checks for the embed on the configured domain. No body. Returns site and verification (200), including when the check reports a failed installation.'],
  ['GET', '/api/v1/sites/{public_key}/verification', 'Returns the stored verification status and details (200).'],
  ['GET', '/api/v1/sites/{public_key}/analytics', 'Optional days query parameter (default 14, clamped to 1–90). Returns public_key and analytics, including totals, rates, and daily counts (200).'],
  ['GET', '/api/v1/sites/{public_key}/snapshots', 'Optional page query parameter. Returns a paginated data array of published snapshots, newest version first, 50 per page (200).'],
  ['GET', '/api/v1/sites/{public_key}/snapshots/{snapshot}', 'Requires the numeric snapshot ID from the list. Returns snapshot, including its stored banner config (200).'],
  ['GET', '/api/v1/sites/{public_key}/events', 'Exports up to 5,000 events, newest first (200). Optional query parameters are format (json by default, or csv for an attachment), days (default 90, clamped to 1–365), action (see consent actions below), and consent_version (integer). Invalid filters use the defaults. JSON contains schema, metadata.filters, and events.'],
]

const registrationRequest = [
  "POST /api/v1/register",
  "Content-Type: application/json",
  "",
  '{"email":"agent@example.com","domain":"www.example.com"}',
].join('\n')

const registrationResponse = JSON.stringify({
  ok: true,
  workspace: { id: 42, name: 'Agent', email: 'agent@example.com' },
  token: 'WORKSPACE_TOKEN',
  password: 'GENERATED_PASSWORD',
  site: { public_key: 'EXAMPLE_PUBLIC_KEY', name: 'Example', domain: 'www.example.com' },
  install: {
    script_tag: '<script src="https://studio.example.com/embed/EXAMPLE_PUBLIC_KEY.js?v=2" defer><' + '/script>',
  },
}, null, 2)

const updateRequest = [
  "curl -X PATCH 'https://studio.example.com/api/v1/sites/EXAMPLE_PUBLIC_KEY'",
  "  -H 'Authorization: Bearer WORKSPACE_TOKEN'",
  "  -H 'Accept: application/json'",
  "  -H 'Content-Type: application/json'",
  `  -d '{"heading":"Cookie preferences","position":"bottom_bar"}'`,
].join(' \\\n')

const updateResponse = JSON.stringify({
  ok: true,
  site: { public_key: 'EXAMPLE_PUBLIC_KEY', config: { heading: 'Cookie preferences', position: 'bottom_bar' } },
  install: { script_url: 'https://studio.example.com/embed/EXAMPLE_PUBLIC_KEY.js?v=2' },
}, null, 2)

const consentRequest = '{"action":"reject_all","accepted_categories":[],"page_path":"/"}'
const consentResponse = '{"ok":true,"event_id":42,"accepted_categories":["necessary"]}'
const validationError = JSON.stringify({
  message: 'The domain field is required.',
  errors: { domain: ['The domain field is required.'] },
}, null, 2)
</script>

<template>
  <DocsLayout title="API Reference">
    <p class="text-sm text-slate-600">
      Use the CookieBanner Studio API to manage banner installations and read consent data.
      The <a href="/docs/agent-quickstart" class="font-semibold text-emerald-800 underline">Agent Quickstart</a> walks through first-time setup.
      Automation clients can read the <a href="/api/v1" class="font-semibold text-emerald-800 underline">machine-readable reference</a>.
    </p>

    <nav aria-label="On this page" class="flex flex-wrap gap-x-5 gap-y-2 text-sm font-semibold text-emerald-800 [&>a]:underline">
      <a href="#authentication">Authentication</a>
      <a href="#workspace">Workspace</a>
      <a href="#sites">Sites</a>
      <a href="#public-endpoints">Public embed and consent</a>
      <a href="#errors">Errors</a>
    </nav>

    <div class="space-y-5 text-sm leading-relaxed text-slate-700 [&>section]:space-y-3 [&>section]:rounded-xl [&>section]:border [&>section]:border-slate-200 [&>section]:bg-white [&>section]:p-4 sm:[&>section]:p-6 [&_h2]:text-lg [&_h2]:font-bold [&_h2]:text-slate-900 [&_h3]:font-semibold [&_h3]:text-slate-900 [&_pre]:overflow-x-auto [&_pre]:rounded-xl [&_pre]:bg-zinc-950 [&_pre]:p-3.5 [&_pre]:text-xs [&_pre]:text-emerald-300">
      <section id="authentication">
        <h2>Authentication and permissions</h2>
        <p>Use the origin of your Studio installation in place of <code>https://studio.example.com</code>. Send <code>Accept: application/json</code> and, for JSON bodies, <code>Content-Type: application/json</code>.</p>
        <p>Workspace endpoints require <code class="break-words">Authorization: Bearer WORKSPACE_TOKEN</code>. The API also accepts the <code>X-CookieBanner-Token</code> header as a fallback. Studio session cookies do not authorize workspace API calls. A token grants access to its workspace only. Use the site's <code>public_key</code> from the API in site paths. Site-specific management endpoints require an owned, non-demo site.</p>
        <p>Register a new workspace or exchange your email and password for a token. Keep the token and any generated password private. Issuing a new token through <code>/api/v1/token</code> or <code>/api/v1/token/rotate</code> immediately invalidates the previous token.</p>
      </section>

      <section id="workspace">
        <h2>Workspace and tokens</h2>
        <dl class="divide-y divide-slate-200">
          <div v-for="[method, path, access, description] in workspaceEndpoints" :key="method + path" class="space-y-1 py-3">
            <dt class="font-semibold text-slate-900"><code class="break-all">{{ method }} {{ path }}</code> <span class="ml-2 text-xs text-slate-600">({{ access }})</span></dt>
            <dd>{{ description }}</dd>
          </div>
        </dl>
        <h3>Example registration with a first site</h3>
        <pre><code>{{ registrationRequest }}</code></pre>
        <p>HTTP 201 response excerpt</p>
        <pre><code>{{ registrationResponse }}</code></pre>
      </section>

      <section id="sites">
        <h2>Sites</h2>
        <p>Every site management call requires a workspace token. Only the inputs listed below are needed in addition to any identifiers in the path.</p>
        <dl class="divide-y divide-slate-200">
          <div v-for="[method, path, description] in siteEndpoints" :key="method + path" class="space-y-1 py-3">
            <dt class="font-semibold text-slate-900"><code class="break-all">{{ method }} {{ path }}</code></dt>
            <dd>{{ description }}</dd>
          </div>
        </dl>

        <h3>Banner settings for PATCH</h3>
        <p>Send only the settings you want to change. Publishing settings increments the consent version and prompts visitors again.</p>
        <ul class="list-disc space-y-1 pl-5">
          <li><code>name</code> (2–120 characters), <code>domain</code> (3–255 characters, hostname or HTTP(S) URL), and <code>compliance_mode</code> (<code>opt_in</code>, <code>opt_out</code>, <code>notice_only</code>).</li>
          <li><code>position</code> (<code>bottom_left</code>, <code>bottom_right</code>, <code>bottom_bar</code>, <code>center_modal</code>), <code>theme</code> (<code>light</code>, <code>dark</code>, <code>slate</code>, <code>emerald</code>), and <code>accent_color</code> (six-digit hex with <code>#</code>).</li>
          <li><code>heading</code> (2–160 characters), <code>message</code> (5–1,000), and labels <code>accept_all_label</code>, <code>reject_all_label</code>, <code>customize_label</code>, and <code>save_preferences_label</code> (1–64 each). <code>privacy_policy_url</code> accepts an HTTP(S) URL up to 255 characters or <code>null</code>.</li>
          <li>Boolean flags <code>show_reject_all</code>, <code>show_close_button</code>, <code>respect_dnt</code>, <code>respect_gpc</code>, and <code>auto_block_scripts</code>. <code>consent_expiry_days</code> is an integer from 1 to 730.</li>
          <li><code>categories</code> replaces the full list (1–10 entries). Each entry requires a unique <code>key</code> (up to 32 ASCII letters, digits, dashes or underscores), <code>name</code> (1–64 characters), <code>description</code> (1–280), boolean <code>required</code> and <code>enabled_by_default</code>, and a <code>cookies</code> list (0–20 strings, up to 64 characters each).</li>
        </ul>

        <h3>Example banner update</h3>
        <pre><code>{{ updateRequest }}</code></pre>
        <p>HTTP 200 response excerpt</p>
        <pre><code>{{ updateResponse }}</code></pre>
      </section>

      <section id="public-endpoints">
        <h2>Public embed and consent</h2>
        <p>These routes use a site's public key and are open to cross-origin embeds. They do not require a workspace token.</p>
        <dl class="divide-y divide-slate-200">
          <div class="space-y-1 py-3">
            <dt class="font-semibold"><code class="break-all">GET /embed/{public_key}.js</code></dt>
            <dd>Returns JavaScript (200). Use the versioned URL in <code>install.script_url</code> or paste <code>install.script_tag</code> to load the current banner runtime.</dd>
          </div>
          <div class="space-y-1 py-3">
            <dt class="font-semibold"><code class="break-all">POST /api/consent/{public_key}</code></dt>
            <dd class="space-y-2">
              <p>Requires <code>action</code> (<code>accept_all</code>, <code>reject_all</code>, <code>custom</code>, <code>dismiss</code>, <code>gpc_auto</code>, or <code>withdraw</code>) and <code>accepted_categories</code> (a list of up to 12 keys of up to 32 characters each, which may be empty). The server includes required categories and derives rejected categories from the banner config.</p>
              <p>Optional <code>rejected_categories</code> accepts up to 12 strings of up to 32 characters each. Other optional fields include <code>consent_version</code> (positive integer, defaults to current version), <code>device_type</code> (<code>desktop</code>, <code>mobile</code>, or <code>tablet</code>), <code>country_code</code> (up to 8 characters), and <code>page_path</code> (up to 255 characters).</p>
              <p>Example JSON body</p>
              <pre><code>{{ consentRequest }}</code></pre>
              <p>HTTP 201 response for a banner with a required <code>necessary</code> category</p>
              <pre><code>{{ consentResponse }}</code></pre>
            </dd>
          </div>
          <div class="space-y-1 py-3">
            <dt class="font-semibold"><code class="break-all">POST /api/consent/{public_key}/ping</code></dt>
            <dd>Records an installation ping and returns <code>{"ok":true}</code> (201). Optional <code>path</code> is a string up to 255 characters.</dd>
          </div>
          <div class="space-y-1 py-3">
            <dt class="font-semibold"><code class="break-all">OPTIONS /api/consent/{public_key}</code> and <code class="break-all">OPTIONS /api/consent/{public_key}/ping</code></dt>
            <dd>Respond to CORS preflights with 204 and allow <code>POST</code> with <code>Content-Type</code> and <code>Accept</code> headers.</dd>
          </div>
        </dl>
      </section>

      <section id="errors">
        <h2>Common errors</h2>
        <ul class="list-disc space-y-2 pl-5">
          <li><strong>401 Unauthorized.</strong> The workspace token is missing or invalid (<code>unauthorized</code>), or the email and password supplied to <code>/api/v1/token</code> do not match (<code>invalid_credentials</code>).</li>
          <li><strong>404 Not Found.</strong> The site or snapshot could not be found. Site-specific workspace routes also return 404 for an unowned or demo site.</li>
          <li><strong>422 Unprocessable Content.</strong> Check <code>errors</code> for field-level validation messages, such as a missing domain, duplicate registration email, or unavailable consent version.</li>
          <li><strong>429 Too Many Requests.</strong> Register and token issuance allow 20 requests per minute, site creation 60, installation checks 30, and public consent and ping routes 120. Wait before retrying.</li>
        </ul>
        <p>Example HTTP 422 response for a missing site domain</p>
        <pre><code>{{ validationError }}</code></pre>
      </section>
    </div>
  </DocsLayout>
</template>
