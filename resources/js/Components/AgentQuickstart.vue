<script setup lang="ts">
import { ref } from 'vue'

defineProps<{ apiDocsUrl: string }>()

const registrationRequest = [
  `curl -X POST '${window.location.origin}/api/v1/register'`,
  "  -H 'Accept: application/json'",
  "  -H 'Content-Type: application/json'",
  `  -d '{"email":"agent@example.com","domain":"www.example.com"}'`,
].join(' \\\n')

const preferencesButton = '<button type="button" data-cookiebanner-preferences>Cookie preferences</button>'

const exampleResponse = JSON.stringify({
  ok: true,
  install: {
    script_url: 'https://studio.example.com/embed/EXAMPLE_PUBLIC_KEY.js?v=2',
    preferences_snippet: '<a href="#cookie-preferences" data-cookiebanner-preferences>Cookie preferences</a>',
  },
}, null, 2)

const copyStatus = ref('')

async function copy(text: string, label: string) {
  copyStatus.value = ''
  try {
    await navigator.clipboard.writeText(text)
    copyStatus.value = `${label} copied.`
  } catch {
    copyStatus.value = `Clipboard unavailable. Select and copy the ${label.toLowerCase()} manually.`
  }
}
</script>

<template>
  <section id="agent-quickstart" tabindex="-1" aria-labelledby="agent-quickstart-heading" class="min-w-0 space-y-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h2 id="agent-quickstart-heading" class="font-semibold text-slate-900">Agent Quickstart</h2>
      <a :href="apiDocsUrl" class="font-semibold text-emerald-800 underline">API reference</a>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2">
      <h3 class="font-semibold text-slate-900">Register a workspace and site</h3>
      <button type="button" class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-800 hover:bg-slate-100" @click="copy(registrationRequest, 'Registration request')">
        Copy request
      </button>
    </div>
    <p>Replace the example email and domain with your own values. Use a new email and include the domain to get an embed in the registration response.</p>
    <pre class="overflow-x-auto rounded-xl bg-zinc-950 p-3.5 font-mono text-xs text-emerald-300"><code>{{ registrationRequest }}</code></pre>

    <h3 class="font-semibold text-slate-900">Example response excerpt (HTTP 201)</h3>
    <pre class="overflow-x-auto rounded-xl bg-zinc-950 p-3.5 font-mono text-xs text-emerald-300"><code>{{ exampleResponse }}</code></pre>
    <p>Use <code>install.script_url</code> to identify the public script. Paste the returned <code>install.script_tag</code> into the head of every page that needs the banner. Published changes load automatically with this tag. Keep the returned token and password private.</p>

    <div class="flex flex-wrap items-center justify-between gap-2">
      <h3 class="font-semibold text-slate-900">Add a cookie preferences control</h3>
      <button type="button" class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-800 hover:bg-slate-100" @click="copy(preferencesButton, 'Preferences button')">
        Copy preferences button
      </button>
    </div>
    <p>Paste this button or the link returned in <code>install.preferences_snippet</code> into your existing footer or anywhere else on a page that loads the embed. The embed handles clicks on either control, and both support native keyboard activation.</p>
    <pre class="overflow-x-auto rounded-xl bg-zinc-950 p-3.5 font-mono text-xs text-emerald-300"><code>{{ preferencesButton }}</code></pre>
    <p aria-live="polite" aria-atomic="true">{{ copyStatus }}</p>

    <h3 class="font-semibold text-slate-900">Verify the installation</h3>
    <ol class="list-decimal space-y-2 pl-5">
      <li>Open a page in a fresh browser session. Confirm the <code>/embed/EXAMPLE_PUBLIC_KEY.js?v=2</code> request succeeds in the Network panel and the banner appears.</li>
      <li>Save a choice, then reopen preferences with your control. Try clicking it and activating it with Enter (or Space for a button). Loading a page with <code>#cookie-preferences</code> or calling <code class="break-all">window.CookieBanner.openPreferences()</code> after the script loads also opens the panel.</li>
      <li>Change and save your choices, then visit another route on the same origin that uses the same embed. Confirm the banner stays closed on a URL without the preferences hash and that reopening preferences shows your saved choices. Repeat after a reload.</li>
    </ol>
  </section>
</template>
