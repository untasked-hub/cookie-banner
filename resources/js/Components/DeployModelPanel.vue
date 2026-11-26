<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { Check, Cloud, Code2, Copy, Download, Server, Terminal } from 'lucide-vue-next'
import type { CookieSiteData } from '../types/cookiebanner'

const props = defineProps<{
  site: CookieSiteData
}>()

const mode = ref<'saas' | 'selfhost'>('saas')
const origin = ref('https://cookiebanner.untasked.run')
const copiedKey = ref<string | null>(null)

onMounted(() => {
  if (typeof window !== 'undefined' && window.location?.origin) {
    origin.value = window.location.origin
  }
})

const embedTag = computed(() => `<script src="${origin.value}/embed/${props.site.public_key}.js" defer><\/script>`)

const blockingExample = computed(
  () => `<!-- Hold third-party scripts until visitor consents -->
<script type="text/plain" data-cookie-category="analytics">
  console.log('Analytics enabled after consent');
<\/script>

<!-- Re-open preferences anytime -->
<button onclick="window.CookieBanner?.openPreferences()">Cookie Settings</button>`,
)

const selfHostSnippet = `# Configure .env as described in README.md.
npm ci
npm run build
docker compose up --build -d

# Add a site in your self-hosted Studio and copy its embed tag.`

const copyError = ref(false)

async function copyText(id: string, text: string) {
  copyError.value = false
  try {
    await navigator.clipboard.writeText(text)
    copiedKey.value = id
    setTimeout(() => {
      if (copiedKey.value === id) copiedKey.value = null
    }, 1800)
  } catch {
    copyError.value = true
    copiedKey.value = null
  }
}
</script>

<template>
  <div class="space-y-6">
    <p v-if="copyError" role="alert" class="text-xs text-rose-700">Clipboard unavailable. Select and copy the code manually.</p>
    <!-- Open-Core + SaaS Switcher -->
    <div class="rounded-xl border border-zinc-200 bg-white p-5">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-sm font-semibold text-zinc-900">Open-Core + Managed SaaS Delivery</h3>
          <p class="text-xs text-zinc-500">
            Use our hosted SaaS endpoint with zero setup, or export your config and self-host the MIT core.
          </p>
        </div>
        <div class="inline-flex rounded-lg border border-zinc-200 bg-zinc-100 p-1 text-xs font-medium">
          <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 transition"
            :class="mode === 'saas' ? 'bg-white text-zinc-900 shadow-sm' : 'text-zinc-600 hover:text-zinc-900'"
            @click="mode = 'saas'"
          >
            <Cloud class="h-3.5 w-3.5 text-emerald-600" />
            Managed SaaS
          </button>
          <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 transition"
            :class="mode === 'selfhost' ? 'bg-white text-zinc-900 shadow-sm' : 'text-zinc-600 hover:text-zinc-900'"
            @click="mode = 'selfhost'"
          >
            <Server class="h-3.5 w-3.5 text-zinc-700" />
            Self-Host (MIT Core)
          </button>
        </div>
      </div>

      <!-- Managed SaaS Panel -->
      <div v-if="mode === 'saas'" class="mt-5 space-y-5">
        <div class="space-y-2">
          <div class="flex items-center justify-between">
            <label class="text-xs font-semibold text-zinc-800 flex items-center gap-1.5">
              <Code2 class="h-3.5 w-3.5 text-emerald-600" />
              1. Add the single embed tag inside your &lt;head&gt;
            </label>
            <button
              type="button"
              class="inline-flex items-center gap-1 rounded-md border border-zinc-200 px-2.5 py-1 text-[11px] font-medium text-zinc-700 hover:bg-zinc-50"
              @click="copyText('embed', embedTag)"
            >
              <Check v-if="copiedKey === 'embed'" class="h-3 w-3 text-emerald-600" />
              <Copy v-else class="h-3 w-3" />
              {{ copiedKey === 'embed' ? 'Copied' : 'Copy tag' }}
            </button>
          </div>
          <pre class="overflow-x-auto rounded-xl bg-zinc-950 p-3.5 text-xs text-emerald-300 font-mono">{{ embedTag }}</pre>
        </div>

        <div class="space-y-2">
          <div class="flex items-center justify-between">
            <label class="text-xs font-semibold text-zinc-800">
              2. Optional: Auto-block scripts by category &amp; link settings button
            </label>
            <button
              type="button"
              class="inline-flex items-center gap-1 rounded-md border border-zinc-200 px-2.5 py-1 text-[11px] font-medium text-zinc-700 hover:bg-zinc-50"
              @click="copyText('blocking', blockingExample)"
            >
              <Check v-if="copiedKey === 'blocking'" class="h-3 w-3 text-emerald-600" />
              <Copy v-else class="h-3 w-3" />
              {{ copiedKey === 'blocking' ? 'Copied' : 'Copy snippet' }}
            </button>
          </div>
          <pre class="overflow-x-auto rounded-xl bg-zinc-950 p-3.5 text-xs text-zinc-200 font-mono">{{ blockingExample }}</pre>
        </div>

        <!-- SaaS Plans -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-2">
          <div class="rounded-xl border border-zinc-200 p-4 bg-zinc-50/50">
            <p class="text-xs font-semibold text-zinc-900">Open Core (Self-Host)</p>
            <p class="mt-1 text-lg font-bold text-zinc-900">$0 <span class="text-xs font-normal text-zinc-500">MIT</span></p>
            <p class="mt-2 text-xs text-zinc-600">Full banner engine, script blocker, GPC/DNT signals, and Postgres analytics on your infra.</p>
          </div>
          <div class="rounded-xl border-2 border-emerald-500 p-4 bg-emerald-50/30">
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold text-emerald-900">SaaS Starter</p>
              <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-800">Included</span>
            </div>
            <p class="mt-1 text-lg font-bold text-zinc-900">Free <span class="text-xs font-normal text-zinc-500">hosted</span></p>
            <p class="mt-2 text-xs text-zinc-600">Hosted embed script, instant studio preview, and real-time consent telemetry without managing servers.</p>
          </div>
          <div class="rounded-xl border border-zinc-200 p-4 bg-zinc-50/50">
            <p class="text-xs font-semibold text-zinc-900">SaaS Growth</p>
            <p class="mt-1 text-lg font-bold text-zinc-900">$19<span class="text-xs font-normal text-zinc-500">/mo</span></p>
            <p class="mt-2 text-xs text-zinc-600">Multi-domain workspaces, team roles, custom edge caching, and long-horizon consent exports.</p>
          </div>
        </div>
      </div>

      <!-- Self-Hosting Panel -->
      <div v-else class="mt-5 space-y-4">
        <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 flex flex-wrap items-center justify-between gap-3">
          <div>
            <p class="text-xs font-semibold text-zinc-900">Portable JSON Configuration</p>
            <p class="text-xs text-zinc-600">Download a snapshot of your banner options, categories, and signal settings.</p>
          </div>
          <a
            :href="`/sites/${site.id}/export`"
            class="inline-flex items-center gap-1.5 rounded-lg bg-zinc-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-zinc-800"
          >
            <Download class="h-3.5 w-3.5" />
            Download Config JSON
          </a>
        </div>

        <div class="space-y-2">
          <div class="flex items-center justify-between">
            <label class="text-xs font-semibold text-zinc-800 flex items-center gap-1.5">
              <Terminal class="h-3.5 w-3.5 text-zinc-700" />
              Self-Host Quickstart
            </label>
            <button
              type="button"
              class="inline-flex items-center gap-1 rounded-md border border-zinc-200 px-2.5 py-1 text-[11px] font-medium text-zinc-700 hover:bg-zinc-50"
              @click="copyText('selfhost', selfHostSnippet)"
            >
              <Check v-if="copiedKey === 'selfhost'" class="h-3 w-3 text-emerald-600" />
              <Copy v-else class="h-3 w-3" />
              {{ copiedKey === 'selfhost' ? 'Copied' : 'Copy commands' }}
            </button>
          </div>
          <pre class="overflow-x-auto rounded-xl bg-zinc-950 p-3.5 text-xs text-zinc-200 font-mono">{{ selfHostSnippet }}</pre>
        </div>
      </div>
    </div>
  </div>
</template>
